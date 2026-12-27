
<?php

namespace App\Repository;

use App\Entity\Equipement;
use App\Entity\Reservation;
use App\Enum\StatutReservation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /**
     * Recherche les réservations qui chevauchent une période
     * pour un équipement donné.
     */
    public function findReservationsEnConflit(
        Equipement $equipement,
        \DateTimeImmutable $dateDebut,
        \DateTimeImmutable $dateFin
    ): array {
        return $this->createQueryBuilder('r')
            ->andWhere('r.equipement = :equipement')
            ->andWhere('r.dateDebut < :dateFin')
            ->andWhere('r.dateFin > :dateDebut')
            ->andWhere('r.statut NOT IN (:statutsExclus)')
            ->setParameter('equipement', $equipement)
            ->setParameter('dateDebut', $dateDebut)
            ->setParameter('dateFin', $dateFin)
            ->setParameter('statutsExclus', [
                StatutReservation::ANNULEE,
                StatutReservation::TERMINEE,
            ])
            ->getQuery()
            ->getResult();
    }

    /**
     * Vérifie si un équipement est disponible
     * pendant la période demandée.
     */
    public function estDisponible(
        Equipement $equipement,
        \DateTimeImmutable $dateDebut,
        \DateTimeImmutable $dateFin
    ): bool {
        return count(
            $this->findReservationsEnConflit(
                $equipement,
                $dateDebut,
                $dateFin
            )
        ) === 0;
    }
}
