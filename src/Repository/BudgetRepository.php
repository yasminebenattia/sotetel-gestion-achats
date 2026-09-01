<?php

namespace App\Repository;

use App\Entity\Budget;
use App\Entity\Projet;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Budget>
 */
class BudgetRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Budget::class);
    }

    /**
     * @return Budget[]
     */
    public function findAllOrderedByDate(): array
    {
        return $this->createQueryBuilder('b')
            ->orderBy('b.dateCreation', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByProjet(Projet $projet): ?Budget
    {
        return $this->createQueryBuilder('b')
            ->where('b.projet = :projet')
            ->setParameter('projet', $projet)
            ->getQuery()
            ->getOneOrNullResult();
    }
}