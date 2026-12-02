<?php

namespace App\Application;

use App\Entity\Event;
use App\Entity\Registration;
use App\Entity\User;
use App\Exception\AlreadyRegistered;
use App\Exception\EventRegistrationClosed;
use App\Repository\RegistrationRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final class RegisterToEvent
{
    public function __construct(
        private RegistrationRepository $registrations,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(User $user, Event $event): Registration
    {
        try {
            return $this->entityManager->wrapInTransaction(
                function () use ($user, $event): Registration {
                    $lockedEvent = $this->entityManager->find(
                        Event::class,
                        $event->getId(),
                        LockMode::PESSIMISTIC_WRITE,
                    );

                    if (!$lockedEvent instanceof Event
                        || $lockedEvent->getStatus() !== 'published'
                        || $lockedEvent->isPast()
                        || $this->registrations->countConfirmedFor($lockedEvent) >= $lockedEvent->getCapacity()
                    ) {
                        throw new EventRegistrationClosed(
                            'Les inscriptions sont fermées.'
                        );
                    }

                    $existing = $this->registrations->findFor($user, $lockedEvent);
                    if ($existing instanceof Registration) {
                        if ($existing->getStatus() !== 'cancelled') {
                            throw new AlreadyRegistered(
                                'Vous êtes déjà inscrit.'
                            );
                        }

                        return $existing->confirm();
                    }

                    $registration = new Registration(
                        user: $user,
                        event: $lockedEvent,
                    );
                    $this->entityManager->persist($registration);

                    return $registration;
                }
            );
        } catch (UniqueConstraintViolationException $exception) {
            throw new AlreadyRegistered(
                'Vous êtes déjà inscrit.',
                previous: $exception,
            );
        }
    }
}
