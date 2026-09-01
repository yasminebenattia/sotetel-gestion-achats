<?php

namespace App\Repository;

use App\Entity\Article;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Article>
 */
class ArticleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Article::class);
    }

    /**
     * @return Article[]
     */
    public function findAllOrderedByDesignation(): array
    {
        return $this->createQueryBuilder('a')
            ->orderBy('a.designation', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Article[]
     */
    public function findStockBas(): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.quantiteStock <= a.seuilAlerte')
            ->orderBy('a.quantiteStock', 'ASC')
            ->getQuery()
            ->getResult();
    }
}