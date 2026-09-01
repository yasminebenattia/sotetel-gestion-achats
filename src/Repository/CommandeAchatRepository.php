<?php

namespace App\Repository;

use App\Entity\CommandeAchat;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CommandeAchat>
 */
class CommandeAchatRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CommandeAchat::class);
    }

    /**
     * @return CommandeAchat[]
     */
    public function findAllOrderedByDate(): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.dateCommande', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countEnAttenteValidation(): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.statut = :statut')
            ->setParameter('statut', 'soumise')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function generateNextReference(): string
    {
        $year = date('Y');
        $count = (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.reference LIKE :pattern')
            ->setParameter('pattern', 'CMD-' . $year . '-%')
            ->getQuery()
            ->getSingleScalarResult();

        return sprintf('CMD-%s-%04d', $year, $count + 1);
    }
}