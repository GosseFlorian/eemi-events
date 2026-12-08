<?php

namespace App\Repository;

final readonly class EventListFilters
{
    public function __construct(
        public int $page = 1,
        public int $perPage = 12,
        public ?int $categoryId = null,
        public ?string $city = null,
        public ?\DateTimeImmutable $from = null,
        public ?string $title = null,
        public ?string $search = null,
        public ?string $status = null,
        public ?\DateTimeImmutable $startsOn = null,
        public string $sortDate = 'asc',
        public bool $restrictToPublished = true,
        public bool $onlyUpcoming = false,
    ) {
    }
}