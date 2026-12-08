<?php

namespace App\Tests\Controller;

use App\Entity\Category;
use App\Entity\Event;
use App\Entity\User;
use App\Entity\Venue;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class ApiEventControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
    }

    public function testShowPublishedEventReturns200(): void
    {
        [, $event] = $this->persistPublishedEvent();

        $this->client->request('GET', '/api/events/'.$event->getId());

        self::assertResponseStatusCodeSame(200);
        $payload = $this->jsonPayload();
        self::assertSame($event->getId(), $payload['id']);
        self::assertSame($event->getTitle(), $payload['title']);
        self::assertArrayHasKey('startsAt', $payload);
        self::assertSame('EEMI Paris', $payload['venue']['name']);
        self::assertArrayNotHasKey('organizer', $payload);
        self::assertStringNotContainsString('password', $this->client->getResponse()->getContent() ?: '');
    }

    public function testShowDraftEventReturns404(): void
    {
        [, $event] = $this->persistPublishedEvent(['status' => 'draft']);

        $this->client->request('GET', '/api/events/'.$event->getId());

        self::assertResponseStatusCodeSame(404);
        $payload = $this->jsonPayload();
        self::assertSame('Not found.', $payload['error']);
        self::assertStringNotContainsString('draft', $this->client->getResponse()->getContent() ?: '');
    }

    public function testShowUnknownEventReturns404(): void
    {
        $this->client->request('GET', '/api/events/999999');

        self::assertResponseStatusCodeSame(404);
    }

    public function testIndexHonorsLimitQueryParameter(): void
    {
        $this->persistPublishedEvent();
        $this->persistPublishedEvent();

        $this->client->request('GET', '/api/events?limit=1');

        self::assertResponseStatusCodeSame(200);
        self::assertCount(1, $this->jsonPayload());
    }

    public function testRegisterReturns201(): void
    {
        [$user, $event] = $this->persistPublishedEvent();

        $this->apiPost('/api/events/'.$event->getId().'/register', $user);

        self::assertResponseStatusCodeSame(201);
        $payload = $this->jsonPayload();
        self::assertSame('confirmed', $payload['status']);
        self::assertArrayHasKey('id', $payload);
        self::assertSame($event->getId(), $payload['eventId']);
        self::assertSame($event->getTitle(), $payload['eventTitle']);
        self::assertArrayHasKey('startsAt', $payload);
    }

    public function testRegisterLegacyPathReturnsSameContract(): void
    {
        [$user, $event] = $this->persistPublishedEvent();

        $this->apiPost('/api/events/'.$event->getId().'/registrations', $user);

        self::assertResponseStatusCodeSame(201);
        $payload = $this->jsonPayload();
        self::assertSame('confirmed', $payload['status']);
        self::assertArrayHasKey('eventTitle', $payload);
    }

    public function testRegisterAnonymousReturns401(): void
    {
        [, $event] = $this->persistPublishedEvent();

        $this->client->request('POST', '/api/events/'.$event->getId().'/register');

        self::assertResponseStatusCodeSame(401);
    }

    public function testRegisterTwiceReturns409(): void
    {
        [$user, $event] = $this->persistPublishedEvent();

        $this->apiPost('/api/events/'.$event->getId().'/register', $user);
        self::assertResponseStatusCodeSame(201);

        $this->apiPost('/api/events/'.$event->getId().'/register', $user);

        self::assertResponseStatusCodeSame(409);
    }

    public function testRegisterToDraftReturns404(): void
    {
        [$user, $event] = $this->persistPublishedEvent(['status' => 'draft']);

        $this->apiPost('/api/events/'.$event->getId().'/register', $user);

        self::assertResponseStatusCodeSame(404);
    }

    public function testIndexHonorsCategoryFilter(): void
    {
        [$user, $event] = $this->persistPublishedEvent();
        unset($user);
        $categoryId = $event->getCategory()?->getId();
        self::assertNotNull($categoryId);

        $this->client->request('GET', '/api/events?category='.$categoryId);

        self::assertResponseStatusCodeSame(200);
        $payload = $this->jsonPayload();
        self::assertNotEmpty($payload['items']);
        self::assertSame($event->getId(), $payload['items'][0]['id']);
    }

    public function testCancelReturns200(): void
    {
        [$user, $event] = $this->persistPublishedEvent();

        $this->apiPost('/api/events/'.$event->getId().'/register', $user);
        self::assertResponseStatusCodeSame(201);

        $this->apiPost('/api/events/'.$event->getId().'/cancel', $user);

        self::assertResponseStatusCodeSame(200);
        $payload = $this->jsonPayload();
        self::assertSame('cancelled', $payload['status']);
        self::assertSame($event->getId(), $payload['eventId']);
    }

    public function testCancelAnonymousReturns401(): void
    {
        [, $event] = $this->persistPublishedEvent();

        $this->client->request('POST', '/api/events/'.$event->getId().'/cancel');

        self::assertResponseStatusCodeSame(401);
    }

    public function testCancelWithoutRegistrationReturns403(): void
    {
        [, $event] = $this->persistPublishedEvent();
        $other = $this->user('other-'.bin2hex(random_bytes(4)).'@eemi-events.test');
        $this->hashPassword($other);
        $this->entityManager->persist($other);
        $this->entityManager->flush();

        $this->apiPost('/api/events/'.$event->getId().'/cancel', $other);

        self::assertResponseStatusCodeSame(403);
    }

    private function apiPost(string $uri, User $user, string $password = 'password'): void
    {
        $token = $this->obtainToken($user->getEmail(), $password);

        $this->client->request('POST', $uri, server: [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ]);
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

    private function hashPassword(User $user, string $plain = 'password'): void
    {
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user->setPassword($hasher->hashPassword($user, $plain));
    }

    /**
     * @return array<string, mixed>
     */
    private function jsonPayload(): array
    {
        $content = $this->client->getResponse()->getContent();
        self::assertNotFalse($content);
        self::assertJson($content);

        /** @var array<string, mixed> $payload */
        $payload = json_decode($content, true, 512, JSON_THROW_ON_ERROR);

        return $payload;
    }

    /**
     * @param array{status?: string} $overrides
     *
     * @return array{0: User, 1: Event}
     */
    private function persistPublishedEvent(array $overrides = []): array
    {
        $suffix = bin2hex(random_bytes(4));

        $organizer = $this->user('organizer-'.$suffix.'@eemi-events.test', ['ROLE_ORGANIZER']);
        $user = $this->user('user-'.$suffix.'@eemi-events.test');
        $this->hashPassword($organizer);
        $this->hashPassword($user);
        $category = (new Category())->setName('Tech '.$suffix);
        $venue = (new Venue())->setName('EEMI Paris')->setCity('Paris');

        $event = (new Event())
            ->setTitle('Event '.$suffix)
            ->setSlug('event-'.$suffix)
            ->setDescription('Découvrir Symfony en pratique.')
            ->setCapacity(80)
            ->setStatus($overrides['status'] ?? 'published')
            ->setStartsAt(new \DateTimeImmutable('+10 days 18:00'))
            ->setEndsAt(new \DateTimeImmutable('+10 days 20:00'))
            ->setRegistrationDeadline(new \DateTimeImmutable('+8 days 18:00'))
            ->setCategory($category)
            ->setVenue($venue)
            ->setOrganizer($organizer);

        $this->entityManager->persist($organizer);
        $this->entityManager->persist($user);
        $this->entityManager->persist($category);
        $this->entityManager->persist($venue);
        $this->entityManager->persist($event);
        $this->entityManager->flush();

        return [$user, $event];
    }

    /**
     * @param list<string> $roles
     */
    private function user(string $email, array $roles = []): User
    {
        return (new User())
            ->setEmail($email)
            ->setRoles($roles)
            ->setPassword('unused');
    }
}
