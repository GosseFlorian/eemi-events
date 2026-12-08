<?php

namespace App\Tests\Api;

use App\DataFixtures\AppFixtures;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ApiAuthenticationTest extends WebTestCase
{
    public function testLoginCheckReturnsJwtForFixtureUser(): void
    {
        $client = static::createClient();
        $this->loadFixtures();

        $client->request(
            'POST',
            '/api/login_check',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'email' => 'user@eemi-events.test',
                'password' => 'password',
            ], JSON_THROW_ON_ERROR),
        );

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent() ?: '', true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($payload);
        self::assertArrayHasKey('token', $payload);
        self::assertNotSame('', $payload['token']);
    }

    public function testLoginCheckRejectsBadPassword(): void
    {
        $client = static::createClient();
        $this->loadFixtures();

        $client->request(
            'POST',
            '/api/login_check',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'email' => 'user@eemi-events.test',
                'password' => 'wrong',
            ], JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(401);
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
}