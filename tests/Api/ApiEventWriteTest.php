<?php

namespace App\Tests\Api;

use App\DataFixtures\AppFixtures;
use App\Entity\Category;
use App\Entity\Venue;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ApiEventWriteTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->loadFixtures();
    }

    public function testOrganizerCanCreateDraftEvent(): void
    {
        $token = $this->obtainToken('organizer@eemi-events.test');
        $startsAt = new \DateTimeImmutable('+30 days 18:00');

        $this->jsonRequest('POST', '/api/events', [
            'title' => 'API Night',
            'description' => 'Création via REST manuel pour valider le contrat.',
            'startsAt' => $startsAt->format(\DateTimeInterface::ATOM),
            'endsAt' => $startsAt->modify('+2 hours')->format(\DateTimeInterface::ATOM),
            'capacity' => 40,
            'registrationDeadline' => $startsAt->modify('-2 days')->format(\DateTimeInterface::ATOM),
            'category' => $this->categoryIri('Tech'),
            'venue' => $this->venueIri('EEMI Paris'),
        ], $token);

        self::assertResponseStatusCodeSame(201);
        $payload = $this->jsonPayload();
        self::assertSame('API Night', $payload['title']);
        self::assertSame('draft', $payload['status']);
        self::assertArrayHasKey('category', $payload);
    }

    public function testUserCannotCreateEvent(): void
    {
        $token = $this->obtainToken('user@eemi-events.test');
        $startsAt = new \DateTimeImmutable('+35 days 18:00');

        $this->jsonRequest('POST', '/api/events', [
            'title' => 'Forbidden',
            'description' => 'Tentative de création sans rôle organizer.',
            'startsAt' => $startsAt->format(\DateTimeInterface::ATOM),
            'endsAt' => $startsAt->modify('+2 hours')->format(\DateTimeInterface::ATOM),
            'capacity' => 10,
            'registrationDeadline' => $startsAt->modify('-1 day')->format(\DateTimeInterface::ATOM),
            'category' => $this->categoryIri('Tech'),
            'venue' => $this->venueIri('EEMI Paris'),
        ], $token);

        self::assertResponseStatusCodeSame(403);
    }

    public function testOrganizerCanPublishOwnDraft(): void
    {
        $token = $this->obtainToken('organizer@eemi-events.test');
        $eventId = $this->createDraftEventId($token);

        $this->jsonRequest('POST', '/api/events/'.$eventId.'/publish', [], $token);

        self::assertResponseIsSuccessful();
        self::assertSame('published', $this->jsonPayload()['status']);
    }

    public function testOrganizerCanPatchOwnDraft(): void
    {
        $token = $this->obtainToken('organizer@eemi-events.test');
        $eventId = $this->createDraftEventId($token);

        $this->jsonRequest('PATCH', '/api/events/'.$eventId, [
            'title' => 'API Night Renamed',
        ], $token);

        self::assertResponseIsSuccessful();
        self::assertSame('API Night Renamed', $this->jsonPayload()['title']);
    }

    private function createDraftEventId(string $token): int
    {
        $startsAt = new \DateTimeImmutable('+40 days 18:00');

        $this->jsonRequest('POST', '/api/events', [
            'title' => 'Draft To Publish',
            'description' => 'Événement brouillon pour tester publish et patch.',
            'startsAt' => $startsAt->format(\DateTimeInterface::ATOM),
            'endsAt' => $startsAt->modify('+2 hours')->format(\DateTimeInterface::ATOM),
            'capacity' => 25,
            'registrationDeadline' => $startsAt->modify('-2 days')->format(\DateTimeInterface::ATOM),
            'category' => $this->categoryIri('Tech'),
            'venue' => $this->venueIri('EEMI Paris'),
        ], $token);

        self::assertResponseStatusCodeSame(201);
        $id = $this->jsonPayload()['id'] ?? null;
        self::assertIsInt($id);

        return $id;
    }

    private function categoryIri(string $name): string
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $category = $entityManager->getRepository(Category::class)->findOneBy(['name' => $name]);
        self::assertInstanceOf(Category::class, $category);

        return '/api/categories/'.$category->getId();
    }

    private function venueIri(string $name): string
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $venue = $entityManager->getRepository(Venue::class)->findOneBy(['name' => $name]);
        self::assertInstanceOf(Venue::class, $venue);

        return '/api/venues/'.$venue->getId();
    }

    /**
     * @param array<string, mixed> $body
     */
    private function jsonRequest(string $method, string $uri, array $body, string $token): void
    {
        $this->client->request(
            $method,
            $uri,
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_AUTHORIZATION' => 'Bearer '.$token,
            ],
            json_encode($body, JSON_THROW_ON_ERROR),
        );
    }

    private function obtainToken(string $email, string $password = 'password'): string
    {
        $this->client->request(
            'POST',
            '/api/login_check',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'email' => $email,
                'password' => $password,
            ], JSON_THROW_ON_ERROR),
        );

        self::assertResponseIsSuccessful();

        /** @var array{token: string} $payload */
        $payload = json_decode(
            $this->client->getResponse()->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        return $payload['token'];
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