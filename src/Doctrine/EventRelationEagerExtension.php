<?php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryItemExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\Event;
use Doctrine\ORM\QueryBuilder;

/**
 * Partie 9 — charge category + venue en une requête sur le détail API (évite N+1).
 */
final class EventRelationEagerExtension implements QueryItemExtensionInterface
{
    public function applyToItem(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        array $identifiers,
        ?Operation $operation = null,
        array $context = [],
    ): void {
        if (Event::class !== $resourceClass) {
            return;
        }

        $groups = $context['normalization_context']['groups']
            ?? $operation?->getNormalizationContext()['groups']
            ?? [];
        if (!\in_array('event:detail', $groups, true)) {
            return;
        }

        $alias = $queryBuilder->getRootAliases()[0] ?? 'e';

        if (!$this->hasJoin($queryBuilder, $alias, 'category')) {
            $categoryAlias = $queryNameGenerator->generateJoinAlias('category');
            $queryBuilder
                ->leftJoin(\sprintf('%s.category', $alias), $categoryAlias)
                ->addSelect($categoryAlias);
        }

        if (!$this->hasJoin($queryBuilder, $alias, 'venue')) {
            $venueAlias = $queryNameGenerator->generateJoinAlias('venue');
            $queryBuilder
                ->leftJoin(\sprintf('%s.venue', $alias), $venueAlias)
                ->addSelect($venueAlias);
        }
    }

    private function hasJoin(QueryBuilder $queryBuilder, string $alias, string $association): bool
    {
        $joins = $queryBuilder->getDQLPart('join');

        foreach ($joins[$alias] ?? [] as $join) {
            if ($join->getJoin() === \sprintf('%s.%s', $alias, $association)) {
                return true;
            }
        }

        return false;
    }
}