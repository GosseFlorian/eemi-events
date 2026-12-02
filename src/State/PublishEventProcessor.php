<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\PublishEvent;
use App\Entity\Event;

/**
 * @implements ProcessorInterface<Event, Event>
 */
final class PublishEventProcessor implements ProcessorInterface
{
    public function __construct(
        private PublishEvent $publishEvent,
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

        return ($this->publishEvent)($data);
    }
}