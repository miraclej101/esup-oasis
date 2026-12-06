<?php

namespace App\Security;

use App\Entity\AvisEse;
use App\Entity\Utilisateur;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final readonly class AvisEseDossierAccess
{
    public function __construct(private Security $security)
    {
    }

    public function assertCanEdit(AvisEse $avis): void
    {
        $this->assertAllowed($avis->getUtilisateur());
        if ($this->security->isGranted(Utilisateur::ROLE_GESTIONNAIRE)) {
            return;
        }
        $auteur = $avis->getAuteur();
        if ($auteur === null || $auteur->getUid() !== $this->security->getUser()?->getUserIdentifier()) {
            throw new AccessDeniedHttpException();
        }
    }

    public function assertAllowed(?Utilisateur $utilisateur): void
    {
        if ($this->security->isGranted(Utilisateur::ROLE_GESTIONNAIRE)) {
            return;
        }
        if ($utilisateur === null || !$this->security->isGranted(Utilisateur::ROLE_MEDECIN)
            || array_intersect($utilisateur->getRoles(), [Utilisateur::ROLE_BENEFICIAIRE, Utilisateur::ROLE_DEMANDEUR]) === []) {
            throw new AccessDeniedHttpException();
        }
    }
}
