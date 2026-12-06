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

use ApiPlatform\Doctrine\Orm\Filter\ExistsFilter;
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Doctrine\Orm\State\Options;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\RequestBody;
use App\State\Message\MessageProcessor;
use App\State\Message\MessageDestinataireProvider;
use DateTimeInterface;
use Symfony\Component\ObjectMapper\Attribute\Map;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ApiResource(
    operations: [
        new GetCollection(
            uriTemplate: self::COLLECTION_URI,
            security: "is_granted('ROLE_GESTIONNAIRE') or is_granted('ROLE_MEDECIN')"
        ),
        new GetCollection(
            uriTemplate: MessageDestinataire::COLLECTION_URI,
            paginationEnabled: false,
            security: "is_granted('ROLE_GESTIONNAIRE') or is_granted('ROLE_MEDECIN') or is_granted('ROLE_ADMIN')",
            provider: MessageDestinataireProvider::class,
            output: MessageDestinataire::class,
            map: false,
        ),
        new Get(
            uriTemplate: self::ITEM_URI,
            uriVariables: ['id'],
            security: "is_granted('ROLE_GESTIONNAIRE') or is_granted('ROLE_MEDECIN')"
        ),
        new Post(
            uriTemplate: '/messages/{id}/read',
            uriVariables: ['id'],
            controller: \App\Controller\MessageMarkReadController::class,
            security: "is_granted('ROLE_GESTIONNAIRE') or is_granted('ROLE_MEDECIN') or is_granted('ROLE_ADMIN')",
            read: false,
            write: false,
            output: false,
            map: false,
            deserialize: false,
        ),
        new Post(
            uriTemplate: '/messages/read',
            controller: \App\Controller\MessageBatchMarkReadController::class,
            openapi: new Operation(requestBody: new RequestBody(content: new \ArrayObject([
                'application/json' => ['schema' => [
                    'type' => 'object',
                    'required' => ['ids'],
                    'properties' => ['ids' => ['type' => 'array', 'items' => ['type' => 'integer']]],
                ]],
            ]), required: true)),
            security: "is_granted('ROLE_GESTIONNAIRE') or is_granted('ROLE_MEDECIN') or is_granted('ROLE_ADMIN')",
            read: false,
            write: false,
            output: false,
            map: false,
        ),
        new Post(
            uriTemplate: self::COLLECTION_URI,
            security: "is_granted('ROLE_GESTIONNAIRE') or is_granted('ROLE_MEDECIN') or is_granted('ROLE_ADMIN')",
            denormalizationContext: ['groups' => [self::GROUP_IN]],
            processor: MessageProcessor::class,
            map: false,
        ),
    ],
    cacheHeaders: ['max_age' => 0, 'shared_max_age' => 0],
    normalizationContext: ['groups' => [self::GROUP_OUT]],
    denormalizationContext: ['groups' => [self::GROUP_IN]],
    openapi: new Operation(tags: ['Messages']),
    stateOptions: new Options(entityClass: \App\Entity\Message::class)
)]
#[ApiFilter(SearchFilter::class, properties: [
    'beneficiaire.uid' => 'exact',
    'expediteur.uid' => 'exact',
    'destinataires.destinataire.uid' => 'exact',
    'demande.id' => 'exact',
])]
#[ApiFilter(\App\Filter\MessageNonLuFilter::class)]
#[ApiFilter(OrderFilter::class, properties: ['dateCreation'])]
#[ApiFilter(ExistsFilter::class, properties: ['destinataires.dateLecture', 'demande'])]
#[Map(target: \App\Entity\Message::class)]
final class Message
{
    public const string COLLECTION_URI = '/messages';
    public const string ITEM_URI = '/messages/{id}';
    public const string GROUP_OUT = 'message:out';
    public const string GROUP_IN = 'message:in';

    #[Groups([self::GROUP_OUT, self::GROUP_IN])]
    #[ApiProperty(readableLink: false, writableLink: false)]
    public ?Demande $demande = null {
        get {
            if ($this->demande === null && $this->entity?->getDemande() !== null) {
                return new Demande($this->entity->getDemande());
            }
            return $this->demande;
        }
    }

    #[ApiProperty(identifier: true)]
    #[Groups([self::GROUP_OUT])]
    public ?int $id = null {
        get {
            if ($this->id === null && $this->entity !== null) {
                $this->id = $this->entity->getId();
            }

            return $this->id ?? null;
        }
    }

    #[Groups([self::GROUP_OUT, self::GROUP_IN])]
    #[Assert\NotNull]
    public ?Utilisateur $beneficiaire = null {
        get {
            if ($this->beneficiaire === null && $this->entity !== null && $this->entity->getBeneficiaire() !== null) {
                $this->beneficiaire = new Utilisateur($this->entity->getBeneficiaire());
            }

            return $this->beneficiaire ?? null;
        }
    }

    #[Groups([self::GROUP_OUT, self::GROUP_IN])]
    public ?Utilisateur $expediteur = null {
        get {
            if ($this->expediteur === null && $this->entity !== null && $this->entity->getExpediteur() !== null) {
                $this->expediteur = new Utilisateur($this->entity->getExpediteur());
            }

            return $this->expediteur ?? null;
        }
    }

