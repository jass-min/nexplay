
<?php

namespace App\Entity;

use App\Enum\StatutReservation;
use App\Repository\ReservationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
class Reservation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Assert\NotNull(message: "La date de début est obligatoire.")]
    private ?\DateTimeImmutable $dateDebut = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Assert\NotNull(message: "La date de fin est obligatoire.")]
    private ?\DateTimeImmutable $dateFin = null;

    #[ORM\Column(
        type: Types::STRING,
        length: 20,
        enumType: StatutReservation::class
    )]
    private StatutReservation $statut = StatutReservation::EN_ATTENTE;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    // Une réservation appartient à un seul utilisateur.
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    // Une réservation concerne un seul équipement.
    #[ORM\ManyToOne(targetEntity: Equipement::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Equipement $equipement = null;

    // Une réservation peut concerner un jeu, ou aucun jeu.
    #[ORM\ManyToOne(targetEntity: Jeu::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?Jeu $jeu = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getStatut(): StatutReservation
    {
        return $this->statut;
    }

    public function setStatut(StatutReservation $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getEquipement(): ?Equipement
    {
        return $this->equipement;
    }

    public function setEquipement(?Equipement $equipement): static
    {
        $this->equipement = $equipement;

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

    // Confirmer une réservation.
    public function confirmer(): void
    {
        if ($this->statut === StatutReservation::EN_ATTENTE) {
            $this->statut = StatutReservation::CONFIRMEE;
        }
    }

    // Annuler une réservation.
    public function annuler(): void
    {
        if (
            $this->statut === StatutReservation::EN_ATTENTE
            || $this->statut === StatutReservation::CONFIRMEE
        ) {
            $this->statut = StatutReservation::ANNULEE;
        }
    }

    // Calculer le montant selon le prix horaire de l'équipement.
    public function calculerMontant(): string
    {
        if (
            $this->dateDebut === null
            || $this->dateFin === null
            || $this->equipement === null
            || $this->dateFin <= $this->dateDebut
        ) {
            return '0.00';
        }

        $prixHeure = (float) $this->equipement->getPrixHeure();

        $dureeSecondes = $this->dateFin->getTimestamp()
            - $this->dateDebut->getTimestamp();

        $dureeHeures = $dureeSecondes / 3600;

        return number_format($prixHeure * $dureeHeures, 2, '.', '');
    }

    // Vérifier si une autre réservation occupe le même équipement
    // pendant une période qui chevauche celle-ci.
    // Retourne true s'il existe un conflit.
    public function verifierConflit(iterable $reservations): bool
    {
        if (
            $this->dateDebut === null
            || $this->dateFin === null
            || $this->equipement === null
        ) {
            return false;
        }

        foreach ($reservations as $reservation) {
            if ($reservation === $this) {
                continue;
            }

            if (
                $reservation->getEquipement() !== $this->equipement
                || $reservation->getDateDebut() === null
                || $reservation->getDateFin() === null
            ) {
                continue;
            }

            if (
                $reservation->getStatut() === StatutReservation::ANNULEE
                || $reservation->getStatut() === StatutReservation::TERMINEE
            ) {
                continue;
            }

            $chevauchement =
                $this->dateDebut < $reservation->getDateFin()
                && $this->dateFin > $reservation->getDateDebut();

            if ($chevauchement) {
                return true;
            }
        }

        return false;
    }
}
