<?php

namespace App\Entity;

use App\Enum\TypeEquipement;
use App\Repository\EquipementRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

use App\Enum\StatutEquipement;

#[ORM\Entity(repositoryClass: EquipementRepository::class)]
class Equipement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: "Le nom est obligatoire.")]
    #[Assert\Length(min: 2, max: 100)]
    private ?string $nom = null;

   #[ORM\Column(type: Types::STRING, length: 20, enumType: TypeEquipement::class)]
    #[Assert\NotNull(message: "Le type est obligatoire.")]
    private ?TypeEquipement $type = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photo = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotNull(message: "Le prix horaire est obligatoire.")]
    #[Assert\Positive(message: "Le prix horaire doit être strictement positif.")]
    private ?string $prixHeure = null;

    #[ORM\Column]
    #[Assert\NotNull(message: "La capacité est obligatoire.")]
    #[Assert\Positive(message: "La capacité doit être au moins 1.")]
    private ?int $capacite = null;

    #[ORM\Column(type: Types::STRING, length: 20, enumType: StatutEquipement::class)]
    private StatutEquipement $statut = StatutEquipement::ACTIF;

    /**
     * Côté propriétaire de la relation ManyToMany avec Jeu.
     */
    #[ORM\ManyToMany(targetEntity: Jeu::class, inversedBy: 'equipements')]
    private Collection $jeux;

    public function __construct()
    {
        $this->jeux = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getType(): ?TypeEquipement
    {
        return $this->type;
    }

    public function setType(?TypeEquipement $type): static
    {
        $this->type = $type;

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

    // Doctrine retourne les colonnes DECIMAL sous forme de chaînes en PHP afin de préserver la précision des valeurs décimales.

    public function getPrixHeure(): ?string 
    {
        return $this->prixHeure;
    }

    public function setPrixHeure(?  string $prixHeure): static
    {
        $this->prixHeure = $prixHeure;

        return $this;
    }

    public function getCapacite(): ?int
    {
        return $this->capacite;
    }

    public function setCapacite(?int $capacite): static
    {
        $this->capacite = $capacite;

        return $this;
    }

    public function getStatut(): StatutEquipement
    {
        return $this->statut;
    }

    public function setStatut(StatutEquipement $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    //La règle « seul un équipement ACTIF peut être réservé » est maintenant exprimée par estReservable()

    public function estReservable(): bool
    {
        return $this->statut === StatutEquipement::ACTIF;
    }


    /**
     * @return Collection<int, Jeu>
     */
    public function getJeux(): Collection
    {
        return $this->jeux;
    }

    public function addJeu(Jeu $jeu): static
    {
        if (!$this->jeux->contains($jeu)) {
            $this->jeux->add($jeu);
        }

        return $this;
    }

    public function removeJeu(Jeu $jeu): static
    {
        $this->jeux->removeElement($jeu);

        return $this;
    }
}