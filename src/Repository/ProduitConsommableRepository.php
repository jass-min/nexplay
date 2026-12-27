
<?php

namespace App\Repository;

use App\Entity\ProduitConsommable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ProduitConsommable>
 */
class ProduitConsommableRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProduitConsommable::class);
    }

    public function findActiveProducts(): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.estActif = :actif')
            ->setParameter('actif', true)
            ->orderBy('p.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findAvailableProducts(): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.estActif = :actif')
            ->andWhere('p.stock > 0')
            ->setParameter('actif', true)
            ->orderBy('p.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findLowStockProducts(int $limit = 5): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.stock <= :limit')
            ->setParameter('limit', $limit)
            ->orderBy('p.stock', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
