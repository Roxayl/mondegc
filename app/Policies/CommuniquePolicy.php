<?php

declare(strict_types=1);

namespace Roxayl\MondeGC\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Roxayl\MondeGC\Models\Communique;
use Roxayl\MondeGC\Models\CustomUser;

class CommuniquePolicy
{
    use HandlesAuthorization;

    /**
     * Détermine si l'utilisateur peut publier un communiqué au nom de l'entité à laquelle il est rattaché.
     *
     * @param  CustomUser  $user
     * @param  Communique  $communique
     * @return bool
     */
    public function create(CustomUser $user, Communique $communique): bool
    {
        return match ($communique->ch_com_categorie) {
            'pays', 'ville' => $this->allowsOnPublisher($user, 'update', $communique),
            'organisation' => $this->allowsOnPublisher($user, 'administrate', $communique),
            'institut' => $user->hasMinPermission('ocgc'),
            default => false,
        };
    }

    /**
     * Détermine si l'utilisateur peut modifier le communiqué.
     *
     * @param  CustomUser  $user
     * @param  Communique  $communique
     * @return bool
     */
    public function update(CustomUser $user, Communique $communique): bool
    {
        return $this->delete($user, $communique) || $this->create($user, $communique);
    }

    /**
     * Détermine si l'utilisateur peut supprimer le communiqué.
     *
     * @param  CustomUser  $user
     * @param  Communique  $communique
     * @return bool
     */
    public function delete(CustomUser $user, Communique $communique): bool
    {
        return $user->hasMinPermission('ocgc')
            || $communique->user()->is($user)
            || ($communique->pays !== null && $user->can('update', $communique->pays));
    }

    /**
     * @param  CustomUser  $user
     * @param  string  $ability
     * @param  Communique  $communique
     * @return bool
     */
    private function allowsOnPublisher(CustomUser $user, string $ability, Communique $communique): bool
    {
        $publisher = $communique->publisher();

        return $publisher !== null && $user->can($ability, $publisher);
    }
}
