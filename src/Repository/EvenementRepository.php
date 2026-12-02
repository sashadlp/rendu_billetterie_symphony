<?php

namespace App\Repository;

use App\Entity\Categorie;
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

    /**
     * Événements à venir, du plus proche au plus lointain, filtrés par catégorie si elle est fournie
     *
     * @return Evenement[]
     */
    public function findAVenir(?Categorie $categorie = null): array
    {
        // La catégorie est chargée en même temps pour éviter des requêtes supplémentaires à l'affichage
        $qb = $this->createQueryBuilder('e')
            ->innerJoin('e.categorie', 'c')
            ->addSelect('c')
            ->andWhere('e.dateEvenement >= :maintenant')
            ->setParameter('maintenant', new \DateTimeImmutable())
            ->orderBy('e.dateEvenement', 'ASC');

        if ($categorie !== null) {
            $qb->andWhere('e.categorie = :categorie')
                ->setParameter('categorie', $categorie);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Événements complets : les réservations non annulées occupent toutes les places
     *
     * @return Evenement[]
     */
    public function findComplets(): array
    {
        return $this->createQueryBuilder('e')
            ->innerJoin('e.reservations', 'r')
            ->andWhere('r.etat = true')
            ->groupBy('e.id')
            ->having('SUM(r.nbPlaces) >= e.nbPlaces')
            ->orderBy('e.dateEvenement', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
