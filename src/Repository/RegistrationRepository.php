<?php

namespace App\Repository;

use App\Entity\Event;
use App\Entity\Registration;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Registration>
 */
class RegistrationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Registration::class);
    }

    public function findFor(User $user, Event $event): ?Registration
    {
        return $this->findOneBy([
            'user' => $user,
            'event' => $event,
        ]);
    }

    /**
     * @return list<Registration>
     */
    public function findForUser(User $user): array
    {
        return $this->createQueryBuilder('r')
            ->addSelect('e')
            ->innerJoin('r.event', 'e')
            ->andWhere('r.user = :user')
            ->setParameter('user', $user)
            ->orderBy('e.startsAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function existsFor(User $user, Event $event): bool
    {
        $count = $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.user = :user')
            ->andWhere('r.event = :event')
            ->setParameter('user', $user)
            ->setParameter('event', $event)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $count > 0;
    }

    public function countConfirmedFor(Event $event): int
    {
        $count = $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.event = :event')
            ->andWhere('r.status = :status')
            ->setParameter('event', $event)
            ->setParameter('status', 'confirmed')
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $count;
    }
}
