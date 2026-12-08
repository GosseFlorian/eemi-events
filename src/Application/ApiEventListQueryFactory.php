<?php

namespace App\Application;

use App\Repository\EventListFilters;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;

final class ApiEventListQueryFactory
{
    public function __construct(
        private readonly Security $security,
    ) {
    }

    public function fromRequest(Request $request): EventListFilters
    {
        $categoryId = $this->parseCategoryReference($request->query->getString('category'));
        $city = trim($request->query->getString('city'));
        $from = $this->parseDate($request->query->getString('from'));
        $startsOn = $this->parseDate($request->query->getString('startsAt'));

        $page = max(1, $request->query->getInt('page', 1));
        $perPage = $request->query->has('limit')
            ? max(1, min($request->query->getInt('limit'), 100))
            : max(1, min($request->query->getInt('itemsPerPage', 12), 100));

        $sortDate = $request->query->getString('sortDate', 'asc');
        if (!in_array(strtolower($sortDate), ['asc', 'desc'], true)) {
            $sortDate = 'asc';
        }

        $status = trim($request->query->getString('status'));
        $isAdmin = $this->security->isGranted('ROLE_ADMIN');

        return new EventListFilters(
            page: $page,
            perPage: $perPage,
            categoryId: $categoryId,
            city: $city !== '' ? $city : null,
            from: $from,
            title: $this->nullableTrim($request->query->getString('title')),
            search: $this->nullableTrim($request->query->getString('search')),
            status: $status !== '' ? $status : null,
            startsOn: $startsOn,
            sortDate: $sortDate,
            restrictToPublished: !$isAdmin,
            onlyUpcoming: false,
        );
    }

    public function legacyLimitFilters(Request $request): EventListFilters
    {
        $limit = max(1, min($request->query->getInt('limit', 20), 100));

        return new EventListFilters(
            page: 1,
            perPage: $limit,
            categoryId: $this->parseCategoryReference($request->query->getString('category')),
            city: $this->nullableTrim($request->query->getString('city')),
            from: $this->parseDate($request->query->getString('from')),
            restrictToPublished: true,
            onlyUpcoming: true,
        );
    }

    public function isLegacyLimitOnlyRequest(Request $request): bool
    {
        return $request->query->has('limit') && !$request->query->has('page');
    }

    private function parseCategoryReference(string $raw): ?int
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        if (ctype_digit($raw)) {
            return (int) $raw;
        }

        if (preg_match('#/api/categories/(\d+)$#', $raw, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    private function parseDate(string $raw): ?\DateTimeImmutable
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) !== 1) {
            return null;
        }

        return new \DateTimeImmutable($raw);
    }

    private function nullableTrim(string $value): ?string
    {
        $value = trim($value);

        return $value === '' ? null : $value;
    }
}