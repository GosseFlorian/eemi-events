<?php

namespace App\Repository;

use App\Entity\Event;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Event>
 */
class EventRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Event::class);
    }

    /**
     * @return Event[]
     */
    public function findUpcomingPublished(
        ?int $categoryId = null,
        ?string $city = null,
        ?\DateTimeImmutable $from = null,
        int $page = 1,
        int $perPage = 5,
    ): array {
        $page = max(1, $page);

        return $this
            ->createUpcomingPublishedQueryBuilder($categoryId, $city, $from, true)
            ->orderBy('e.startsAt', 'ASC')
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage)
            ->getQuery()
            ->getResult();
    }

    public function countUpcomingPublished(
        ?int $categoryId = null,
        ?string $city = null,
        ?\DateTimeImmutable $from = null,
    ): int {
        return (int) $this
            ->createUpcomingPublishedQueryBuilder($categoryId, $city, $from, false)
            ->select('COUNT(e.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    private function createUpcomingPublishedQueryBuilder(
        ?int $categoryId,
        ?string $city,
        ?\DateTimeImmutable $from,
        bool $fetchAssociations,
    ): QueryBuilder {
        $qb = $this->createQueryBuilder('e');

        if ($fetchAssociations) {
            $qb->innerJoin('e.venue', 'v')->addSelect('v')
                ->innerJoin('e.category', 'c')->addSelect('c');
        } else {
            $qb->innerJoin('e.venue', 'v')
                ->innerJoin('e.category', 'c');
        }

        $qb
            ->andWhere('e.status = :status')
            ->andWhere('e.startsAt >= :now')
            ->setParameter('status', 'published')
            ->setParameter('now', new \DateTimeImmutable());

        if ($categoryId !== null) {
            $qb->andWhere('c.id = :categoryId')
                ->setParameter('categoryId', $categoryId);
        }

        if ($city !== null && $city !== '') {
            $qb->andWhere('LOWER(v.city) = LOWER(:city)')
                ->setParameter('city', $city);
        }

        if ($from instanceof \DateTimeImmutable) {
            $qb->andWhere('e.startsAt >= :from')
                ->setParameter('from', $from);
        }

        return $qb;
    }
}