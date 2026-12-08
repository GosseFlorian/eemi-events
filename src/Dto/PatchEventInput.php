<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class PatchEventInput
{
    #[Assert\Length(min: 3, max: 150)]
    public ?string $title = null;

    #[Assert\Length(min: 20)]
    public ?string $description = null;

    public ?string $startsAt = null;

    public ?string $endsAt = null;

    #[Assert\Positive]
    public ?int $capacity = null;

    public ?string $registrationDeadline = null;

    public ?string $category = null;

    public ?string $venue = null;
}