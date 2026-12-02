<?php

namespace App\Tests\Application;

use App\Application\CancelRegistration;
use App\Application\RegisterToEvent;
use App\Entity\Category;
use App\Entity\Event;
use App\Entity\User;
use App\Entity\Venue;
use App\Exception\AlreadyRegistered;
use App\Exception\EventRegistrationClosed;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class RegistrationRulesTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private RegisterToEvent $registerToEvent;
    private CancelRegistration $cancelRegistration;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
        $this->registerToEvent = static::getContainer()->get(RegisterToEvent::class);
        $this->cancelRegistration = static::getContainer()->get(CancelRegistration::class);
    }

    public function testUserCanRegister(): void
    {
        [$user, $event] = $this->persistPublishedEvent();

        $registration = ($this->registerToEvent)($user, $event);

        self::assertSame('confirmed', $registration->getStatus());
        self::assertSame($user->getId(), $registration->getUser()?->getId());
        self::assertSame($event->getId(), $registration->getEvent()?->getId());
    }

    public function testUserCannotRegisterTwice(): void
    {
        [$user, $event] = $this->persistPublishedEvent();
        ($this->registerToEvent)($user, $event);

        $this->expectException(AlreadyRegistered::class);
        ($this->registerToEvent)($user, $event);
    }

    public function testUserCannotRegisterWhenEventIsFull(): void
    {
        [$user, $event] = $this->persistPublishedEvent(['capacity' => 1]);
        ($this->registerToEvent)($user, $event);

        $other = $this->persistUser('other');

        $this->expectException(EventRegistrationClosed::class);
        ($this->registerToEvent)($other, $event);
    }

    public function testUserCannotRegisterToPastEvent(): void
    {
        [$user, $event] = $this->persistPublishedEvent([
            'startsAt' => new \DateTimeImmutable('-1 hour'),
            'endsAt' => new \DateTimeImmutable('+1 hour'),
            'registrationDeadline' => new \DateTimeImmutable('-2 hours'),
        ]);

        $this->expectException(EventRegistrationClosed::class);
        ($this->registerToEvent)($user, $event);
    }

    public function testUserCanCancelBeforeDeadline(): void
    {
        [$user, $event] = $this->persistPublishedEvent();
        $registration = ($this->registerToEvent)($user, $event);

        ($this->cancelRegistration)($user, $event);
        $this->entityManager->refresh($registration);

        self::assertSame('cancelled', $registration->getStatus());
        self::assertNotNull($registration->getCancelledAt());
    }

    public function testUserCanRegisterAgainAfterCancel(): void
    {
        [$user, $event] = $this->persistPublishedEvent();
        $registration = ($this->registerToEvent)($user, $event);
        ($this->cancelRegistration)($user, $event);

        $again = ($this->registerToEvent)($user, $event);
        $this->entityManager->refresh($registration);

        self::assertSame($registration->getId(), $again->getId());
        self::assertSame('confirmed', $registration->getStatus());
        self::assertNull($registration->getCancelledAt());
    }

    /**
     * @param array{
     *     capacity?: int,
     *     startsAt?: \DateTimeImmutable,
     *     endsAt?: \DateTimeImmutable,
     *     registrationDeadline?: \DateTimeImmutable
     * } $overrides
     *
     * @return array{0: User, 1: Event}
     */
    private function persistPublishedEvent(array $overrides = []): array
    {
        $suffix = bin2hex(random_bytes(4));

        $organizer = $this->user('organizer-'.$suffix.'@eemi-events.test', ['ROLE_ORGANIZER']);
        $user = $this->user('user-'.$suffix.'@eemi-events.test');
        $category = (new Category())->setName('Tech '.$suffix);
        $venue = (new Venue())->setName('EEMI')->setCity('Paris');

        $event = (new Event())
            ->setTitle('Event '.$suffix)
            ->setSlug('event-'.$suffix)
            ->setDescription('Découvrir Symfony en pratique.')
            ->setCapacity($overrides['capacity'] ?? 80)
            ->setStatus('published')
            ->setStartsAt($overrides['startsAt'] ?? new \DateTimeImmutable('+10 days 18:00'))
            ->setEndsAt($overrides['endsAt'] ?? new \DateTimeImmutable('+10 days 20:00'))
            ->setRegistrationDeadline($overrides['registrationDeadline'] ?? new \DateTimeImmutable('+8 days 18:00'))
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

    private function persistUser(string $prefix): User
    {
        $user = $this->user($prefix.'-'.bin2hex(random_bytes(4)).'@eemi-events.test');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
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
