<?php

namespace App\Entity;

use App\Repository\BudgetRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: BudgetRepository::class)]
class Budget
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: Projet::class)]
    #[ORM\JoinColumn(nullable: false, unique: true)]
    private ?Projet $projet = null;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 3)]
    #[Assert\Positive(message: 'Le montant alloué doit être supérieur à 0.')]
    private ?string $montantAlloue = '0.000';

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $periode = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateCreation = null;

    #[ORM\OneToMany(targetEntity: MouvementBudget::class, mappedBy: 'budget', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['dateMouvement' => 'DESC'])]
    private Collection $mouvements;

    public function __construct()
    {
        $this->dateCreation = new \DateTimeImmutable();
        $this->mouvements = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProjet(): ?Projet
    {
        return $this->projet;
    }

    public function setProjet(?Projet $projet): static
    {
        $this->projet = $projet;
        return $this;
    }

    public function getMontantAlloue(): ?string
    {
        return $this->montantAlloue;
    }

    public function setMontantAlloue(string $montantAlloue): static
    {
        $this->montantAlloue = $montantAlloue;
        return $this;
    }

    public function getPeriode(): ?string
    {
        return $this->periode;
    }

    public function setPeriode(?string $periode): static
    {
        $this->periode = $periode;
        return $this;
    }

    public function getDateCreation(): ?\DateTimeImmutable
    {
        return $this->dateCreation;
    }

    /**
     * @return Collection<int, MouvementBudget>
     */
    public function getMouvements(): Collection
    {
        return $this->mouvements;
    }

    public function addMouvement(MouvementBudget $mouvement): static
    {
        if (!$this->mouvements->contains($mouvement)) {
            $this->mouvements->add($mouvement);
            $mouvement->setBudget($this);
        }
        return $this;
    }

    /**
     * Montant consommé = somme des sorties - somme des entrées additionnelles
     */
    public function getMontantConsomme(): float
    {
        $consomme = 0.0;
        foreach ($this->mouvements as $mouvement) {
            if ($mouvement->getType() === 'sortie') {
                $consomme += (float) $mouvement->getMontant();
            } else {
                $consomme -= (float) $mouvement->getMontant();
            }
        }
        return $consomme;
    }

    public function getMontantRestant(): float
    {
        return (float) $this->montantAlloue - $this->getMontantConsomme();
    }

    public function getPourcentageConsomme(): float
    {
        if ((float) $this->montantAlloue <= 0) {
            return 0.0;
        }
        return min(100, ($this->getMontantConsomme() / (float) $this->montantAlloue) * 100);
    }

    public function isDepasse(): bool
    {
        return $this->getMontantConsomme() > (float) $this->montantAlloue;
    }

    public function isProcheDuSeuil(): bool
    {
        return $this->getPourcentageConsomme() >= 80 && !$this->isDepasse();
    }
}