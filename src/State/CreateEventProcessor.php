<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\CreateEvent;
use App\Entity\Event;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * @implements ProcessorInterface<Event, Event>
 */
final class CreateEventProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private ProcessorInterface $persistProcessor,
        private Security $security,
        private CreateEvent $createEvent,
    ) {
    }

    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): Event {
        if (!$data instanceof Event) {
            throw new \LogicException('Event expected.');
        }

        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('Organizer expected.');
        }

        ($this->createEvent)($data, $user);

        /** @var Event */
        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}