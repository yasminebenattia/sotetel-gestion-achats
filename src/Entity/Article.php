<?php

namespace App\Entity;

use App\Repository\ArticleRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ArticleRepository::class)]
class Article
{
    public const CATEGORIES = [
        'switch' => 'Switch',
        'routeur' => 'Routeur',
        'firewall' => 'Firewall',
        'point_acces' => 'Point d\'accès',
        'serveur' => 'Serveur',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true)]
    #[Assert\NotBlank(message: 'La référence est obligatoire.')]
    private ?string $reference = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'La désignation est obligatoire.')]
    private ?string $designation = null;

    #[ORM\Column(length: 30)]
    #[Assert\Choice(choices: ['switch', 'routeur', 'firewall', 'point_acces', 'serveur'], message: 'Catégorie invalide.')]
    private ?string $categorie = null;

    #[ORM\ManyToOne(targetEntity: Fournisseur::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Fournisseur $fournisseur = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 3)]
    #[Assert\PositiveOrZero(message: 'Le prix d\'achat doit être positif.')]
    private ?string $prixAchat = '0.000';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 3)]
    #[Assert\PositiveOrZero(message: 'Le prix de vente doit être positif.')]
    private ?string $prixVente = '0.000';

    #[ORM\Column]
    #[Assert\PositiveOrZero(message: 'La quantité en stock ne peut pas être négative.')]
    private ?int $quantiteStock = 0;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private ?int $seuilAlerte = 5;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photo = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateAjout = null;

    public function __construct()
    {
        $this->dateAjout = new \DateTimeImmutable();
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

    public function getDesignation(): ?string
    {
        return $this->designation;
    }

    public function setDesignation(string $designation): static
    {
        $this->designation = $designation;
        return $this;
    }

    public function getCategorie(): ?string
    {
        return $this->categorie;
    }

    public function setCategorie(string $categorie): static
    {
        $this->categorie = $categorie;
        return $this;
    }

    public function getCategorieLabel(): string
    {
        return self::CATEGORIES[$this->categorie] ?? $this->categorie;
    }

    public function getFournisseur(): ?Fournisseur
    {
        return $this->fournisseur;
    }

    public function setFournisseur(?Fournisseur $fournisseur): static
    {
        $this->fournisseur = $fournisseur;
        return $this;
    }

    public function getPrixAchat(): ?string
    {
        return $this->prixAchat;
    }

    public function setPrixAchat(string $prixAchat): static
    {
        $this->prixAchat = $prixAchat;
        return $this;
    }

    public function getPrixVente(): ?string
    {
        return $this->prixVente;
    }

    public function setPrixVente(string $prixVente): static
    {
        $this->prixVente = $prixVente;
        return $this;
    }

    public function getQuantiteStock(): ?int
    {
        return $this->quantiteStock;
    }

    public function setQuantiteStock(int $quantiteStock): static
    {
        $this->quantiteStock = $quantiteStock;
        return $this;
    }

    public function getSeuilAlerte(): ?int
    {
        return $this->seuilAlerte;
    }

    public function setSeuilAlerte(int $seuilAlerte): static
    {
        $this->seuilAlerte = $seuilAlerte;
        return $this;
    }

    public function getPhoto(): ?string
    {
        return $this->photo;
    }

    public function setPhoto(?string $photo): static
    {
        $this->photo = $photo;
        return $this;
    }

    public function getDateAjout(): ?\DateTimeImmutable
    {
        return $this->dateAjout;
    }

    public function isStockBas(): bool
    {
        return $this->quantiteStock <= $this->seuilAlerte;
    }

    public function getMarge(): float
    {
        return (float) $this->prixVente - (float) $this->prixAchat;
    }
}