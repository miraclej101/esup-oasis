<?php

/*
 * 2026 Lyon 1 Université.
 *
 * This file is part of the Esup-Oasis project (https://github.com/EsupPortail/esup-oasis).
 *
 *  @author Malasri JANUMPORN <malasri.janumporn@univ-lyon1.fr>
 *
 */

namespace App\Entity;

use App\Repository\MessageRepository;
use App\State\EntityToResourceTransformer;
use DateTimeImmutable;
use DateTimeInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\ObjectMapper\Attribute\Map;

#[ORM\Entity(repositoryClass: MessageRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[Map(target: \App\ApiResource\Message::class, transform: [EntityToResourceTransformer::class, 'entityToResource'])]
class Message
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\Column]
    #[Map(if: false)]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Map(if: false)]
    private ?Utilisateur $beneficiaire = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    #[Map(if: false)]
    private ?Demande $demande = null;

    public function getDemande(): ?Demande
    {
        return $this->demande;
    }

    public function setDemande(?Demande $demande): static
    {
        $this->demande = $demande;
        return $this;
    }

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Map(if: false)]
    private ?Utilisateur $expediteur = null;

    /** @var Collection<int, MessageDestinataire> */
    #[ORM\OneToMany(mappedBy: 'message', targetEntity: MessageDestinataire::class, cascade: ['persist'], orphanRemoval: true)]
    #[Map(if: false)]
    private Collection $destinataires;

    #[ORM\Column(type: Types::TEXT)]
    #[Map(if: false)]
    private ?string $contenu = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Map(if: false)]
    private ?DateTimeImmutable $dateCreation = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    #[Map(if: false)]
    private ?DateTimeImmutable $dateModification = null;

    public function __construct()
    {
        $this->destinataires = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBeneficiaire(): ?Utilisateur
    {
        return $this->beneficiaire;
    }

    public function setBeneficiaire(?Utilisateur $beneficiaire): static
    {
        $this->beneficiaire = $beneficiaire;

        return $this;
    }

    public function getExpediteur(): ?Utilisateur
    {
        return $this->expediteur;
    }

    public function setExpediteur(?Utilisateur $expediteur): static
    {
        $this->expediteur = $expediteur;

        return $this;
    }

    /** @return Collection<int, MessageDestinataire> */
    public function getDestinataires(): Collection
    {
        return $this->destinataires;
    }

    public function addDestinataire(MessageDestinataire $destinataire): static
    {
        if (!$this->destinataires->contains($destinataire)) {
            $this->destinataires->add($destinataire);
            $destinataire->setMessage($this);
        }
        return $this;
    }

    public function getContenu(): ?string
    {
        return $this->contenu;
    }

    public function setContenu(string $contenu): static
    {
        $this->contenu = $contenu;

        return $this;
    }

    public function getDateCreation(): ?DateTimeInterface
    {
        return $this->dateCreation;
    }

    public function setDateCreation(?DateTimeInterface $dateCreation): static
    {
        $this->dateCreation = null === $dateCreation ? null : DateTimeImmutable::createFromInterface($dateCreation);

        return $this;
    }

    public function getDateModification(): ?DateTimeInterface
    {
        return $this->dateModification;
    }

    public function setDateModification(?DateTimeInterface $dateModification): static
    {
        $this->dateModification = null === $dateModification ? null : DateTimeImmutable::createFromInterface($dateModification);

        return $this;
    }

    #[ORM\PrePersist]
    public function initialiserDatesCreation(): void
    {
        $maintenant = new DateTimeImmutable();
        $this->dateCreation ??= $maintenant;
    }

    #[ORM\PreUpdate]
    public function initialiserDateModification(): void
    {
        $this->dateModification = new DateTimeImmutable();
    }
}
