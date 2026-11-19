<?php

namespace App\Tests\Security;

use App\Entity\Event;
use App\Entity\User;
use App\Security\EventVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class EventVoterTest extends TestCase
{
    public function testOrganizerCanEditOwnEvent(): void
    {
        $organizer = $this->user('organizer@eemi-events.test', ['ROLE_ORGANIZER']);
        $event = (new Event())->setOrganizer($organizer);

        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($organizer, $event));
    }

    public function testOrganizerCannotEditSomeoneElsesEvent(): void
    {
        $owner = $this->user('organizer@eemi-events.test', ['ROLE_ORGANIZER']);
        $other = $this->user('organizer-b@eemi-events.test', ['ROLE_ORGANIZER']);
        $event = (new Event())->setOrganizer($owner);

        self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote($other, $event));
    }

    public function testAdminCanEditAnyEvent(): void
    {
        $owner = $this->user('organizer@eemi-events.test', ['ROLE_ORGANIZER']);
        $admin = $this->user('admin@eemi-events.test', ['ROLE_ADMIN']);
        $event = (new Event())->setOrganizer($owner);

        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($admin, $event));
    }

    public function testUserCannotEditEvent(): void
    {
        $owner = $this->user('organizer@eemi-events.test', ['ROLE_ORGANIZER']);
        $user = $this->user('user@eemi-events.test');
        $event = (new Event())->setOrganizer($owner);

        self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote($user, $event));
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

    private function vote(User $user, Event $event): int
    {
        $token = new UsernamePasswordToken($user, 'main', $user->getRoles());

        return (new EventVoter())->vote($token, $event, [EventVoter::EDIT]);
    }
}
