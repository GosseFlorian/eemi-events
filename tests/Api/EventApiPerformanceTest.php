<?php

namespace App\Tests\Api;

use ApiPlatform\Test\ApiTestCase;
use App\DataFixtures\AppFixtures;
use App\Entity\Event;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Partie 9 — garde-fous sur le volume de requêtes SQL (N+1).
 */
final class EventApiPerformanceTest extends ApiTestCase
{
    /**
     * @param array<string, list<array{sql?: string}>> $queriesByConnection
     *
     * @return list<array{sql?: string}>
     */
    private static function flattenQueries(array $queriesByConnection): array
    {
        $flattened = [];
        foreach ($queriesByConnection as $queries) {
            foreach ($queries as $query) {
                $flattened[] = $query;
            }
        }

        return $flattened;
    }

    /**
     * @param list<array{sql?: string}> $queries
     *
     * @return list<array{sql?: string}>
     */
    private static function eventSelectQueries(array $queries): array
    {
        return array_values(array_filter($queries, static function (array $query): bool {
            $sql = trim($query['sql'] ?? '', " \t\n\r\0\x0B\"");
            if (!str_starts_with(strtoupper($sql), 'SELECT')) {
                return false;
            }

            return str_contains(strtolower($sql), 'event');
        }));
    }

    protected function setUp(): void
    {
        parent::setUp();

        self::bootKernel();
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $purger = new ORMPurger($entityManager);

        $executor = new ORMExecutor($entityManager, $purger);
        $executor->execute([
            static::getContainer()->get(AppFixtures::class),
        ]);
    }

    public function testEventCollectionDoesNotTriggerPerRowRelationQueries(): void
    {
        $client = static::createClient();
        $client->enableProfiler();
        $client->request('GET', '/api/events?status=published');

        self::assertResponseIsSuccessful();
        $profile = $client->getProfile();
        self::assertNotNull($profile);

        $eventQueries = self::eventSelectQueries(self::flattenQueries($profile->getCollector('db')->getQueries()));
        // Liste : COUNT + SELECT paginée (pas une requête par ligne).
        self::assertLessThanOrEqual(
            3,
            \count($eventQueries),
            'Requêtes event: '.\PHP_EOL.implode(\PHP_EOL, array_map(static fn (array $q): string => $q['sql'] ?? '', $eventQueries)),
        );
    }

    public function testEventDetailEagerLoadsCategoryAndVenue(): void
    {
        $client = static::createClient();
        $iri = $this->findIriBy(Event::class, ['slug' => 'symfony-live']);
        self::assertNotNull($iri);

        $client->enableProfiler();
        $client->request('GET', $iri);

        self::assertResponseIsSuccessful();
        $profile = $client->getProfile();
        self::assertNotNull($profile);

        $eventQueries = self::eventSelectQueries(self::flattenQueries($profile->getCollector('db')->getQueries()));
        $sqls = array_map(static fn (array $q): string => $q['sql'] ?? '', $eventQueries);
        $allSql = strtolower(implode("\n", $sqls));

        self::assertLessThanOrEqual(3, \count($eventQueries));
        self::assertStringContainsString('category', $allSql);
        self::assertStringContainsString('venue', $allSql);
    }
}