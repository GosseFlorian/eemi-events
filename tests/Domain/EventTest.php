<?php

namespace App\Tests\Domain;

use App\Entity\Event;
use PHPUnit\Framework\TestCase;

final class EventTest extends TestCase
{
    public function testPastEventIsNotOpenForRegistration(): void
    {
        $event = (new Event())
            ->setStatus('published')
            ->setCapacity(100)
            ->setStartsAt(new \DateTimeImmutable('-1 hour'))
            ->setEndsAt(new \DateTimeImmutable('+1 hour'));

        self::assertFalse($event->isRegistrationOpen());
    }
}
