<?php

namespace App\Application;

use App\Entity\Category;
use App\Entity\Venue;
use App\Exception\ApiResourceNotFound;
use App\Repository\CategoryRepository;
use App\Repository\VenueRepository;

final class ApiResourceReferenceResolver
{
    public function __construct(
        private CategoryRepository $categories,
        private VenueRepository $venues,
    ) {
    }

    public function resolveCategory(string $reference): Category
    {
        $id = $this->extractId($reference, 'categories');
        $category = $this->categories->find($id);
        if (!$category instanceof Category) {
            throw new ApiResourceNotFound(sprintf('Category "%s" not found.', $reference));
        }

        return $category;
    }

    public function resolveVenue(string $reference): Venue
    {
        $id = $this->extractId($reference, 'venues');
        $venue = $this->venues->find($id);
        if (!$venue instanceof Venue) {
            throw new ApiResourceNotFound(sprintf('Venue "%s" not found.', $reference));
        }

        return $venue;
    }

    private function extractId(string $reference, string $resourceSegment): int
    {
        $reference = trim($reference);
        if ($reference === '') {
            throw new ApiResourceNotFound('Empty resource reference.');
        }

        if (ctype_digit($reference)) {
            return (int) $reference;
        }

        if (preg_match('#/api/'.$resourceSegment.'/(\d+)$#', $reference, $matches) === 1) {
            return (int) $matches[1];
        }

        throw new ApiResourceNotFound(sprintf('Invalid reference "%s".', $reference));
    }
}