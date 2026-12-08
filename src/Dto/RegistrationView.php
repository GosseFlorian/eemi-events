<?php

namespace App\Dto;

use App\Entity\Event;
use App\Entity\Registration;

/**
 * Read model inscription (REST manuel, sans API Platform).
 */
final readonly class RegistrationView
{
    public function __construct(
        public int $id,
        public string $status,
        public int $eventId,
        public string $eventTitle,
        public \DateTimeImmutable $startsAt,
    ) {
    }

    public static function fromEntity(Registration $registration): self
    {
        $event = $registration->getEvent();
        if (!$event instanceof Event) {
            throw new \LogicException('Registration without event.');
        }

        $id = $registration->getId();
        if ($id === null) {
            throw new \LogicException('Registration without id.');
        }

        $eventId = $event->getId();
        if ($eventId === null) {
            throw new \LogicException('Event without id.');
        }

        return new self(
            id: $id,
            status: $registration->getStatus(),
            eventId: $eventId,
            eventTitle: $event->getTitle(),
            startsAt: $event->getStartsAt(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'eventId' => $this->eventId,
            'eventTitle' => $this->eventTitle,
            'startsAt' => $this->startsAt->format(\DateTimeInterface::ATOM),
        ];
    }
}