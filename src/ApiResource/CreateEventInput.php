<?php

namespace App\ApiResource;

use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Contrat d'entrée POST /api/events (§ 5.5 — pas d'organizer ni status côté client).
 */
final class CreateEventInput
{
    #[Groups(['event:create'])]
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 150)]
    public string $title = '';

    #[Groups(['event:create'])]
    #[Assert\NotBlank]
    #[Assert\Length(min: 20)]
    public string $description = '';

    #[Groups(['event:create'])]
    #[Assert\NotBlank]
    public string $startsAt = '';

    #[Groups(['event:create'])]
    #[Assert\NotBlank]
    public string $endsAt = '';

    #[Groups(['event:create'])]
    #[Assert\Positive]
    public int $capacity = 1;

    #[Groups(['event:create'])]
    #[Assert\NotBlank]
    public string $registrationDeadline = '';

    /**
     * IRI (/api/categories/{id}).
     */
    #[Groups(['event:create'])]
    #[Assert\NotBlank]
    public string $category = '';

    /**
     * IRI (/api/venues/{id}).
     */
    #[Groups(['event:create'])]
    #[Assert\NotBlank]
    public string $venue = '';
}