<?php

namespace App\Entity;

use App\Repository\HistoriqueStatutCommandeRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: HistoriqueStatutCommandeRepository::class)]
class HistoriqueStatutCommande
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: CommandeAchat::class, inversedBy: 'historique')]
    #[ORM\JoinColumn(nullable: false)]
    private ?CommandeAchat $commande = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $ancienStatut = null;

    #[ORM\Column(length: 20)]
    private ?string $nouveauStatut = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $utilisateur = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $commentaire = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateChangement = null;

    public function __construct()
    {
        $this->dateChangement = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCommande(): ?CommandeAchat
    {
        return $this->commande;
    }

    public function setCommande(?CommandeAchat $commande): static
    {
        $this->commande = $commande;
        return $this;
    }

    public function getAncienStatut(): ?string
    {
        return $this->ancienStatut;
    }

    public function setAncienStatut(?string $ancienStatut): static
    {
        $this->ancienStatut = $ancienStatut;
        return $this;
    }

    public function getNouveauStatut(): ?string
    {
        return $this->nouveauStatut;
    }

    public function setNouveauStatut(string $nouveauStatut): static
    {
        $this->nouveauStatut = $nouveauStatut;
        return $this;
    }

    public function getUtilisateur(): ?User
    {
        return $this->utilisateur;
    }

    public function setUtilisateur(?User $utilisateur): static
    {
        $this->utilisateur = $utilisateur;
        return $this;
    }

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function setCommentaire(?string $commentaire): static
    {
        $this->commentaire = $commentaire;
        return $this;
    }

    public function getDateChangement(): ?\DateTimeImmutable
    {
        return $this->dateChangement;
    }

    public function getStatutLabel(string $statut): string
    {
        return CommandeAchat::STATUTS[$statut] ?? $statut;
    }
}