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

final class EventApiContractTest extends ApiTestCase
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

    public function testSearchMatchesTitleOrDescription(): void
    {
        $response = static::createClient()->request('GET', '/api/events?search=symfony');

        self::assertResponseIsSuccessful();
        $titles = array_column($response->toArray()['member'], 'title');
        self::assertContains('Symfony Live', $titles);
    }

    public function testMeRegistrationsRequiresAuthentication(): void
    {
        static::createClient()->request('GET', '/api/me/registrations');

        self::assertResponseStatusCodeSame(401);
    }

    public function testMeRegistrationsReturnsUserRegistrationsWithJwt(): void
    {
        $client = static::createClient();
        $token = $this->obtainToken($client, 'user@eemi-events.test', 'password');

        $client->request('POST', $this->publishedEventIri().'/register', [
            'headers' => ['Authorization' => 'Bearer '.$token],
        ]);
        self::assertResponseIsSuccessful();

        $response = $client->request('GET', '/api/me/registrations', [
            'headers' => ['Authorization' => 'Bearer '.$token],
        ]);

        self::assertResponseIsSuccessful();
        $data = $response->toArray();
        self::assertNotEmpty($data['member']);
        self::assertSame('confirmed', $data['member'][0]['status']);
    }

    public function testAnonymousCannotReadDraftEvent(): void
    {
        $client = static::createClient();
        $organizerToken = $this->obtainToken($client, 'organizer@eemi-events.test', 'password');
        $draftIri = $this->createDraftEvent($client, $organizerToken, 'Secret Draft');

        $response = static::createClient()->request('GET', $draftIri);

        self::assertGreaterThanOrEqual(400, $response->getStatusCode());
        self::assertLessThan(500, $response->getStatusCode());
    }

    public function testOtherOrganizerCannotPatchDraftEvent(): void
    {
        $client = static::createClient();
        $organizerToken = $this->obtainToken($client, 'organizer@eemi-events.test', 'password');
        $otherToken = $this->obtainToken($client, 'organizer-b@eemi-events.test', 'password');
        $draftIri = $this->createDraftEvent($client, $organizerToken, 'Patch Target');

        $response = $client->request('PATCH', $draftIri, [
            'headers' => [
                'Authorization' => 'Bearer '.$otherToken,
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => ['title' => 'Stolen title'],
        ]);

        self::assertSame(403, $response->getStatusCode());
    }

    public function testPatchCannotForcePublishedStatus(): void
    {
        $client = static::createClient();
        $token = $this->obtainToken($client, 'organizer@eemi-events.test', 'password');
        $draftIri = $this->createDraftEvent($client, $token, 'No publish via patch');

        $client->request('PATCH', $draftIri, [
            'headers' => [
                'Authorization' => 'Bearer '.$token,
                'Content-Type' => 'application/merge-patch+json',
            ],
            'json' => ['status' => 'published'],
        ]);
        self::assertResponseIsSuccessful();

        $detail = $client->request('GET', $draftIri, [
            'headers' => ['Authorization' => 'Bearer '.$token],
        ])->toArray();

        self::assertSame('draft', $detail['status']);
    }

    public function testOrganizerCanPublishOwnDraft(): void
    {
        $client = static::createClient();
        $token = $this->obtainToken($client, 'organizer@eemi-events.test', 'password');
        $draftIri = $this->createDraftEvent($client, $token, 'Publish Me');

        $response = $client->request('POST', $draftIri.'/publish', [
            'headers' => ['Authorization' => 'Bearer '.$token],
        ]);

        self::assertResponseIsSuccessful();
        self::assertSame('published', $response->toArray()['status']);
    }

    public function testOtherOrganizerCannotPublish(): void
    {
        $client = static::createClient();
        $ownerToken = $this->obtainToken($client, 'organizer@eemi-events.test', 'password');
        $otherToken = $this->obtainToken($client, 'organizer-b@eemi-events.test', 'password');
        $draftIri = $this->createDraftEvent($client, $ownerToken, 'Owner only publish');

        $response = $client->request('POST', $draftIri.'/publish', [
            'headers' => ['Authorization' => 'Bearer '.$otherToken],
        ]);

        self::assertSame(403, $response->getStatusCode());
    }

    public function testUserCanCancelRegistration(): void
    {
        $client = static::createClient();
        $token = $this->obtainToken($client, 'user@eemi-events.test', 'password');

        $client->request('POST', $this->publishedEventIri().'/register', [
            'headers' => ['Authorization' => 'Bearer '.$token],
        ]);
        self::assertResponseIsSuccessful();

        $response = $client->request('POST', $this->publishedEventIri().'/cancel', [
            'headers' => ['Authorization' => 'Bearer '.$token],
        ]);

        self::assertResponseIsSuccessful();
        self::assertSame('cancelled', $response->toArray()['status']);
    }

    public function testCategoryIsReadOnlyViaApi(): void
    {
        $client = static::createClient();
        $token = $this->obtainToken($client, 'organizer@eemi-events.test', 'password');

        $client->request('POST', '/api/categories', [
            'headers' => ['Authorization' => 'Bearer '.$token],
            'json' => ['name' => 'Hack category'],
        ]);

        self::assertResponseStatusCodeSame(405);
    }

    private function publishedEventIri(): string
    {
        $iri = $this->findIriBy(Event::class, ['slug' => 'symfony-live']);
        self::assertNotNull($iri);

        return $iri;
    }

    private function createDraftEvent(Client $client, string $token, string $title): string
    {
        $startsAt = new \DateTimeImmutable('+40 days 18:00');

        $response = $client->request('POST', '/api/events', [
            'headers' => ['Authorization' => 'Bearer '.$token],
            'json' => [
                'title' => $title,
                'description' => 'Description assez longue pour passer la validation serveur.',
                'startsAt' => $startsAt->format(\DateTimeInterface::ATOM),
                'endsAt' => $startsAt->modify('+2 hours')->format(\DateTimeInterface::ATOM),
                'capacity' => 25,
                'registrationDeadline' => $startsAt->modify('-2 days')->format(\DateTimeInterface::ATOM),
                'category' => $this->findIriBy(Category::class, ['name' => 'Tech']),
                'venue' => $this->findIriBy(Venue::class, ['name' => 'EEMI Paris']),
            ],
        ]);

        self::assertResponseStatusCodeSame(201);

        return $response->toArray()['@id'];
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