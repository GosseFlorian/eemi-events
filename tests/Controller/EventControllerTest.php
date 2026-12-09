<?php

namespace App\Tests\Controller;

use App\DataFixtures\AppFixtures;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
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

    public function testEventShowDisplaysRemainingSpots(): void
    {
        $client = static::createClient();
        /** @var EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $executor = new ORMExecutor($entityManager, new ORMPurger($entityManager));
        $executor->execute([
            static::getContainer()->get(AppFixtures::class),
        ]);

        $client->request('GET', '/events/symfony-live');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.event-detail__facts', 'Places restantes');
    }
}
