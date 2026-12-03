<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\RegisterToEvent;
use App\ApiResource\RegistrationView;
use App\Entity\Event;
use App\Entity\User;
use App\Repository\EventRepository;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * @implements ProcessorInterface<Event, RegistrationView>
 */
final class RegisterToEventProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private RegisterToEvent $registerToEvent,
        private EventRepository $events,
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

        $registration = ($this->registerToEvent)($user, $event);

        return RegistrationView::fromEntity($registration);
    }
}