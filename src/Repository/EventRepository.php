<?php

namespace App\Repository;

use App\Entity\Event;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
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
        int $limit = 20,
        ?int $categoryId = null,
        ?string $city = null,
        ?\DateTimeImmutable $from = null,
    ): array {
        $qb = $this->createQueryBuilder('e')
            ->innerJoin('e.venue', 'v')->addSelect('v')
            ->innerJoin('e.category', 'c')->addSelect('c')
            ->andWhere('e.status = :status')
            ->andWhere('e.startsAt >= :now')
            ->setParameter('status', 'published')
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('e.startsAt', 'ASC')
            ->setMaxResults($limit);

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

        return $qb->getQuery()->getResult();
    }

    /**
     * @return list<Event>
     */
    public function findByOrganizer(User $organizer): array
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.organizer = :organizer')
            ->setParameter('organizer', $organizer)
            ->orderBy('e.startsAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
