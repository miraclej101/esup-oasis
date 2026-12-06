<?php

/*
 * 2026 Lyon 1 Université.
 *
 * This file is part of the Esup-Oasis project (https://github.com/EsupPortail/esup-oasis).
 *
 *  @author Malasri JANUMPORN <malasri.janumporn@univ-lyon1.fr>
 *
 */

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use App\Entity\Utilisateur;
use Symfony\Component\Serializer\Attribute\Groups;

final class MessageDestinataire
{
    public const string COLLECTION_URI = '/messages/destinataires';

    #[ApiProperty(identifier: true)]
    #[Groups([Message::GROUP_OUT])]
    public string $uid;

    #[Groups([Message::GROUP_OUT])]
    public string $prenom;

    #[Groups([Message::GROUP_OUT])]
    public string $nom;

    /** @var string[] */
    #[Groups([Message::GROUP_OUT])]
    public array $roles;

    public function __construct(Utilisateur $utilisateur)
    {
        $this->uid = $utilisateur->getUid() ?? '';
        $this->prenom = $utilisateur->getPrenom() ?? '';
        $this->nom = $utilisateur->getNom() ?? '';
        $this->roles = array_values(array_intersect($utilisateur->getRoles(), [
            Utilisateur::ROLE_ADMIN,
            Utilisateur::ROLE_GESTIONNAIRE,
            Utilisateur::ROLE_MEDECIN,
        ]));
    }
}
