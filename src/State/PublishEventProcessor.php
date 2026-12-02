<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\PublishEvent;
use App\Entity\Event;
use App\Repository\EventRepository;

/**
 * @implements ProcessorInterface<Event, Event>
 */
final class PublishEventProcessor implements ProcessorInterface
{
    public function __construct(
        private PublishEvent $publishEvent,
        private EventRepository $events,
    ) {
    }

    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): Event {
        $event = $data instanceof Event
            ? $data
            : $this->events->find($uriVariables['id'] ?? 0);

        if (!$event instanceof Event) {
            throw new \LogicException('Event expected.');
        }

        return ($this->publishEvent)($event);
    }
}