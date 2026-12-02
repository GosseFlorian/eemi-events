<?php

namespace App\Tests\Controller;

use App\Entity\Category;
use App\Entity\Event;
use App\Entity\User;
use App\Entity\Venue;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class EventApiFiltersTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
    }

    public function testCollectionStatusFilterReturnsOnlyPublished(): void
    {
        $tag = 'Sta'.bin2hex(random_bytes(3));
        $this->persistEvent('Filtre Published '.$tag, 'published');
        $this->persistEvent('Filtre Draft isolé', 'draft');

        $this->client->request('GET', '/api/events?status=published&title='.$tag);

        self::assertResponseIsSuccessful();
        $payload = $this->hydraMembers();

        foreach ($payload as $item) {
            self::assertSame('published', $item['status'] ?? null);
        }

        $titles = array_column($payload, 'title');
        self::assertContains('Filtre Published '.$tag, $titles);
        self::assertNotContains('Filtre Draft isolé', $titles);
    }

    public function testTitlePartialSearchFilter(): void
    {
        $symfonyTitle = 'Symfony Meetup '.bin2hex(random_bytes(3));
        $uxTitle = 'UX Brunch '.bin2hex(random_bytes(3));
        $this->persistEvent($symfonyTitle, 'published');
        $this->persistEvent($uxTitle, 'published');

        $this->client->request('GET', '/api/events?title=symfony');

        self::assertResponseIsSuccessful();
        $titles = array_column($this->hydraMembers(), 'title');
        self::assertContains($symfonyTitle, $titles);
        self::assertNotContains($uxTitle, $titles);
    }

    public function testSortDateAscendingOnStartsAt(): void
    {
        $token = 'TriSort'.bin2hex(random_bytes(3));
        $this->persistEvent($token.' Z tardif', 'published', '+30 days');
        $this->persistEvent($token.' A tôt', 'published', '+5 days');

        $this->client->request('GET', '/api/events?sortDate=asc&title='.$token);

        self::assertResponseIsSuccessful();
        $members = $this->hydraMembers();
        self::assertGreaterThanOrEqual(2, \count($members));

        $starts = array_map(
            static fn (array $row): int => (new \DateTimeImmutable($row['startsAt']))->getTimestamp(),
            $members,
        );
        $sorted = $starts;
        sort($sorted);
        self::assertSame($sorted, $starts);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function hydraMembers(): array
    {
        $content = $this->client->getResponse()->getContent();
        self::assertNotFalse($content);
        $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($data['member'] ?? null);

        /** @var list<array<string, mixed>> $member */
        $member = $data['member'];

        return $member;
    }

    private function persistEvent(
        string $title,
        string $status = 'published',
        string $startsAtModifier = '+10 days',
    ): Event {
        $suffix = bin2hex(random_bytes(4));
        $organizer = (new User())
            ->setEmail('org-'.$suffix.'@eemi-events.test')
            ->setRoles(['ROLE_ORGANIZER'])
            ->setPassword('unused');
        $category = (new Category())->setName('Cat '.$suffix);
        $venue = (new Venue())->setName('Lieu')->setCity('Paris');

        $event = (new Event())
            ->setTitle($title)
            ->setSlug('event-'.$suffix)
            ->setDescription('Description du filtre API Platform partie 3.')
            ->setCapacity(50)
            ->setStatus($status)
            ->setStartsAt(new \DateTimeImmutable($startsAtModifier.' 18:00'))
            ->setEndsAt(new \DateTimeImmutable($startsAtModifier.' 20:00'))
            ->setRegistrationDeadline(new \DateTimeImmutable($startsAtModifier.' 12:00'))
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