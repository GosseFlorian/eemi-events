<?php

namespace App\Tests\Serializer;

use App\Entity\Event;
use App\Repository\EventRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Serializer\SerializerInterface;

final class EventSerializationGroupsTest extends KernelTestCase
{
    public function testEventListGroupIsLight(): void
    {
        self::bootKernel();
        $event = $this->publishedEvent();
        $json = $this->serializer()->serialize($event, 'json', ['groups' => ['event:list']]);

        self::assertStringContainsString('"title"', $json);
        self::assertStringContainsString('"startsAt"', $json);
        self::assertStringNotContainsString('"description"', $json);
        self::assertStringNotContainsString('password', $json);
        self::assertStringNotContainsString('"organizer"', $json);
    }

    public function testEventDetailGroupIncludesRelationsWithoutOrganizer(): void
    {
        self::bootKernel();
        $event = $this->publishedEvent();
        $json = $this->serializer()->serialize($event, 'json', [
            'groups' => ['event:detail', 'venue:read', 'category:read'],
        ]);

        self::assertStringContainsString('"description"', $json);
        self::assertStringContainsString('"capacity"', $json);
        self::assertStringNotContainsString('"organizer"', $json);
        self::assertStringNotContainsString('password', $json);
    }

    private function publishedEvent(): Event
    {
        $repository = static::getContainer()->get(EventRepository::class);
        $events = $repository->findUpcomingPublished(1);
        self::assertNotEmpty($events);

        return $events[0];
    }

    private function serializer(): SerializerInterface
    {
        return static::getContainer()->get(SerializerInterface::class);
    }
}