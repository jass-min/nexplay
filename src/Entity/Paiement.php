
<?php

namespace App\Entity;

use App\Enum\ModePaiement;
use App\Enum\StatutPaiement;
use App\Repository\PaiementRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: PaiementRepository::class)]
#[Assert\Callback(callback: 'validerUneSeuleOperation')]
class Paiement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(enumType: StatutPaiement::class)]
    private StatutPaiement $statut = StatutPaiement::EN_ATTENTE;

    #[ORM\Column(enumType: ModePaiement::class)]
    private ModePaiement $mode = ModePaiement::ESPECES;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\Positive(message: 'Le montant doit être supérieur à zéro.')]
    private string $montant = '0.00';

    #[ORM\ManyToOne(targetEntity: Reservation::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?Reservation $reservation = null;

    #[ORM\ManyToOne(targetEntity: Vente::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?Vente $vente = null;

    #[ORM\ManyToOne(targetEntity: Inscription::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?Inscription $inscription = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function validerUneSeuleOperation(
        ExecutionContextInterface $context
    ): void {
        $nombreRelations = (int) ($this->reservation !== null)
            + (int) ($this->vente !== null)
            + (int) ($this->inscription !== null);

        if ($nombreRelations !== 1) {
            $context->buildViolation(
                'Un paiement doit être lié à une seule réservation, vente ou inscription.'
            )
                ->atPath('reservation')
                ->addViolation();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getStatut(): StatutPaiement
    {
        return $this->statut;
    }

    public function setStatut(StatutPaiement $statut): static
    {
        $this->statut = $statut;
        return $this;
    }

    public function getMode(): ModePaiement
    {
        return $this->mode;
    }

    public function setMode(ModePaiement $mode): static
    {
        $this->mode = $mode;
        return $this;
    }

    public function getMontant(): string
    {
        return $this->montant;
    }

    public function setMontant(string $montant): static
    {
        $this->montant = $montant;
        return $this;
    }

    public function getReservation(): ?Reservation
    {
        return $this->reservation;
    }

    public function setReservation(?Reservation $reservation): static
    {
        $this->reservation = $reservation;
        return $this;
    }

    public function getVente(): ?Vente
    {
        return $this->vente;
    }

    public function setVente(?Vente $vente): static
    {
        $this->vente = $vente;
        return $this;
    }

    public function getInscription(): ?Inscription
    {
        return $this->inscription;
    }

    public function setInscription(?Inscription $inscription): static
    {
        $this->inscription = $inscription;
        return $this;
    }

    public function valider(): void
    {
        $this->statut = StatutPaiement::PAYE;
    }

    public function rembourser(): void
    {
        if ($this->statut !== StatutPaiement::PAYE) {
            throw new \LogicException(
                'Seul un paiement effectué peut être remboursé.'
            );
        }

        $this->statut = StatutPaiement::REMBOURSE;
    }

    public function genererRecu(): string
    {
        return sprintf(
            "Reçu de paiement N° %d\nDate : %s\nMontant : %s TND\nMode : %s\nStatut : %s",
            $this->id ?? 0,
            $this->createdAt?->format('d/m/Y H:i') ?? '',
            $this->montant,
            $this->mode->label(),
            $this->statut->label()
        );
    }
}
