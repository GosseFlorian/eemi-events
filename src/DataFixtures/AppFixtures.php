<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Event;
use App\Entity\User;
use App\Entity\Venue;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $category = (new Category())->setName('Tech');
        $categoryDesign = (new Category())->setName('Design');

        $venue = (new Venue())
            ->setName('EEMI Paris')
            ->setCity('Paris');
        $venueLyon = (new Venue())
            ->setName('EEMI Lyon')
            ->setCity('Lyon');

        $user = $this->createUser('user@eemi-events.test', 'password');
        $organizer = $this->createUser('organizer@eemi-events.test', 'password', ['ROLE_ORGANIZER']);
        $organizerB = $this->createUser('organizer-b@eemi-events.test', 'password', ['ROLE_ORGANIZER']);
        $admin = $this->createUser('admin@eemi-events.test', 'password', ['ROLE_ADMIN']);

        $event = (new Event())
            ->setTitle('Symfony Live')
            ->setSlug('symfony-live')
            ->setDescription('Découvrir Symfony en pratique.')
            ->setCapacity(80)
            ->setStatus('published')
            ->setStartsAt(new \DateTimeImmutable('+10 days 18:00'))
            ->setEndsAt(new \DateTimeImmutable('+10 days 20:00'))
            ->setRegistrationDeadline(new \DateTimeImmutable('+8 days 18:00'))
            ->setCategory($category)
            ->setVenue($venue)
            ->setOrganizer($organizer);

        $eventDesign = (new Event())
            ->setTitle('UX Workshop')
            ->setSlug('ux-workshop')
            ->setDescription('Atelier design et experience utilisateur.')
            ->setCapacity(40)
            ->setStatus('published')
            ->setStartsAt(new \DateTimeImmutable('+20 days 14:00'))
            ->setEndsAt(new \DateTimeImmutable('+20 days 18:00'))
            ->setRegistrationDeadline(new \DateTimeImmutable('+18 days 14:00'))
            ->setCategory($categoryDesign)
            ->setVenue($venueLyon)
            ->setOrganizer($organizerB);

        $manager->persist($category);
        $manager->persist($categoryDesign);
        $manager->persist($venue);
        $manager->persist($venueLyon);
        $manager->persist($user);
        $manager->persist($organizer);
        $manager->persist($organizerB);
        $manager->persist($admin);
        $manager->persist($event);
        $manager->persist($eventDesign);
        $manager->flush();
    }

    /**
     * @param list<string> $roles
     */
    private function createUser(string $email, string $plainPassword, array $roles = []): User
    {
        $user = (new User())
            ->setEmail($email)
            ->setRoles($roles);

        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));

        return $user;
    }
}
