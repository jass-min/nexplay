<?php

namespace App\Entity;

use App\Repository\JeuRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: JeuRepository::class)]
class Jeu
{
    public const GENRES = ['Sport', 'Action', 'Aventure', 'Course', 'Combat', 'Stratégie'];
    public const PLATEFORMES = ['PC', 'PS5', 'Xbox', 'Nintendo Switch', 'VR'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: "Le titre est obligatoire.")]
    #[Assert\Length(min: 2, max: 150)]
    private ?string $titre = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: "Le genre est obligatoire.")]
    #[Assert\Choice(choices: self::GENRES, message: "Genre invalide.")]
    private ?string $genre = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: "La plateforme est obligatoire.")]
    #[Assert\Choice(choices: self::PLATEFORMES, message: "Plateforme invalide.")]
    private ?string $plateforme = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $jaquette = null;

    /**
     * Côté inverse de la relation ManyToMany avec Equipement.
     */
    #[ORM\ManyToMany(targetEntity: Equipement::class, mappedBy: 'jeux')]
    private Collection $equipements;

    public function __construct()
    {
        $this->equipements = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(?string $titre): static
    {
        $this->titre = $titre;

        return $this;
    }

    public function getGenre(): ?string
    {
        return $this->genre;
    }

    public function setGenre(?string $genre): static
    {
        $this->genre = $genre;

        return $this;
    }

    public function getPlateforme(): ?string
    {
        return $this->plateforme;
    }

    public function setPlateforme(?string $plateforme): static
    {
        $this->plateforme = $plateforme;

        return $this;
    }

    public function getJaquette(): ?string
    {
        return $this->jaquette;
    }

    public function setJaquette(?string $jaquette): static
    {
        $this->jaquette = $jaquette;

        return $this;
    }

    /**
     * @return Collection<int, Equipement>
     */
    public function getEquipements(): Collection
    {
        return $this->equipements;
    }

    public function addEquipement(Equipement $equipement): static
    {
        if (!$this->equipements->contains($equipement)) {
            $this->equipements->add($equipement);
            $equipement->addJeu($this);
        }

        return $this;
    }

    public function removeEquipement(Equipement $equipement): static
    {
        if ($this->equipements->removeElement($equipement)) {
            $equipement->removeJeu($this);
        }

        return $this;
    }
}