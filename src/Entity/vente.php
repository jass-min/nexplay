
<?php

namespace App\Entity;

use App\Enum\StatutVente;
use App\Repository\VenteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: VenteRepository::class)]
class Vente
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateVente = null;

    #[ORM\Column(enumType: StatutVente::class)]
    private StatutVente $statut = StatutVente::EN_COURS;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\PositiveOrZero]
    private string $montantTotal = '0.00';

    #[ORM\ManyToOne(inversedBy: 'ventes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    /**
     * @var Collection<int, LigneVente>
     */
    #[ORM\OneToMany(
        mappedBy: 'vente',
        targetEntity: LigneVente::class,
        cascade: ['persist', 'remove'],
        orphanRemoval: true
    )]
    private Collection $lignesVente;

    public function __construct()
    {
        $this->dateVente = new \DateTimeImmutable();
        $this->lignesVente = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateVente(): ?\DateTimeImmutable
    {
        return $this->dateVente;
    }

    public function setDateVente(\DateTimeImmutable $dateVente): static
    {
        $this->dateVente = $dateVente;

        return $this;
    }

    public function getStatut(): StatutVente
    {
        return $this->statut;
    }

    public function setStatut(StatutVente $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getMontantTotal(): string
    {
        return $this->montantTotal;
    }

    public function setMontantTotal(string $montantTotal): static
    {
        $this->montantTotal = $montantTotal;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(User $user): static
    {
        $this->user = $user;

        return $this;
    }

    /**
     * @return Collection<int, LigneVente>
     */
    public function getLignesVente(): Collection
    {
        return $this->lignesVente;
    }

    public function ajouterLigne(LigneVente $ligne): static
    {
        if (!$this->lignesVente->contains($ligne)) {
            $this->lignesVente->add($ligne);
            $ligne->setVente($this);
        }

        return $this;
    }

    public function retirerLigne(LigneVente $ligne): static
    {
        $this->lignesVente->removeElement($ligne);

        return $this;
    }

    public function ajouterArticle(ProduitConsommable $produit, int $qte): void
    {
        if ($qte <= 0) {
            throw new \InvalidArgumentException(
                'La quantité doit être supérieure à zéro.'
            );
        }

        if (!$produit->isEstActif() || $produit->getStock() < $qte) {
            throw new \InvalidArgumentException(
                'Produit indisponible ou stock insuffisant.'
            );
        }

        $prix = $produit->getPrix();

        if ($prix === null || (float) $prix < 0) {
            throw new \InvalidArgumentException(
                'Prix du produit invalide.'
            );
        }

        $ligne = new LigneVente();
        $ligne->setProduit($produit);
        $ligne->setQuantite($qte);
        $ligne->setPrixUnitaire($prix);

        $this->ajouterLigne($ligne);
        $this->calculerTotal();
    }

    public function retirerArticle(ProduitConsommable $produit): void
    {
        foreach ($this->lignesVente as $ligne) {
            if ($ligne->getProduit() === $produit) {
                $this->retirerLigne($ligne);
                break;
            }
        }

        $this->calculerTotal();
    }

    public function calculerTotal(): string
    {
        $total = 0;

        foreach ($this->lignesVente as $ligne) {
            $total += (float) $ligne->calculerSousTotal();
        }

        $this->montantTotal = number_format($total, 2, '.', '');

        return $this->montantTotal;
    }

    public function annuler(): void
    {
        $this->statut = StatutVente::ANNULEE;
    }

    public function valider(): void
    {
        if ($this->lignesVente->isEmpty()) {
            throw new \LogicException(
                'Une vente doit contenir au moins un article.'
            );
        }

        if ($this->user === null) {
            throw new \LogicException(
                'Une vente doit être associée à un utilisateur.'
            );
        }

        $this->calculerTotal();
        $this->statut = StatutVente::VALIDEE;
    }
}
