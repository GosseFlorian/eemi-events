<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\RegisterToEvent;
use App\Entity\Event;
use App\Entity\Registration;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * @implements ProcessorInterface<Event, Registration>
 */
final class RegisterToEventProcessor implements ProcessorInterface
{
    public function __construct(
        private Security $security,
        private RegisterToEvent $registerToEvent,
    ) {
    }

    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): Registration {
        if (!$data instanceof Event) {
            throw new \LogicException('Event expected.');
        }

        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('Authenticated user expected.');
        }

        return ($this->registerToEvent)($user, $data);
    }
}