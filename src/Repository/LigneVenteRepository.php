
<?php

namespace App\Repository;

use App\Entity\LigneVente;
use App\Entity\ProduitConsommable;
use App\Entity\Vente;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class LigneVenteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LigneVente::class);
    }

    /**
     * @return LigneVente[]
     */
    public function findByVente(Vente $vente): array
    {
        return $this->createQueryBuilder('l')
            ->andWhere('l.vente = :vente')
            ->setParameter('vente', $vente)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return LigneVente[]
     */
    public function findByProduit(ProduitConsommable $produit): array
    {
        return $this->createQueryBuilder('l')
            ->andWhere('l.produit = :produit')
            ->setParameter('produit', $produit)
            ->getQuery()
            ->getResult();
    }
}
