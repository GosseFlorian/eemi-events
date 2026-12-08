<?php

namespace App\Application;

use App\Dto\PatchEventInput;
use App\Entity\Event;

final class PatchEventFromInput
{
    public function __construct(
        private ApiResourceReferenceResolver $references,
    ) {
    }

    public function __invoke(Event $event, PatchEventInput $input): Event
    {
        if ($input->title !== null) {
            $event->setTitle($input->title);
        }

        if ($input->description !== null) {
            $event->setDescription($input->description);
        }

        if ($input->startsAt !== null) {
            $event->setStartsAt(new \DateTimeImmutable($input->startsAt));
        }

        if ($input->endsAt !== null) {
            $event->setEndsAt(new \DateTimeImmutable($input->endsAt));
        }

        if ($input->capacity !== null) {
            $event->setCapacity($input->capacity);
        }

        if ($input->registrationDeadline !== null) {
            $event->setRegistrationDeadline(new \DateTimeImmutable($input->registrationDeadline));
        }

        if ($input->category !== null) {
            $event->setCategory($this->references->resolveCategory($input->category));
        }

        if ($input->venue !== null) {
            $event->setVenue($this->references->resolveVenue($input->venue));
        }

        return $event;
    }
}