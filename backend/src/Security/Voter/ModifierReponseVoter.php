<?php

namespace App\Security\Voter;

use App\ApiResource\Reponse;
use App\Entity\EtatDemande;
use App\Entity\Question;
use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class ModifierReponseVoter extends Voter
{
    use VoirDemandeTrait;

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === Reponse::MODIFIER_REPONSE && $subject instanceof Reponse;
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token,
        ?Vote $vote = null,
    ): bool {
        assert($subject instanceof Reponse);

        if (in_array(Utilisateur::ROLE_GESTIONNAIRE, $token->getRoleNames())) {
            return true;
        }

        if (in_array(Utilisateur::ROLE_MEDECIN, $token->getRoleNames(), true)
            && $subject->question->typeReponse === Question::TYPE_FILE
            && $subject->question->modifiableParMedecin
            && in_array($subject->demande->etat?->id, [
                EtatDemande::EN_COURS,
                EtatDemande::RECEPTIONNEE,
                EtatDemande::CONFORME,
                EtatDemande::NON_CONFORME,
                EtatDemande::ATTENTE_VALIDATION_ACCOMPAGNEMENT,
            ], true)
            && $this->peutVoirDemande($token, $subject->demande)) {
            return true;
        }

        if ($subject->demande->demandeur->uid === $token->getUserIdentifier()) {
            return in_array(
                $subject->demande->etat?->id,
                [EtatDemande::EN_COURS, EtatDemande::NON_CONFORME],
                true,
            );
        }

        return false;
    }
}
