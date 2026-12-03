<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\RegistrationView;
use App\Application\CancelRegistration;
use App\Entity\Event;
use App\Entity\Registration;
use App\Entity\User;
use App\Repository\EventRepository;
use App\Repository\RegistrationRepository;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * @implements ProcessorInterface<Event, RegistrationView>
 */
final class CancelRegistrationProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private CancelRegistration $cancelRegistration,
        private EventRepository $events,
        private RegistrationRepository $registrations,
    ) {
    }

    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): RegistrationView {
        $event = $data instanceof Event
            ? $data
            : $this->events->find($uriVariables['id'] ?? 0);

        if (!$event instanceof Event) {
            throw new \LogicException('Event expected.');
        }

        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('Authenticated user expected.');
        }

        ($this->cancelRegistration)($user, $event);

        $registration = $this->registrations->findFor($user, $event);
        if (!$registration instanceof Registration) {
            throw new \LogicException('Registration expected after cancel.');
        }

        return RegistrationView::fromEntity($registration);
    }
}