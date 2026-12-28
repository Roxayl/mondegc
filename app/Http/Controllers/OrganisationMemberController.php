<?php

declare(strict_types=1);

namespace Roxayl\MondeGC\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Roxayl\MondeGC\Events\Organisation\MembershipChanged;
use Roxayl\MondeGC\Models\Organisation;
use Roxayl\MondeGC\Models\OrganisationMember;
use Roxayl\MondeGC\Models\Pays;

class OrganisationMemberController extends Controller
{
    public function __construct()
    {
        $this->middleware('require-ajax', [
            'only' => ['joinOrganisation', 'edit'],
        ]);
    }

    /**
     * @param  Pays  $pays
     * @param  Organisation  $organisation
     */
    private function checkMemberAlreadyExists(Pays $pays, Organisation $organisation): void
    {
        // Vérifier si le membre existe déjà
        $memberAlreadyExists = (bool) $organisation->membersAll()
            ->where('pays_id', '=', $pays->ch_pay_id)
            ->get()
            ->count();
        if ($memberAlreadyExists) {
            throw new \InvalidArgumentException('Ce pays est déjà membre de cette '
               . "organisation ou vous avez déjà formulé une demande d'adhésion.");
        }

        // Empêche qu'un pays déjà membre d'une alliance en rejoigne une autre.
        if ($organisation->type === $organisation::TYPE_ALLIANCE) {
            $alliance = $pays->alliance();
            if (! empty($alliance)) {
                throw new \InvalidArgumentException('Ce pays ne peut pas rejoindre '
                    . "plusieurs alliances. Il est déjà membre de {$alliance->name}.");
            }
        }
    }

    /**
     * Formulaire pour rejoindre une organisation.
     *
     * @param  int  $organisationId
     * @return View
     */
    public function join(int $organisationId): View
    {
        abort_unless(auth()->check(), 403);

        $organisation = Organisation::with('members')->findOrFail($organisationId);
        $pays = auth()->user()->pays;

        return view('organisation.member.join', compact(['organisation', 'pays']));
    }

    /**
     * Ajouter un nouveau membre.
     *
     * @param  Request  $request
     * @param  int  $organisationId
     * @return RedirectResponse
     */
    public function store(Request $request, int $organisationId): RedirectResponse
    {
        abort_unless(auth()->check(), 403);

        $organisation = Organisation::query()->findOrFail($organisationId);
        $pays = Pays::query()->findOrFail($request->input('pays_id'));

        abort_unless(auth()->user()->ownsPays($pays), 403);

        $this->checkMemberAlreadyExists($pays, $organisation);

        $data = [
            'organisation_id' => $organisationId,
            'pays_id' => $pays->ch_pay_id,
            'permissions' => Organisation::$permissions['pending'],
        ];
        $thisMember = OrganisationMember::create($data);

        $thisMember->sendNotifications();

        return redirect()->back()
            ->with('message', "success|Votre demande d'adhésion a été formulée.");
    }

    /**
     * @param  int  $organisationId
     * @return View
     */
    public function invite(int $organisationId): View
    {
        $organisation = Organisation::with('members')->findOrFail($organisationId);

        $this->authorize('administrate', $organisation);

        $pays = Pays::query()->where('ch_pay_publication', '=', Pays::$statut['active'])->get();

        return view('organisation.member.invite', compact(['organisation', 'pays']));
    }

    /**
     * @param  Request  $request
     * @param  int  $organisationId
     * @return RedirectResponse
     */
    public function sendInvitation(Request $request, int $organisationId): RedirectResponse
    {
        $organisation = Organisation::query()->findOrFail($organisationId);

        $this->authorize('administrate', $organisation);

        $pays = Pays::query()->findOrFail($request->input('pays_id'));
        $this->checkMemberAlreadyExists($pays, $organisation);

        $data = [
            'organisation_id' => $organisationId,
            'pays_id' => $pays->ch_pay_id,
            'permissions' => Organisation::$permissions['invited'],
        ];
        /** @var OrganisationMember $thisMember */
        $thisMember = OrganisationMember::create($data);

        $thisMember->sendNotifications();

        return redirect()->back()
            ->with('message', 'success|Ce pays a été invité.');
    }

    /**
     * Formulaire de modif des permissions d'un membre.
     *
     * @param  int  $id
     * @return View
     */
    public function edit(int $id): View
    {
        $orgMember = OrganisationMember::with(['pays', 'organisation'])->findOrFail($id);

        $this->authorize('update', $orgMember);

        return view('organisation.member.edit', compact(['orgMember']));
    }

    /**
     * Mettre à jour les permissions d'un membre d'une organisation. Ne s'applique pas aux propriétaires.
     *
     * @param  Request  $request
     * @param  int  $id
     * @return RedirectResponse
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        /** @var OrganisationMember $orgMember */
        $orgMember = OrganisationMember::with(['pays', 'organisation'])->findOrFail($id);

        $this->authorize('update', $orgMember);

        $allowedPermissions = [Organisation::$permissions['member']];
        if ($orgMember->permissions !== Organisation::$permissions['invited']) {
            $allowedPermissions[] = Organisation::$permissions['administrator'];
        }

        $validated = $request->validate([
            'permissions' => ['required', 'integer', Rule::in($allowedPermissions)],
        ]);

        $oldOrgMember = $orgMember->replicate();

        $orgMember->update([
            'permissions' => (int) $validated['permissions'],
        ]);

        $orgMember->sendNotifications($oldOrgMember);
        event(new MembershipChanged($orgMember->organisation));

        return redirect()->route('organisation.showslug',
            $orgMember->organisation->showRouteParameter())
            ->with('message', 'success|Le pays a été modifié avec succès !');
    }

    /**
     * Afficher la popup de confirmation pour quitter une organisation.
     *
     * @param  int  $id
     * @return View
     */
    public function delete(int $id): View
    {
        $orgMember = OrganisationMember::with(['pays', 'organisation'])->findOrFail($id);

        $this->authorize('quit', $orgMember);

        return view('organisation.member.delete')->with('orgMember', $orgMember);
    }

    /**
     * Supprimer un membre d'une organisation ou sa demande d'adhésion.
     *
     * @param  int  $id
     * @return RedirectResponse
     */
    public function destroy(int $id): RedirectResponse
    {
        /** @var OrganisationMember $orgMember */
        $orgMember = OrganisationMember::with(['pays', 'organisation'])->findOrFail($id);

        $this->authorize('quit', $orgMember);

        $oldOrgMember = $orgMember->replicate();

        $orgMember->delete();

        $orgMember->sendNotifications($oldOrgMember);
        event(new MembershipChanged($orgMember->organisation));

        return redirect()->route('organisation.showslug',
            $orgMember->organisation->showRouteParameter())
            ->with('message', "success|Le pays a quitté l'organisation avec succès. Byebye, blackbird!");
    }
}
