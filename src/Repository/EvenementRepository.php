<?php

namespace App\Repository;

use App\Entity\Evenement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Evenement>
 */
class EvenementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Evenement::class);
    }

public function findUpcoming(?int $categorieId = null): array
    {
        $qb = $this->createQueryBuilder('e')
            ->andWhere('e.dateEvenement >= :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('e.dateEvenement', 'ASC');

        if ($categorieId !== null) {
            $qb->andWhere('e.categorie = :categorieId')
               ->setParameter('categorieId', $categorieId);
        }

        return $qb->getQuery()->getResult();
    }
}
