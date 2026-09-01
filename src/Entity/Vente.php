<?php

namespace App\Entity;

use App\Repository\VenteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: VenteRepository::class)]
class Vente
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30, unique: true)]
    private ?string $reference = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Le nom du client est obligatoire.')]
    private ?string $client = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $vendeur = null;

    #[ORM\Column(length: 20)]
    private string $statut = 'brouillon';

    #[ORM\Column]
    private ?\DateTimeImmutable $dateVente = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateFinalisation = null;

    #[ORM\OneToMany(targetEntity: LigneVente::class, mappedBy: 'vente', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $lignes;

    public function __construct()
    {
        $this->dateVente = new \DateTimeImmutable();
        $this->lignes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(string $reference): static
    {
        $this->reference = $reference;
        return $this;
    }

    public function getClient(): ?string
    {
        return $this->client;
    }

    public function setClient(string $client): static
    {
        $this->client = $client;
        return $this;
    }

    public function getVendeur(): ?User
    {
        return $this->vendeur;
    }

    public function setVendeur(?User $vendeur): static
    {
        $this->vendeur = $vendeur;
        return $this;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;
        return $this;
    }

    public function getDateVente(): ?\DateTimeImmutable
    {
        return $this->dateVente;
    }

    public function getDateFinalisation(): ?\DateTimeImmutable
    {
        return $this->dateFinalisation;
    }

    public function setDateFinalisation(?\DateTimeImmutable $dateFinalisation): static
    {
        $this->dateFinalisation = $dateFinalisation;
        return $this;
    }

    /**
     * @return Collection<int, LigneVente>
     */
    public function getLignes(): Collection
    {
        return $this->lignes;
    }

    public function addLigne(LigneVente $ligne): static
    {
        if (!$this->lignes->contains($ligne)) {
            $this->lignes->add($ligne);
            $ligne->setVente($this);
        }
        return $this;
    }

    public function removeLigne(LigneVente $ligne): static
    {
        $this->lignes->removeElement($ligne);
        return $this;
    }

    public function getMontantTotal(): float
    {
        $total = 0.0;
        foreach ($this->lignes as $ligne) {
            $total += $ligne->getSousTotal();
        }
        return $total;
    }

    public function getMargeTotal(): float
    {
        $marge = 0.0;
        foreach ($this->lignes as $ligne) {
            $marge += $ligne->getMarge();
        }
        return $marge;
    }

    public function isModifiable(): bool
    {
        return $this->statut === 'brouillon';
    }
}