<?php

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use App\Entity\Event;
use App\Entity\Registration;
use App\State\MyRegistrationsProvider;
use Symfony\Component\Serializer\Attribute\Groups;

/**
 * Read model inscription : liste /me/registrations et sortie register|cancel (§ 5.8–6.2).
 */
#[ApiResource(
    operations: [
        new GetCollection(
            uriTemplate: '/me/registrations',
            provider: MyRegistrationsProvider::class,
            security: "is_granted('ROLE_USER')",
            normalizationContext: ['groups' => ['registration:read']],
            description: 'Inscriptions de l\'utilisateur connecté.',
        ),
    ],
)]
final readonly class RegistrationView
{
    public function __construct(
        #[Groups(['registration:output', 'registration:read'])]
        public int $id,
        #[Groups(['registration:output', 'registration:read'])]
        public string $status,
        #[Groups(['registration:output'])]
        public int $eventId,
        #[Groups(['registration:output', 'registration:read'])]
        public string $eventTitle,
        #[Groups(['registration:read'])]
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
}