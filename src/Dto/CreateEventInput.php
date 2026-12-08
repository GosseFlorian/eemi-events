<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Contrat d'entrée POST /api/events (pas d'organizer ni status côté client).
 */
final class CreateEventInput
{
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 150)]
    public string $title = '';

    #[Assert\NotBlank]
    #[Assert\Length(min: 20)]
    public string $description = '';

    #[Assert\NotBlank]
    public string $startsAt = '';

    #[Assert\NotBlank]
    public string $endsAt = '';

    #[Assert\Positive]
    public int $capacity = 1;

    #[Assert\NotBlank]
    public string $registrationDeadline = '';

    /**
     * IRI (/api/categories/{id}) ou identifiant numérique.
     */
    #[Assert\NotBlank]
    public string $category = '';

    /**
     * IRI (/api/venues/{id}) ou identifiant numérique.
     */
    #[Assert\NotBlank]
    public string $venue = '';
}