
<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\Vente;
use App\Enum\StatutVente;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class VenteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Vente::class);
    }

    /**
     * @return Vente[]
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('v')
            ->andWhere('v.user = :user')
            ->setParameter('user', $user)
            ->orderBy('v.dateVente', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Vente[]
     */
    public function findByStatut(StatutVente $statut): array
    {
        return $this->createQueryBuilder('v')
            ->andWhere('v.statut = :statut')
            ->setParameter('statut', $statut)
            ->orderBy('v.dateVente', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Vente[]
     */
    public function findRecentVentes(int $limit = 10): array
    {
        return $this->createQueryBuilder('v')
            ->orderBy('v.dateVente', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
