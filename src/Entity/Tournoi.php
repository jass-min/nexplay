<?php

namespace App\Entity;

use App\Enum\StatutTournoi;
use App\Repository\TournoiRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: TournoiRepository::class)]
class Tournoi
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: "Le titre est obligatoire.")]
    #[Assert\Length(min: 3, max: 150)]
    private ?string $titre = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: "La description est obligatoire.")]
    private ?string $description = null;

    /** Annonce du tournoi (nom de fichier). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $affiche = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Assert\NotNull(message: "La date de début est obligatoire.")]
    private ?\DateTimeImmutable $dateDebut = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Assert\NotNull(message: "La date de fin est obligatoire.")]
    #[Assert\GreaterThan(propertyPath: 'dateDebut', message: "La date de fin doit être postérieure à la date de début.")]
    private ?\DateTimeImmutable $dateFin = null;

    #[ORM\Column]
    #[Assert\NotNull(message: "Le nombre de places est obligatoire.")]
    #[Assert\Positive(message: "Le nombre de places doit être au moins 1.")]
    private ?int $nbrPlacesMax = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotNull(message: "Les frais d'inscription sont obligatoires.")]
    #[Assert\PositiveOrZero(message: "Les frais ne peuvent pas être négatifs.")]
    private ?string $fraisInscription = null;

    #[ORM\Column(type: Types::STRING, length: 20, enumType: StatutTournoi::class)]
    private StatutTournoi $statut = StatutTournoi::OUVERT;

    /** Galerie : liste de noms de fichiers, stockée en JSON. */
    #[ORM\Column(type: Types::JSON)]
    private array $photos = [];

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: "Le jeu est obligatoire.")]
    private ?Jeu $jeu = null;

    /** Équipements mobilisés (bloqués) pendant le tournoi. */
    #[ORM\ManyToMany(targetEntity: Equipement::class)]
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getAffiche(): ?string
    {
        return $this->affiche;
    }

    public function setAffiche(?string $affiche): static
    {
        $this->affiche = $affiche;

        return $this;
    }

    public function getDateDebut(): ?\DateTimeImmutable
    {
        return $this->dateDebut;
    }

    public function setDateDebut(?\DateTimeImmutable $dateDebut): static
    {
        $this->dateDebut = $dateDebut;

        return $this;
    }

    public function getDateFin(): ?\DateTimeImmutable
    {
        return $this->dateFin;
    }

    public function setDateFin(?\DateTimeImmutable $dateFin): static
    {
        $this->dateFin = $dateFin;

        return $this;
    }

    public function getNbrPlacesMax(): ?int
    {
        return $this->nbrPlacesMax;
    }

    public function setNbrPlacesMax(?int $nbrPlacesMax): static
    {
        $this->nbrPlacesMax = $nbrPlacesMax;

        return $this;
    }

    public function getFraisInscription(): ?string
    {
        return $this->fraisInscription;
    }

    public function setFraisInscription(?string $fraisInscription): static
    {
        $this->fraisInscription = $fraisInscription;

        return $this;
    }

    public function getStatut(): StatutTournoi
    {
        return $this->statut;
    }

    public function setStatut(StatutTournoi $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    /** @return list<string> */
    public function getPhotos(): array
    {
        return $this->photos;
    }

    public function addPhoto(string $photo): static
    {
        $this->photos[] = $photo;

        return $this;
    }

    public function removePhoto(string $photo): static
    {
        $this->photos = array_values(array_filter(
            $this->photos,
            static fn (string $p) => $p !== $photo
        ));

        return $this;
    }

    public function getJeu(): ?Jeu
    {
        return $this->jeu;
    }

    public function setJeu(?Jeu $jeu): static
    {
        $this->jeu = $jeu;

        return $this;
    }

    /** @return Collection<int, Equipement> */
    public function getEquipements(): Collection
    {
        return $this->equipements;
    }

    public function addEquipement(Equipement $equipement): static
    {
        if (!$this->equipements->contains($equipement)) {
            $this->equipements->add($equipement);
        }

        return $this;
    }

    public function removeEquipement(Equipement $equipement): static
    {
        $this->equipements->removeElement($equipement);

        return $this;
    }
}