<?php

namespace GenCity\Proposal;


class ProposalDebate {

    private $proposal = null;

    public function __construct(Proposal $proposal) {

        $this->proposal = $proposal;

    }

    public function updateLink() {

        $this->proposal->update();

    }

    public function validate() {

        $return = array();

        if(!isset($_SESSION['userObject']) || !$_SESSION['userObject']->minStatus('Dirigeant')) {
            $return[] = array(
                'targetedField' => null,
                'errorMessage' => "Vous devez être connecté et être dirigeant d'un pays pour pouvoir modifier"
                                . "ce champ."
            );
        }
        if(strlen($this->proposal->get('link_debate')) > 200) {
            $return[] = array(
                'targetedField' => null,
                'errorMessage' => "Le lien 1 est trop long."
            );
        }
        if(strlen($this->proposal->get('link_debate_name')) > 200) {
            $return[] = array(
                'targetedField' => null,
                'errorMessage' => "L'intitulé du lien 1 est trop long."
            );
        }
        if(strlen($this->proposal->get('link_wiki')) > 200) {
            $return[] = array(
                'targetedField' => null,
                'errorMessage' => "Le lien 2 est trop long."
            );
        }
        if(strlen($this->proposal->get('link_wiki_name')) > 200) {
            $return[] = array(
                'targetedField' => null,
                'errorMessage' => "L'intitulé du lien 2 est trop long."
            );
        }

        foreach(array('link_debate', 'link_wiki') as $field) {
            $link = $this->proposal->get($field);
            if(!empty($link) && !preg_match('#^https?://#i', $link)) {
                $return[] = array(
                    'targetedField' => $field,
                    'errorMessage' => "Les liens doivent commencer par http:// ou https://."
                );
            }
        }

        return $return;

    }

    public function set($array) {

        foreach(array('link_debate', 'link_debate_name', 'link_wiki', 'link_wiki_name') as $field) {
            if(isset($array[$field])) {
                $this->proposal->set($field, (string)$array[$field]);
            }
        }

    }

}