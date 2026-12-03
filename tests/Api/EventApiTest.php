<?php

namespace App\Tests\Api;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\DataFixtures\AppFixtures;
use App\Entity\Category;
use App\Entity\Event;
use App\Entity\Venue;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;

final class EventApiTest extends ApiTestCase
{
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

    public function testPublicCanListEvents(): void
    {
        $client = static::createClient();
        $response = $client->request('GET', '/api/events');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString(
            'application/ld+json',
            (string) $response->getHeaders()['content-type'][0],
        );
    }

    public function testEventsCanBeFilteredByStatus(): void
    {
        $response = static::createClient()->request(
            'GET',
            '/api/events?status=published&sortDate=asc',
        );

        self::assertResponseIsSuccessful();
        $data = $response->toArray();
        self::assertArrayHasKey('member', $data);
        self::assertNotEmpty($data['member']);

        $startsAt = array_map(
            static fn (array $item): string => $item['startsAt'],
            $data['member'],
        );
        $sorted = $startsAt;
        sort($sorted);
        self::assertSame($sorted, $startsAt);
    }

    public function testAnonymousCannotRegister(): void
    {
        static::createClient()->request('POST', $this->publishedEventIri().'/register');

        self::assertResponseStatusCodeSame(401);
    }

    public function testAuthenticatedUserCanRegister(): void
    {
        $client = static::createClient();
        $token = $this->obtainToken($client, 'user@eemi-events.test', 'password');

        $response = $client->request('POST', $this->publishedEventIri().'/register', [
            'headers' => ['Authorization' => 'Bearer '.$token],
        ]);

        self::assertResponseIsSuccessful();
        $body = $response->toArray();
        self::assertSame('confirmed', $body['status']);
        self::assertArrayHasKey('eventId', $body);
        self::assertArrayHasKey('eventTitle', $body);
    }

    public function testDoubleRegistrationIsRejectedWith409(): void
    {
        $client = static::createClient();
        $token = $this->obtainToken($client, 'user@eemi-events.test', 'password');

        $client->request('POST', $this->publishedEventIri().'/register', [
            'headers' => ['Authorization' => 'Bearer '.$token],
        ]);
        self::assertResponseIsSuccessful();

        $response = $client->request('POST', $this->publishedEventIri().'/register', [
            'headers' => ['Authorization' => 'Bearer '.$token],
        ]);

        self::assertSame(409, $response->getStatusCode());
    }

    public function testOrganizerCanCreateEvent(): void
    {
        $client = static::createClient();
        $token = $this->obtainToken($client, 'organizer@eemi-events.test', 'password');
        $startsAt = new \DateTimeImmutable('+30 days 18:00');

        $response = $client->request('POST', '/api/events', [
            'headers' => [
                'Authorization' => 'Bearer '.$token,
            ],
            'json' => [
                'title' => 'API Night',
                'description' => 'Création via API Platform pour valider le contrat.',
                'startsAt' => $startsAt->format(\DateTimeInterface::ATOM),
                'endsAt' => $startsAt->modify('+2 hours')->format(\DateTimeInterface::ATOM),
                'capacity' => 40,
                'registrationDeadline' => $startsAt->modify('-2 days')->format(\DateTimeInterface::ATOM),
                'category' => $this->findIriBy(Category::class, ['name' => 'Tech']),
                'venue' => $this->findIriBy(Venue::class, ['name' => 'EEMI Paris']),
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('API Night', $response->toArray()['title']);
    }

    public function testUserCannotCreateEvent(): void
    {
        $client = static::createClient();
        $token = $this->obtainToken($client, 'user@eemi-events.test', 'password');
        $startsAt = new \DateTimeImmutable('+35 days 18:00');

        $client->request('POST', '/api/events', [
            'headers' => [
                'Authorization' => 'Bearer '.$token,
            ],
            'json' => [
                'title' => 'Forbidden',
                'description' => 'Tentative de création sans rôle organizer.',
                'startsAt' => $startsAt->format(\DateTimeInterface::ATOM),
                'endsAt' => $startsAt->modify('+2 hours')->format(\DateTimeInterface::ATOM),
                'capacity' => 10,
                'registrationDeadline' => $startsAt->modify('-1 day')->format(\DateTimeInterface::ATOM),
                'category' => $this->findIriBy(Category::class, ['name' => 'Tech']),
                'venue' => $this->findIriBy(Venue::class, ['name' => 'EEMI Paris']),
            ],
        ]);

        self::assertResponseStatusCodeSame(403);
    }

    private function publishedEventIri(): string
    {
        $iri = $this->findIriBy(Event::class, ['slug' => 'symfony-live']);
        self::assertNotNull($iri);

        return $iri;
    }

    private function obtainToken(Client $client, string $email, string $password): string
    {
        $response = $client->request('POST', '/api/login_check', [
            'json' => [
                'email' => $email,
                'password' => $password,
            ],
        ]);

        self::assertResponseIsSuccessful();

        return $response->toArray()['token'];
    }
}