<?php

namespace App\MessageHandler;

use App\Entity\Fichier;
use App\Message\DocumentsMedecinDeposes;
use App\Repository\AvisEseRepository;
use App\Repository\ReponseRepository;
use App\Service\FileStorage\StorageProviderInterface;
use App\Service\MailService;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class DocumentsMedecinDeposesHandler
{
    public function __construct(
        private AvisEseRepository $avis,
        private ReponseRepository $reponses,
        private StorageProviderInterface $storageProvider,
        private MailService $mail,
    ) {
    }

    public function __invoke(DocumentsMedecinDeposes $message): void
    {
        $estAvis = $message->avisId !== null;
        $demande = null;
        if ($estAvis) {
            $avis = $this->avis->find($message->avisId);
            $etudiant = $avis?->getUtilisateur();
            $fichiers = $avis?->getFichier() === null ? [] : [$avis->getFichier()];
        } else {
            $reponse = $message->reponseId === null ? null : $this->reponses->find($message->reponseId);
            $etudiant = $reponse?->getRepondant();
            $fichiers = $reponse?->getPiecesJustificatives()->toArray() ?? [];
            $demande = $reponse?->getDemande();
        }
        if ($etudiant?->getEmail() === null || $etudiant->getEmail() === '') {
            return;
        }

        $pieces = [];
        foreach ($fichiers as $fichier) {
            if (in_array($fichier->getId(), $message->fichierIds, true)) {
                $pieces[] = $this->lire($fichier);
            }
        }

        if ($message->confirmationReception && $demande !== null) {
            $this->mail->envoyerConfirmationDemandeReceptionnee(
                $etudiant, $demande->getCampagne()->getTypeDemande(), $pieces,
            );
        } elseif ($pieces !== []) {
            $this->mail->envoyerDocumentsMedecinDeposes($etudiant, $pieces, $estAvis);
        }
    }

    private function lire(Fichier $fichier): array
    {
        $contenu = $this->storageProvider->get($fichier->getMetadata());

        return [
            'name' => $fichier->getNom(),
            'mime' => $fichier->getTypeMime(),
            'content' => $contenu instanceof File ? $contenu->getContent() : $contenu,
        ];
    }
}
