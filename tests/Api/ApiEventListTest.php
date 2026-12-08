<?php

namespace App\Tests\Api;

use App\DataFixtures\AppFixtures;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ApiEventListTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->loadFixtures();
    }

    public function testPaginatedListReturnsMetadata(): void
    {
        $this->client->request('GET', '/api/events?page=1');

        self::assertResponseIsSuccessful();
        $payload = $this->jsonPayload();
        self::assertArrayHasKey('items', $payload);
        self::assertArrayHasKey('total', $payload);
        self::assertArrayHasKey('page', $payload);
        self::assertArrayHasKey('perPage', $payload);
        self::assertGreaterThanOrEqual(2, $payload['total']);
    }

    public function testSearchMatchesTitle(): void
    {
        $this->client->request('GET', '/api/events?search=symfony');

        self::assertResponseIsSuccessful();
        $titles = array_column($this->jsonPayload()['items'], 'title');
        self::assertContains('Symfony Live', $titles);
    }

    public function testStatusFilterPublishedAndSortDateAsc(): void
    {
        $this->client->request('GET', '/api/events?status=published&sortDate=asc');

        self::assertResponseIsSuccessful();
        $startsAt = array_column($this->jsonPayload()['items'], 'startsAt');
        $sorted = $startsAt;
        sort($sorted);
        self::assertSame($sorted, $startsAt);
    }

    private function loadFixtures(): void
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $executor = new ORMExecutor($entityManager, new ORMPurger($entityManager));
        $executor->execute([
            static::getContainer()->get(AppFixtures::class),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function jsonPayload(): array
    {
        $content = $this->client->getResponse()->getContent();
        self::assertNotFalse($content);
        self::assertJson($content);

        return json_decode($content, true, 512, JSON_THROW_ON_ERROR);
    }
}