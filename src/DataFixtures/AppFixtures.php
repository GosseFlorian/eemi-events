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
        $categoryTech = (new Category())->setName('Tech');
        $categoryDesign = (new Category())->setName('Design');
        $categoryBusiness = (new Category())->setName('Business');

        $venueParis = (new Venue())
            ->setName('EEMI Paris')
            ->setCity('Paris');
        $venueLyon = (new Venue())
            ->setName('EEMI Lyon')
            ->setCity('Lyon');
        $venueOnline = (new Venue())
            ->setName('EEMI Live')
            ->setCity('Distanciel');

        $user = $this->createUser('user@eemi-events.test', 'password');
        $organizer = $this->createUser('organizer@eemi-events.test', 'password', ['ROLE_ORGANIZER']);
        $organizerB = $this->createUser('organizer-b@eemi-events.test', 'password', ['ROLE_ORGANIZER']);
        $admin = $this->createUser('admin@eemi-events.test', 'password', ['ROLE_ADMIN']);

        $events = [
            (new Event())
                ->setTitle('Symfony Live')
                ->setSlug('symfony-live')
                ->setDescription('Découvrir Symfony et Api Platform en pratique lors d\'une conférence orientée développement back-end.')
                ->setCapacity(80)
                ->setStatus('published')
                ->setStartsAt(new \DateTimeImmutable('+10 days 18:00'))
                ->setEndsAt(new \DateTimeImmutable('+10 days 20:00'))
                ->setRegistrationDeadline(new \DateTimeImmutable('+8 days 18:00'))
                ->setCategory($categoryTech)
                ->setVenue($venueParis)
                ->setOrganizer($organizer),
            (new Event())
                ->setTitle('UX Workshop')
                ->setSlug('ux-workshop')
                ->setDescription('Atelier design et expérience utilisateur pour produits numériques.')
                ->setCapacity(40)
                ->setStatus('published')
                ->setStartsAt(new \DateTimeImmutable('+20 days 14:00'))
                ->setEndsAt(new \DateTimeImmutable('+20 days 18:00'))
                ->setRegistrationDeadline(new \DateTimeImmutable('+18 days 14:00'))
                ->setCategory($categoryDesign)
                ->setVenue($venueLyon)
                ->setOrganizer($organizerB),
            (new Event())
                ->setTitle('API Platform Day')
                ->setSlug('api-platform-day')
                ->setDescription('Journée dédiée à API Platform, OpenAPI et processors Symfony pour des APIs métier.')
                ->setCapacity(50)
                ->setStatus('published')
                ->setStartsAt(new \DateTimeImmutable('+30 days 09:00'))
                ->setEndsAt(new \DateTimeImmutable('+30 days 17:00'))
                ->setRegistrationDeadline(new \DateTimeImmutable('+28 days 09:00'))
                ->setCategory($categoryTech)
                ->setVenue($venueOnline)
                ->setOrganizer($organizer),
            (new Event())
                ->setTitle('Masterclass Business')
                ->setSlug('masterclass-business')
                ->setDescription('Pitch, finance et go-to-market pour porteurs de projet tech.')
                ->setCapacity(30)
                ->setStatus('published')
                ->setStartsAt(new \DateTimeImmutable('+45 days 10:00'))
                ->setEndsAt(new \DateTimeImmutable('+45 days 12:00'))
                ->setRegistrationDeadline(new \DateTimeImmutable('+40 days 10:00'))
                ->setCategory($categoryBusiness)
                ->setVenue($venueParis)
                ->setOrganizer($organizerB),
            (new Event())
                ->setTitle('Atelier complet (1 place)')
                ->setSlug('atelier-une-place')
                ->setDescription('Session limitée à une place pour tester la capacité et les refus d\'inscription.')
                ->setCapacity(1)
                ->setStatus('published')
                ->setStartsAt(new \DateTimeImmutable('+15 days 16:00'))
                ->setEndsAt(new \DateTimeImmutable('+15 days 18:00'))
                ->setRegistrationDeadline(new \DateTimeImmutable('+14 days 16:00'))
                ->setCategory($categoryTech)
                ->setVenue($venueParis)
                ->setOrganizer($organizer),
            (new Event())
                ->setTitle('Conférence passée')
                ->setSlug('conference-passee')
                ->setDescription('Événement déjà terminé : inscriptions et publication doivent être refusées côté métier.')
                ->setCapacity(100)
                ->setStatus('published')
                ->setStartsAt(new \DateTimeImmutable('-14 days 18:00'))
                ->setEndsAt(new \DateTimeImmutable('-14 days 20:00'))
                ->setRegistrationDeadline(new \DateTimeImmutable('-15 days 18:00'))
                ->setCategory($categoryTech)
                ->setVenue($venueLyon)
                ->setOrganizer($organizer),
            (new Event())
                ->setTitle('Brouillon organisateur A')
                ->setSlug('draft-organizer-a')
                ->setDescription('Événement en brouillon pour tester le GET anonyme (401 sans JWT, 403 pour un autre organisateur).')
                ->setCapacity(25)
                ->setStatus('draft')
                ->setStartsAt(new \DateTimeImmutable('+60 days 18:00'))
                ->setEndsAt(new \DateTimeImmutable('+60 days 20:00'))
                ->setRegistrationDeadline(new \DateTimeImmutable('+58 days 18:00'))
                ->setCategory($categoryTech)
                ->setVenue($venueParis)
                ->setOrganizer($organizer),
            (new Event())
                ->setTitle('Brouillon organisateur B')
                ->setSlug('draft-organizer-b')
                ->setDescription('Second brouillon pour les tests de droits PATCH et publish entre organisateurs.')
                ->setCapacity(20)
                ->setStatus('draft')
                ->setStartsAt(new \DateTimeImmutable('+55 days 14:00'))
                ->setEndsAt(new \DateTimeImmutable('+55 days 16:00'))
                ->setRegistrationDeadline(new \DateTimeImmutable('+50 days 14:00'))
                ->setCategory($categoryDesign)
                ->setVenue($venueLyon)
                ->setOrganizer($organizerB),
        ];

        $categories = [$categoryTech, $categoryDesign, $categoryBusiness];
        $venues = [$venueParis, $venueLyon, $venueOnline];
        $organizers = [$organizer, $organizerB];

        for ($i = 1; $i <= 12; ++$i) {
            $dayOffset = 5 + $i * 4;
            $start = new \DateTimeImmutable("+{$dayOffset} days 18:00");

            $events[] = (new Event())
                ->setTitle(sprintf('Meetup EEMI #%02d', $i))
                ->setSlug(sprintf('meetup-eemi-%02d', $i))
                ->setDescription(sprintf(
                    'Session publique numéro %d du catalogue EEMI (fixtures) pour tester la pagination et les filtres du site.',
                    $i,
                ))
                ->setCapacity(20 + ($i % 5) * 10)
                ->setStatus('published')
                ->setStartsAt($start)
                ->setEndsAt($start->modify('+2 hours'))
                ->setRegistrationDeadline($start->modify('-1 day'))
                ->setCategory($categories[$i % 3])
                ->setVenue($venues[$i % 3])
                ->setOrganizer($organizers[$i % 2]);
        }

        foreach ([$categoryTech, $categoryDesign, $categoryBusiness, $venueParis, $venueLyon, $venueOnline] as $entity) {
            $manager->persist($entity);
        }
        foreach ([$user, $organizer, $organizerB, $admin] as $account) {
            $manager->persist($account);
        }
        foreach ($events as $event) {
            $manager->persist($event);
        }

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