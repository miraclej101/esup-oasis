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
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\Message as MessageResource;
use App\ApiResource\Utilisateur as UtilisateurResource;
use App\Entity\Utilisateur;
use App\ApiResource\Demande as DemandeResource;
use App\Repository\DemandeRepository;
use App\Service\ConversationService;
use App\Repository\UtilisateurRepository;
use Override;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

readonly class MessageProcessor implements ProcessorInterface
{
    public function __construct(
        private ConversationService $conversations,
        private DemandeRepository $demandes,
        private UtilisateurRepository $utilisateurRepository,
        private Security $security,
    ) {
    }

    /**
     * @param MessageResource $data
     */
    #[Override] public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        $utilisateur = $this->security->getUser();
        if (!$utilisateur instanceof Utilisateur) {
            throw new AccessDeniedHttpException('Utilisateur non connecté.');
        }

        if (!$operation instanceof Post) {
            return $data;
        }

        if (!$data instanceof MessageResource) {
            return $data;
        }

        $beneficiaire = $this->resolveUtilisateur($data->beneficiaire ?? null);
        $destinataires = [];
        foreach ($data->destinataireUids as $uid) {
            $recipient = $this->utilisateurRepository->findOneBy(['uid' => $uid]);
            if ($recipient === null) {
                throw new UnprocessableEntityHttpException(sprintf('Destinataire invalide: %s.', $uid));
            }
            $destinataires[$recipient->getUid()] = $recipient;
        }
        if ($destinataires === []) {
            $legacy = $data->destinataireUid !== null
                ? $this->utilisateurRepository->findOneBy(['uid' => $data->destinataireUid])
                : $this->resolveUtilisateur($data->destinataire ?? null);
            if ($legacy !== null) {
                $destinataires[$legacy->getUid()] = $legacy;
            }
        }

        if (null === $beneficiaire) {
            throw new UnprocessableEntityHttpException('Beneficiaire invalide.');
        }
        if ($destinataires === []) {
            throw new UnprocessableEntityHttpException('Destinataire invalide.');
        }

        foreach ($destinataires as $destinataire) {
            if (array_intersect($destinataire->getRoles(), [Utilisateur::ROLE_ADMIN,
                Utilisateur::ROLE_GESTIONNAIRE, Utilisateur::ROLE_MEDECIN]) === []) {
                throw new UnprocessableEntityHttpException('Le destinataire doit être un membre du personnel.');
            }
            if ($destinataire->isDestinataireTechnique() || $destinataire->getUid() === $utilisateur->getUid()) {
                throw new UnprocessableEntityHttpException('Ce destinataire ne peut pas recevoir de messages.');
            }
        }
        if (!$this->security->isGranted(UtilisateurResource::VOIR_UTILISATEUR, new UtilisateurResource($beneficiaire))) {
            throw new AccessDeniedHttpException('Accès au dossier refusé.');
        }
        $demande = null;
        if ($data->demande !== null) {
            $demande = $this->demandes->find($data->demande->id);
            if ($demande === null || $demande->getDemandeur()->getUid() !== $beneficiaire->getUid()) {
                throw new UnprocessableEntityHttpException('La demande ne correspond pas à cet étudiant.');
            }
            if (!$this->security->isGranted(DemandeResource::VOIR_DEMANDE, new DemandeResource($demande))) {
                throw new AccessDeniedHttpException('Accès à la demande refusé.');
            }
        }

        $message = $this->conversations->creerPourDestinataires($beneficiaire, $utilisateur,
            array_values($destinataires),
            trim($data->contenu ?? ''), $demande);

        return new MessageResource($message);
    }

    private function resolveUtilisateur(mixed $value): ?Utilisateur
    {
        if ($value instanceof Utilisateur) {
            return $value;
        }

        $uid = null;

        if ($value instanceof UtilisateurResource && isset($value->uid)) {
            $uid = $value->uid;
        } elseif (is_string($value)) {
            $uid = str_starts_with($value, '/utilisateurs/') ? basename($value) : $value;
        }

        if (null === $uid || '' === $uid) {
            return null;
        }

        return $this->utilisateurRepository->findOneBy(['uid' => $uid]);
    }
}
