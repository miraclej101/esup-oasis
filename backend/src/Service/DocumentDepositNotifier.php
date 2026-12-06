<?php

namespace App\Service;

use App\Entity\AvisEse;
use App\Entity\Utilisateur;
use App\Message\DocumentsMedecinDeposes;
use App\Repository\UtilisateurRepository;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Messenger\MessageBusInterface;
use Throwable;

final readonly class DocumentDepositNotifier
{
    public function __construct(
        private Security $security,
        private MessageBusInterface $bus,
        private ConversationService $conversations,
        private UtilisateurRepository $utilisateurs,
        private LoggerInterface $logger,
    ) {
    }

    public function avis(AvisEse $avis, ?int $previousFileId): void
    {
        $medecin = $this->security->getUser();
        $fileId = $avis->getFichier()?->getId();
        if (!$medecin instanceof Utilisateur || !$this->security->isGranted(Utilisateur::ROLE_MEDECIN)
            || $fileId === null || $fileId === $previousFileId) {
            return;
        }

        $this->queue(new DocumentsMedecinDeposes([$fileId], avisId: $avis->getId()));
        $etudiant = $avis->getUtilisateur();
        $destinataires = [];
        foreach ($etudiant->getBeneficiairesActifs() as $profil) {
            $gestionnaire = $profil->getGestionnaire();
            if ($gestionnaire !== null && !$gestionnaire->isDestinataireTechnique()) {
                $destinataires[$gestionnaire->getUid()] = $gestionnaire;
            }
        }
        if ($destinataires === []) {
            $admin = $this->utilisateurs->findOneBy(
                ['admin' => true, 'destinataireTechnique' => false],
                ['id' => 'DESC'],
            );
            if ($admin === null) {
                return;
            }
            $destinataires[] = $admin;
        }

        try {
            $this->conversations->creerPourDestinataires(
                $etudiant,
                $medecin,
                array_values($destinataires),
                'Un document du service de santé a été ajouté au dossier de cet étudiant.',
            );
        } catch (Throwable $exception) {
            $this->logger->error('Notification interne du dépôt indisponible', ['exception' => $exception]);
        }
    }

    public function queue(DocumentsMedecinDeposes $message): void
    {
        try {
            $this->bus->dispatch($message);
        } catch (Throwable $exception) {
            $this->logger->error('Notification du dépôt non distribuée', ['exception' => $exception]);
        }
    }
}
