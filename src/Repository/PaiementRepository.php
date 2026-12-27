
<?php

namespace App\Repository;

use App\Entity\Inscription;
use App\Entity\Paiement;
use App\Entity\Reservation;
use App\Entity\Vente;
use App\Enum\StatutPaiement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class PaiementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Paiement::class);
    }

    /**
     * @return Paiement[]
     */
    public function findByReservation(Reservation $reservation): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.reservation = :reservation')
            ->setParameter('reservation', $reservation)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Paiement[]
     */
    public function findByVente(Vente $vente): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.vente = :vente')
            ->setParameter('vente', $vente)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Paiement[]
     */
    public function findByInscription(Inscription $inscription): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.inscription = :inscription')
            ->setParameter('inscription', $inscription)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Paiement[]
     */
    public function findByStatut(StatutPaiement $statut): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.statut = :statut')
            ->setParameter('statut', $statut)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Paiement[]
     */
    public function findRecentPaiements(int $limit = 10): array
    {
        return $this->createQueryBuilder('p')
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
