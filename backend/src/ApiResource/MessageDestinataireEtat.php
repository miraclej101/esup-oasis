<?php

namespace App\ApiResource;

use App\Entity\MessageDestinataire;
use DateTimeInterface;
use Symfony\Component\Serializer\Attribute\Groups;

final class MessageDestinataireEtat
{
    #[Groups([Message::GROUP_OUT])]
    public string $uid;

    #[Groups([Message::GROUP_OUT])]
    public string $prenom;

    #[Groups([Message::GROUP_OUT])]
    public string $nom;

    #[Groups([Message::GROUP_OUT])]
    public ?DateTimeInterface $dateLecture;

    public function __construct(MessageDestinataire $receipt)
    {
        $user = $receipt->getDestinataire();
        $this->uid = $user?->getUid() ?? '';
        $this->prenom = $user?->getPrenom() ?? '';
        $this->nom = $user?->getNom() ?? '';
        $this->dateLecture = $receipt->getDateLecture();
    }
}
