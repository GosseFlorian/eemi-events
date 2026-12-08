<?php

namespace App\Application;

use App\Dto\CreateEventInput;
use App\Entity\Event;
use App\Entity\User;

final class CreateEventFromInput
{
    public function __construct(
        private ApiResourceReferenceResolver $references,
        private CreateEvent $createEvent,
    ) {
    }

    public function __invoke(CreateEventInput $input, User $organizer): Event
    {
        $event = (new Event())
            ->setTitle($input->title)
            ->setDescription($input->description)
            ->setStartsAt(new \DateTimeImmutable($input->startsAt))
            ->setEndsAt(new \DateTimeImmutable($input->endsAt))
            ->setCapacity($input->capacity)
            ->setRegistrationDeadline(new \DateTimeImmutable($input->registrationDeadline))
            ->setCategory($this->references->resolveCategory($input->category))
            ->setVenue($this->references->resolveVenue($input->venue));

        return ($this->createEvent)($event, $organizer);
    }
}