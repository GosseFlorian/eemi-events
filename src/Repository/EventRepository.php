<?php

namespace App\Repository;

use App\Entity\Event;
use App\Entity\User;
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
     * @return list<Event>
     */
    public function findByFilters(EventListFilters $filters): array
    {
        $page = max(1, $filters->page);

        return $this
            ->createListQueryBuilder($filters, true)
            ->orderBy('e.startsAt', $this->sortDirection($filters->sortDate))
            ->setFirstResult(($page - 1) * $filters->perPage)
            ->setMaxResults($filters->perPage)
            ->getQuery()
            ->getResult();
    }

    public function countByFilters(EventListFilters $filters): int
    {
        return (int) $this
            ->createListQueryBuilder($filters, false)
            ->select('COUNT(e.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return list<Event>
     */
    public function findUpcomingPublished(
        ?int $categoryId = null,
        ?string $city = null,
        ?\DateTimeImmutable $from = null,
        int $page = 1,
        int $perPage = 5,
    ): array {
        return $this->findByFilters(new EventListFilters(
            page: $page,
            perPage: $perPage,
            categoryId: $categoryId,
            city: $city,
            from: $from,
            restrictToPublished: true,
            onlyUpcoming: true,
        ));
    }

    public function countUpcomingPublished(
        ?int $categoryId = null,
        ?string $city = null,
        ?\DateTimeImmutable $from = null,
    ): int {
        return $this->countByFilters(new EventListFilters(
            categoryId: $categoryId,
            city: $city,
            from: $from,
            restrictToPublished: true,
            onlyUpcoming: true,
        ));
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

    private function createListQueryBuilder(EventListFilters $filters, bool $fetchAssociations): QueryBuilder
    {
        $qb = $this->createQueryBuilder('e');

        if ($fetchAssociations) {
            $qb->innerJoin('e.venue', 'v')->addSelect('v')
                ->innerJoin('e.category', 'c')->addSelect('c');
        } else {
            $qb->innerJoin('e.venue', 'v')
                ->innerJoin('e.category', 'c');
        }

        if ($filters->restrictToPublished) {
            $qb->andWhere('e.status = :publishedStatus')
                ->setParameter('publishedStatus', 'published');
        } elseif ($filters->status !== null && $filters->status !== '') {
            $qb->andWhere('e.status = :statusFilter')
                ->setParameter('statusFilter', $filters->status);
        }

        if ($filters->onlyUpcoming) {
            $qb->andWhere('e.startsAt >= :now')
                ->setParameter('now', new \DateTimeImmutable());
        }

        if ($filters->categoryId !== null) {
            $qb->andWhere('c.id = :categoryId')
                ->setParameter('categoryId', $filters->categoryId);
        }

        if ($filters->city !== null && $filters->city !== '') {
            $qb->andWhere('LOWER(v.city) = LOWER(:city)')
                ->setParameter('city', $filters->city);
        }

        if ($filters->from instanceof \DateTimeImmutable) {
            $qb->andWhere('e.startsAt >= :fromDate')
                ->setParameter('fromDate', $filters->from);
        }

        if ($filters->startsOn instanceof \DateTimeImmutable) {
            $startsOnEnd = $filters->startsOn->modify('+1 day');
            $qb->andWhere('e.startsAt >= :startsOn')
                ->andWhere('e.startsAt < :startsOnEnd')
                ->setParameter('startsOn', $filters->startsOn)
                ->setParameter('startsOnEnd', $startsOnEnd);
        }

        if ($filters->title !== null && $filters->title !== '') {
            $qb->andWhere('LOWER(e.title) LIKE :title')
                ->setParameter('title', '%'.mb_strtolower($filters->title).'%');
        }

        if ($filters->search !== null && $filters->search !== '') {
            $qb->andWhere('LOWER(e.title) LIKE :search OR LOWER(e.description) LIKE :search')
                ->setParameter('search', '%'.mb_strtolower($filters->search).'%');
        }

        return $qb;
    }

    private function sortDirection(string $sortDate): string
    {
        return strtolower($sortDate) === 'desc' ? 'DESC' : 'ASC';
    }
}