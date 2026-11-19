<?php

namespace App\Application;

use App\Entity\Event;
use App\Entity\Registration;
use App\Entity\User;
use App\Exception\CancellationClosed;
use App\Exception\NotYourRegistration;
use App\Repository\RegistrationRepository;
use Doctrine\ORM\EntityManagerInterface;

final class CancelRegistration
{
    public function __construct(
        private RegistrationRepository $registrations,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(User $user, Event $event): void
    {
        $registration = $this->registrations->findFor($user, $event);

        if (!$registration instanceof Registration
            || $registration->getUser()?->getId() !== $user->getId()
        ) {
            throw new NotYourRegistration(
                'Vous ne pouvez annuler que votre inscription.'
            );
        }

        if ($registration->getStatus() === 'cancelled') {
            throw new CancellationClosed(
                'Cette inscription est déjà annulée.'
            );
        }

        if ($event->getRegistrationDeadline() <= new \DateTimeImmutable()) {
            throw new CancellationClosed(
                'La date limite d\'annulation est dépassée.'
            );
        }

        $registration->cancel();
        $this->entityManager->flush();
    }
}