    #[Groups([self::GROUP_OUT, self::GROUP_IN])]
    public ?Utilisateur $destinataire = null {
        get {
            $receipt = $this->singleReceipt();
            if ($this->destinataire === null && $receipt?->getDestinataire() !== null) {
                $this->destinataire = new Utilisateur($receipt->getDestinataire());
            }

            return $this->destinataire ?? null;
        }
    }

    /** @var MessageDestinataireEtat[] */
    #[Groups([self::GROUP_OUT])]
    public array $destinataires = [] {
        get {
            if ($this->destinataires === [] && $this->entity !== null) {
                $this->destinataires = array_map(
                    static fn(\App\Entity\MessageDestinataire $receipt) => new MessageDestinataireEtat($receipt),
                    $this->entity->getDestinataires()->toArray(),
                );
            }
            return $this->destinataires;
        }
    }

    // Keep the linked users as IRIs for compatibility, and expose only the
    // fields needed to identify them in the conversation to every reader.
    #[Groups([self::GROUP_OUT])]
    public ?string $expediteurUidAffichage = null {
        get {
            if ($this->expediteurUidAffichage === null && $this->entity !== null) {
                $this->expediteurUidAffichage = $this->entity->getExpediteur()?->getUid();
            }
            return $this->expediteurUidAffichage;
        }
    }

    #[Groups([self::GROUP_OUT])]
    public ?string $expediteurPrenom = null {
        get {
            if ($this->expediteurPrenom === null && $this->entity !== null) {
                $this->expediteurPrenom = $this->entity->getExpediteur()?->getPrenom();
            }
            return $this->expediteurPrenom;
        }
    }

    #[Groups([self::GROUP_OUT])]
    public ?string $expediteurNom = null {
        get {
            if ($this->expediteurNom === null && $this->entity !== null) {
                $this->expediteurNom = $this->entity->getExpediteur()?->getNom();
            }
            return $this->expediteurNom;
        }
    }

    #[Groups([self::GROUP_OUT])]
    public ?string $destinataireUidAffichage = null {
        get {
            if ($this->destinataireUidAffichage === null && $this->entity !== null) {
                $this->destinataireUidAffichage = $this->singleReceipt()?->getDestinataire()?->getUid();
            }
            return $this->destinataireUidAffichage;
        }
    }

    #[Groups([self::GROUP_OUT])]
    public ?string $destinatairePrenom = null {
        get {
            if ($this->destinatairePrenom === null && $this->entity !== null) {
                $this->destinatairePrenom = $this->singleReceipt()?->getDestinataire()?->getPrenom();
            }
            return $this->destinatairePrenom;
        }
    }

    #[Groups([self::GROUP_OUT])]
    public ?string $destinataireNom = null {
        get {
            if ($this->destinataireNom === null && $this->entity !== null) {
                $this->destinataireNom = $this->singleReceipt()?->getDestinataire()?->getNom();
            }
            return $this->destinataireNom;
        }
    }

    /** Recipient UID accepted by the messaging-specific composer. */
    #[Groups([self::GROUP_IN])]
    #[Map(if: false)]
    public ?string $destinataireUid = null;

    /** @var string[] */
    #[Groups([self::GROUP_IN])]
    #[Map(if: false)]
    public array $destinataireUids = [];

    #[Groups([self::GROUP_OUT, self::GROUP_IN])]
    #[Assert\NotBlank]
    public ?string $contenu = null {
        get {
            if ($this->contenu === null && $this->entity !== null) {
                $this->contenu = $this->entity->getContenu();
            }

            return $this->contenu ?? null;
        }
    }

    #[Groups([self::GROUP_OUT])]
    public ?DateTimeInterface $dateCreation = null {
        get {
            if ($this->dateCreation === null && $this->entity !== null) {
                $this->dateCreation = $this->entity->getDateCreation();
            }

            return $this->dateCreation ?? null;
        }
    }

    #[Groups([self::GROUP_OUT])]
    public ?DateTimeInterface $dateModification = null {
        get {
            if ($this->dateModification === null && $this->entity !== null) {
                $this->dateModification = $this->entity->getDateModification();
            }

            return $this->dateModification ?? null;
        }
    }

    #[Groups([self::GROUP_OUT])]
    public ?DateTimeInterface $dateLecture = null {
        get {
            if ($this->dateLecture === null && $this->entity !== null) {
                $receipts = $this->entity->getDestinataires()->toArray();
                if ($receipts !== [] && array_all($receipts,
                    static fn(\App\Entity\MessageDestinataire $receipt) => $receipt->getDateLecture() !== null)) {
                    $dates = array_map(static fn(\App\Entity\MessageDestinataire $receipt) => $receipt->getDateLecture(), $receipts);
                    usort($dates, static fn(DateTimeInterface $a, DateTimeInterface $b) => $a <=> $b);
                    $this->dateLecture = end($dates) ?: null;
                }
            }

            return $this->dateLecture ?? null;
        }
    }

    public function __construct(
        private readonly ?\App\Entity\Message $entity = null,
    ) {
    }

    private function singleReceipt(): ?\App\Entity\MessageDestinataire
    {
        if ($this->entity === null || $this->entity->getDestinataires()->count() !== 1) {
            return null;
        }
        return $this->entity->getDestinataires()->first() ?: null;
    }
}
