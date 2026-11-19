<?php

namespace App\Application;

use App\Entity\Event;
use App\Entity\Registration;
use App\Entity\User;
use App\Exception\AlreadyRegistered;
use App\Exception\EventRegistrationClosed;
use App\Repository\RegistrationRepository;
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
        if (!$event->isRegistrationOpen()) {
            throw new EventRegistrationClosed(
                'Les inscriptions sont fermées.'
            );
        }

        if ($this->registrations->existsFor($user, $event)) {
            throw new AlreadyRegistered(
                'Vous êtes déjà inscrit.'
            );
        }

        $registration = new Registration(
            user: $user,
            event: $event,
        );
        $this->entityManager->persist($registration);
        $this->entityManager->flush();

        return $registration;
    }
}
