<?php

namespace App\Tests\Api;

use App\DataFixtures\AppFixtures;
use App\Entity\Event;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ApiReferenceControllersTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->loadFixtures();
    }

    public function testCategoriesListReturnsFixtureData(): void
    {
        $this->client->request('GET', '/api/categories');

        self::assertResponseIsSuccessful();
        $payload = $this->jsonPayload();
        self::assertNotEmpty($payload);
        self::assertContains('Tech', array_column($payload, 'name'));
        self::assertArrayHasKey('id', $payload[0]);
    }

    public function testCategoryShowReturns404ForUnknownId(): void
    {
        $this->client->request('GET', '/api/categories/999999');

        self::assertResponseStatusCodeSame(404);
    }

    public function testVenuesListReturnsFixtureData(): void
    {
        $this->client->request('GET', '/api/venues');

        self::assertResponseIsSuccessful();
        $payload = $this->jsonPayload();
        self::assertNotEmpty($payload);
        self::assertContains('EEMI Paris', array_column($payload, 'name'));
        self::assertArrayHasKey('city', $payload[0]);
    }

    public function testMeRegistrationsRequiresAuthentication(): void
    {
        $this->client->request('GET', '/api/me/registrations');

        self::assertResponseStatusCodeSame(401);
    }

    public function testMeRegistrationsReturnsUserRegistrationsWithJwt(): void
    {
        $event = $this->publishedEvent();
        $token = $this->obtainToken('user@eemi-events.test');

        $this->client->request('POST', '/api/events/'.$event->getId().'/registrations', server: [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ]);
        self::assertResponseStatusCodeSame(201);

        $this->client->request('GET', '/api/me/registrations', server: [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
        ]);

        self::assertResponseIsSuccessful();
        $payload = $this->jsonPayload();
        self::assertNotEmpty($payload);
        self::assertSame('confirmed', $payload[0]['status']);
        self::assertArrayHasKey('eventTitle', $payload[0]);
        self::assertArrayHasKey('startsAt', $payload[0]);
    }

    private function publishedEvent(): Event
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $event = $entityManager->getRepository(Event::class)->findOneBy(['status' => 'published']);
        self::assertInstanceOf(Event::class, $event);

        return $event;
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
     * @return list<array<string, mixed>>|array<string, mixed>
     */
    private function jsonPayload(): array
    {
        $content = $this->client->getResponse()->getContent();
        self::assertNotFalse($content);
        self::assertJson($content);

        return json_decode($content, true, 512, JSON_THROW_ON_ERROR);
    }
}