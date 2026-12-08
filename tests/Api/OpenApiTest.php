<?php

namespace App\Tests\Api;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class OpenApiTest extends WebTestCase
{
    public function testOpenApiJsonFileIsValid(): void
    {
        $path = dirname(__DIR__, 2).'/openapi.json';
        self::assertFileExists($path);

        $spec = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('3.1.0', $spec['openapi']);
        self::assertArrayHasKey('/api/events', $spec['paths']);
        self::assertArrayHasKey('/api/login_check', $spec['paths']);
    }

    public function testOpenApiRouteServesSpecification(): void
    {
        $client = static::createClient();
        $client->request('GET', '/openapi.json');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent() ?: '', true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('components', $payload);
        self::assertArrayHasKey('EventDetail', $payload['components']['schemas']);
    }
}