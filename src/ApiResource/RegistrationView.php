<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use App\Entity\Event;
use App\Entity\Registration;
use App\State\MyRegistrationsProvider;

#[ApiResource(
    operations: [
        new GetCollection(
            uriTemplate: '/me/registrations',
            provider: MyRegistrationsProvider::class,
            security: "is_granted('ROLE_USER')",
            description: 'Inscriptions de l\'utilisateur connecté.',
        ),
    ],
)]
final readonly class RegistrationView
{
    public function __construct(
        public int $id,
        public string $status,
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

        return new self(
            id: $id,
            status: $registration->getStatus(),
            eventTitle: $event->getTitle(),
            startsAt: $event->getStartsAt(),
        );
    }
}