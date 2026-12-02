<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class EventControllerTest extends WebTestCase
{
    public function testEventListIsSuccessful(): void
    {
        $client = static::createClient();
        $client->request('GET', '/events');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('h1');
    }

    public function testEventListAllCategoriesIsSuccessful(): void
    {
        $client = static::createClient();
        $client->request('GET', '/events?category=');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('h1');
    }
}
