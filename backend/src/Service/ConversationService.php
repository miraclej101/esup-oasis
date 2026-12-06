<?php

namespace App\Service;

use App\Entity\Demande;
use App\Entity\Message;
use App\Entity\MessageDestinataire;
use App\Entity\Utilisateur;
use App\Repository\MessageRepository;

final readonly class ConversationService
{
    public function __construct(private MessageRepository $messages)
    {
    }

    /** @param list<Utilisateur> $destinataires */
    public function creerPourDestinataires(
        Utilisateur $beneficiaire,
        Utilisateur $expediteur,
        array $destinataires,
        string $contenu,
        ?Demande $demande = null,
    ): Message {
        $message = (new Message())
            ->setBeneficiaire($beneficiaire)
            ->setExpediteur($expediteur)
            ->setDemande($demande)
            ->setContenu($contenu);

        $uniques = [];
        foreach ($destinataires as $destinataire) {
            $uniques[$destinataire->getUid()] = $destinataire;
        }
        foreach ($uniques as $destinataire) {
            $message->addDestinataire((new MessageDestinataire())->setDestinataire($destinataire));
        }
        $this->messages->save($message, true);

        return $message;
    }
}
