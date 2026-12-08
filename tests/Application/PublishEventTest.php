<?php

namespace App\Tests\Application;

use App\Application\PublishEvent;
use App\Entity\Category;
use App\Entity\Event;
use App\Entity\User;
use App\Entity\Venue;
use App\Exception\EventNotPublishable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class PublishEventTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private PublishEvent $publishEvent;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
        $this->publishEvent = static::getContainer()->get(PublishEvent::class);
    }

    public function testPastEventCannotBePublished(): void
    {
        $event = $this->persistDraftEvent([
            'startsAt' => new \DateTimeImmutable('-1 day'),
            'endsAt' => new \DateTimeImmutable('-1 day +2 hours'),
            'registrationDeadline' => new \DateTimeImmutable('-2 days'),
        ]);

        $this->expectException(EventNotPublishable::class);
        ($this->publishEvent)($event);
    }

    public function testValidDraftCanBePublished(): void
    {
        $event = $this->persistDraftEvent();

        ($this->publishEvent)($event);

        self::assertSame('published', $event->getStatus());
    }

    /**
     * @param array{
     *     startsAt?: \DateTimeImmutable,
     *     endsAt?: \DateTimeImmutable,
     *     registrationDeadline?: \DateTimeImmutable
     * } $overrides
     */
    private function persistDraftEvent(array $overrides = []): Event
    {
        $suffix = bin2hex(random_bytes(4));
        $organizer = (new User())
            ->setEmail('organizer-'.$suffix.'@eemi-events.test')
            ->setRoles(['ROLE_ORGANIZER'])
            ->setPassword('unused');
        $category = (new Category())->setName('Tech '.$suffix);
        $venue = (new Venue())->setName('EEMI')->setCity('Paris');

        $event = (new Event())
            ->setTitle('Draft '.$suffix)
            ->setSlug('draft-'.$suffix)
            ->setDescription('Découvrir Symfony en pratique.')
            ->setCapacity(80)
            ->setStatus('draft')
            ->setStartsAt($overrides['startsAt'] ?? new \DateTimeImmutable('+10 days 18:00'))
            ->setEndsAt($overrides['endsAt'] ?? new \DateTimeImmutable('+10 days 20:00'))
            ->setRegistrationDeadline($overrides['registrationDeadline'] ?? new \DateTimeImmutable('+8 days 18:00'))
            ->setCategory($category)
            ->setVenue($venue)
            ->setOrganizer($organizer);

        $this->entityManager->persist($organizer);
        $this->entityManager->persist($category);
        $this->entityManager->persist($venue);
        $this->entityManager->persist($event);
        $this->entityManager->flush();

        return $event;
    }
}