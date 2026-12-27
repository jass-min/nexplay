<?php

namespace App\Repository;

use App\Entity\Inscription;
use App\Entity\Tournoi;
use App\Entity\User;
use App\Enum\StatutInscription;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Inscription>
 */
class InscriptionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Inscription::class);
    }

    /**
     * Nombre d'inscriptions non annulées pour un tournoi.
     */
    public function countInscriptionsActives(Tournoi $tournoi): int
    {
        return (int) $this->createQueryBuilder('i')
            ->select('COUNT(i.id)')
            ->andWhere('i.tournoi = :tournoi')
            ->andWhere('i.statut != :annulee')
            ->setParameter('tournoi', $tournoi)
            ->setParameter('annulee', StatutInscription::ANNULEE->value)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Vérifie si l'utilisateur possède déjà une inscription active.
     */
    public function hasActiveInscription(User $user, Tournoi $tournoi): bool
    {
        $count = $this->createQueryBuilder('i')
            ->select('COUNT(i.id)')
            ->andWhere('i.user = :user')
            ->andWhere('i.tournoi = :tournoi')
            ->andWhere('i.statut != :annulee')
            ->setParameter('user', $user)
            ->setParameter('tournoi', $tournoi)
            ->setParameter('annulee', StatutInscription::ANNULEE->value)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $count > 0;
    }

    /**
     * Inscriptions d'un utilisateur.
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.user = :user')
            ->setParameter('user', $user)
            ->orderBy('i.dateInscription', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Inscriptions d'un tournoi.
     */
    public function findByTournoi(Tournoi $tournoi): array
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.tournoi = :tournoi')
            ->setParameter('tournoi', $tournoi)
            ->orderBy('i.dateInscription', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
