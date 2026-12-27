
<?php

namespace App\Entity;

use App\Repository\LigneVenteRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: LigneVenteRepository::class)]
class LigneVente
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    #[Assert\Positive(message: 'La quantité doit être supérieure à zéro.')]
    private int $quantite = 1;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\PositiveOrZero(message: 'Le prix unitaire doit être positif ou nul.')]
    private string $prixUnitaire = '0.00';

    #[ORM\ManyToOne(inversedBy: 'lignesVente')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Vente $vente = null;

    #[ORM\ManyToOne(targetEntity: ProduitConsommable::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?ProduitConsommable $produit = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getQuantite(): int
    {
        return $this->quantite;
    }

    public function setQuantite(int $quantite): static
    {
        $this->quantite = $quantite;
        return $this;
    }

    public function getPrixUnitaire(): string
    {
        return $this->prixUnitaire;
    }

    public function setPrixUnitaire(string $prixUnitaire): static
    {
        $this->prixUnitaire = $prixUnitaire;
        return $this;
    }

    public function getVente(): ?Vente
    {
        return $this->vente;
    }

    public function setVente(Vente $vente): static
    {
        $this->vente = $vente;
        return $this;
    }

    public function getProduit(): ?ProduitConsommable
    {
        return $this->produit;
    }

    public function setProduit(ProduitConsommable $produit): static
    {
        $this->produit = $produit;
        return $this;
    }

    public function calculerSousTotal(): string
    {
        $prixEnCentimes = (int) round((float) $this->prixUnitaire * 100);
        $totalEnCentimes = $prixEnCentimes * $this->quantite;

        return number_format($totalEnCentimes / 100, 2, '.', '');
    }
}
