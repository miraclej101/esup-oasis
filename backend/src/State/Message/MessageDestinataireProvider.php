<?php

/*
 * 2026 Lyon 1 Université.
 *
 * This file is part of the Esup-Oasis project (https://github.com/EsupPortail/esup-oasis).
 *
 *  @author Malasri JANUMPORN <malasri.janumporn@univ-lyon1.fr>
 *
 */

namespace App\State\Message;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\MessageDestinataire;
use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Symfony\Bundle\SecurityBundle\Security;

/** @implements ProviderInterface<MessageDestinataire> */
final readonly class MessageDestinataireProvider implements ProviderInterface
{
    public function __construct(
        private UtilisateurRepository $utilisateurs,
        private Security $security,
    ) {
    }

    /** @return MessageDestinataire[] */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $utilisateurConnecte = $this->security->getUser();
        $uidExclu = $utilisateurConnecte instanceof Utilisateur ? $utilisateurConnecte->getUid() : null;

        return array_map(
            static fn(Utilisateur $utilisateur): MessageDestinataire => new MessageDestinataire($utilisateur),
            $this->utilisateurs->findDestinatairesMessages($uidExclu),
        );
    }
}
