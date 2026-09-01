<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\Vente;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Vente>
 */
class VenteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Vente::class);
    }

    /**
     * @return Vente[]
     */
    public function findAllOrderedByDate(): array
    {
        return $this->createQueryBuilder('v')
            ->orderBy('v.dateVente', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Vente[]
     */
    public function findByVendeur(User $vendeur): array
    {
        return $this->createQueryBuilder('v')
            ->where('v.vendeur = :vendeur')
            ->setParameter('vendeur', $vendeur)
            ->orderBy('v.dateVente', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function generateNextReference(): string
    {
        $year = date('Y');
        $count = (int) $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->where('v.reference LIKE :pattern')
            ->setParameter('pattern', 'VTE-' . $year . '-%')
            ->getQuery()
            ->getSingleScalarResult();

        return sprintf('VTE-%s-%04d', $year, $count + 1);
    }
}