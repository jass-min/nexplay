<?php

namespace App\Repository;

use App\Entity\Equipement;
use App\Entity\Tournoi;
use App\Enum\StatutTournoi;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Tournoi>
 */
class TournoiRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Tournoi::class);
    }

    /**
     * Tournois (non annulés) qui mobilisent déjà cet équipement
     * sur une période qui chevauche [$debut, $fin].
     *
     * Deux périodes se chevauchent si : debutA < finB ET finA > debutB.
     *
     * @return Tournoi[]
     */
    public function findConflitsPourEquipement(
        Equipement $equipement,
        \DateTimeInterface $debut,
        \DateTimeInterface $fin,
        ?int $exclureId = null
    ): array {
        $qb = $this->createQueryBuilder('t')
            ->join('t.equipements', 'e')
            ->where('e = :equipement')
            ->andWhere('t.statut != :annule')
            ->andWhere('t.dateDebut < :fin')
            ->andWhere('t.dateFin > :debut')
            ->setParameter('equipement', $equipement)
            ->setParameter('annule', StatutTournoi::ANNULE->value)
            ->setParameter('debut', $debut)
            ->setParameter('fin', $fin);

        if ($exclureId !== null) {
            $qb->andWhere('t.id != :id')->setParameter('id', $exclureId);
        }

        return $qb->getQuery()->getResult();
    }
}