<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Doctrine\Orm\Filter\FreeTextQueryFilter;
use ApiPlatform\Doctrine\Orm\Filter\IriFilter;
use ApiPlatform\Doctrine\Orm\Filter\PartialSearchFilter;
use ApiPlatform\Doctrine\Orm\Filter\SortFilter;
use App\ApiResource\RegistrationView;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Repository\EventRepository;
use App\ApiResource\CreateEventInput;
use App\State\CancelRegistrationProcessor;
use App\State\CreateEventProcessor;
use App\State\PublishEventProcessor;
use App\State\RegisterToEventProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\Ignore;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ApiResource(
    normalizationContext: ['groups' => ['event:detail']],
    denormalizationContext: ['groups' => ['event:write']],
    operations: [
        new GetCollection(
            forceEager: false,
            normalizationContext: ['groups' => ['event:list']],
            paginationItemsPerPage: 12,
            description: 'Liste paginée (les brouillons sont exclus pour les utilisateurs non admin).',
            parameters: [
                'title' => new QueryParameter(
                    filter: new PartialSearchFilter(),
                    property: 'title',
                    description: 'Recherche partielle sur le titre.',
                ),
                'status' => new QueryParameter(
                    filter: new ExactFilter(),
                    property: 'status',
                    description: 'Filtre exact (ex. published).',
                ),
                'category' => new QueryParameter(
                    filter: new IriFilter(),
                    property: 'category',
                    description: 'IRI d\'une catégorie (/api/categories/{id}).',
                ),
                'startsAt' => new QueryParameter(
                    filter: new DateFilter(),
                    property: 'startsAt',
                    description: 'Filtre sur la date de début.',
                ),
                'sortDate' => new QueryParameter(
                    filter: new SortFilter(),
                    property: 'startsAt',
                    description: 'Tri sur startsAt (ex. asc, desc).',
                ),
                'search' => new QueryParameter(
                    filter: new FreeTextQueryFilter(
                        new PartialSearchFilter(),
                    ),
                    properties: ['title', 'description'],
                    description: 'Recherche dans le titre et la description.',
                ),
            ],
        ),
        new Get(
            normalizationContext: ['groups' => ['event:detail', 'venue:read', 'category:read']],
            security: 'object.getStatus() === "published" or is_granted("EVENT_EDIT", object)',
            description: 'Publié : lecture anonyme. Brouillon : propriétaire ou admin (sinon 403).',
        ),
        new Post(
            input: CreateEventInput::class,
            denormalizationContext: ['groups' => ['event:create']],
            normalizationContext: ['groups' => ['event:detail', 'venue:read', 'category:read']],
            processor: CreateEventProcessor::class,
            security: 'is_granted("ROLE_ORGANIZER")',
            description: 'Crée un brouillon (organisateur connecté).',
        ),
        new Patch(
            normalizationContext: ['groups' => ['event:detail', 'venue:read', 'category:read']],
            security: 'is_granted("EVENT_EDIT", object)',
            description: 'Le statut published se fait via POST .../publish.',
        ),
        new Post(
            uriTemplate: '/events/{id}/register',
            read: true,
            deserialize: false,
            processor: RegisterToEventProcessor::class,
            output: RegistrationView::class,
            normalizationContext: ['groups' => ['registration:output']],
            security: "is_granted('ROLE_USER')",
            description: 'Sans corps. JWT requis. Réponses : 201, 401, 409 (déjà inscrit), 422 (inscriptions fermées).',
        ),
        new Post(
            uriTemplate: '/events/{id}/cancel',
            read: true,
            deserialize: false,
            processor: CancelRegistrationProcessor::class,
            output: RegistrationView::class,
            normalizationContext: ['groups' => ['registration:output']],
            security: "is_granted('ROLE_USER')",
            description: 'Sans corps. JWT requis. Réponses : 200, 403 (pas votre inscription), 422 (annulation impossible).',
        ),
        new Post(
            uriTemplate: '/events/{id}/publish',
            read: true,
            deserialize: false,
            processor: PublishEventProcessor::class,
            security: 'is_granted("EVENT_PUBLISH", object)',
            normalizationContext: ['groups' => ['event:detail', 'venue:read', 'category:read']],
            description: 'Sans corps. EVENT_PUBLISH (propriétaire ou admin). 422 si événement invalide ou passé.',
        ),
    ],
)]
#[ORM\Entity(repositoryClass: EventRepository::class)]
#[ORM\Table(name: 'event')]
class Event
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['event:list', 'event:detail'])]
    private ?int $id = null;

    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 150)]
    #[ORM\Column(length: 150)]
    #[Groups(['event:list', 'event:detail', 'event:write'])]
    private string $title = '';

    #[ORM\Column(length: 180, unique: true)]
    private string $slug = '';

    #[Assert\NotBlank]
    #[Assert\Length(min: 20)]
    #[ORM\Column(type: Types::TEXT)]
    #[Groups(['event:detail', 'event:write'])]
    private string $description = '';

    #[ORM\Column]
    #[Groups(['event:list', 'event:detail', 'event:write'])]
    private \DateTimeImmutable $startsAt;

    #[ORM\Column]
    #[Groups(['event:detail', 'event:write'])]
    private \DateTimeImmutable $endsAt;

    #[Assert\Positive]
    #[ORM\Column]
    #[Groups(['event:detail', 'event:write'])]
    private int $capacity = 1;

    #[ORM\Column(length: 30)]
    #[Groups(['event:detail'])]
    private string $status = 'draft';

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[Assert\NotNull]
    #[ORM\Column]
    #[Groups(['event:detail', 'event:write'])]
    private \DateTimeImmutable $registrationDeadline;

    #[ORM\ManyToOne(inversedBy: 'events')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['event:detail', 'event:write'])]
    private ?Category $category = null;

    #[ORM\ManyToOne(inversedBy: 'events')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['event:detail', 'event:write'])]
    private ?Venue $venue = null;

    #[ORM\ManyToOne(inversedBy: 'organizedEvents')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $organizer = null;

    /**
     * @var Collection<int, Registration>
     */
    #[ORM\OneToMany(mappedBy: 'event', targetEntity: Registration::class)]
    private Collection $registrations;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->startsAt = new \DateTimeImmutable('+1 day');
        $this->endsAt = new \DateTimeImmutable('+1 day +2 hours');
        $this->registrationDeadline = new \DateTimeImmutable('+12 hours');
        $this->registrations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getStartsAt(): \DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function setStartsAt(\DateTimeImmutable $startsAt): static
    {
        $this->startsAt = $startsAt;

        return $this;
    }

    public function getEndsAt(): \DateTimeImmutable
    {
        return $this->endsAt;
    }

    public function setEndsAt(\DateTimeImmutable $endsAt): static
    {
        $this->endsAt = $endsAt;

        return $this;
    }

    #[Assert\Callback]
    public function validateDates(ExecutionContextInterface $context): void
    {
        if ($this->endsAt <= $this->startsAt) {
            $context
                ->buildViolation('La date de fin doit être après le début.')
                ->atPath('endsAt')
                ->addViolation();
        }

        if ($this->registrationDeadline >= $this->startsAt) {
            $context
                ->buildViolation('La date limite d\'inscription doit être avant le début.')
                ->atPath('registrationDeadline')
                ->addViolation();
        }
    }

    public function getCapacity(): int
    {
        return $this->capacity;
    }

    public function setCapacity(int $capacity): static
    {
        $this->capacity = $capacity;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getRegistrationDeadline(): \DateTimeImmutable
    {
        return $this->registrationDeadline;
    }

    public function setRegistrationDeadline(\DateTimeImmutable $registrationDeadline): static
    {
        $this->registrationDeadline = $registrationDeadline;

        return $this;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getVenue(): ?Venue
    {
        return $this->venue;
    }

    public function setVenue(?Venue $venue): static
    {
        $this->venue = $venue;

        return $this;
    }

    public function getOrganizer(): ?User
    {
        return $this->organizer;
    }

    public function setOrganizer(?User $organizer): static
    {
        $this->organizer = $organizer;

        return $this;
    }

    #[Ignore]
    public function hasAvailableSeats(): bool
    {
        $confirmed = $this->registrations->filter(
            static fn(Registration $registration): bool => $registration->getStatus() === 'confirmed'
        );

        return $confirmed->count() < $this->capacity;
    }

    #[Ignore]
    public function isPast(): bool
    {
        return $this->startsAt <= new \DateTimeImmutable();
    }

    #[Ignore]
    public function isRegistrationOpen(): bool
    {
        return $this->status === 'published'
            && !$this->isPast()
            && $this->hasAvailableSeats();
    }

    /**
     * @return Collection<int, Registration>
     */
    #[Ignore]
    public function getRegistrations(): Collection
    {
        return $this->registrations;
    }

    public function addRegistration(Registration $registration): static
    {
        if (!$this->registrations->contains($registration)) {
            $this->registrations->add($registration);
            $registration->setEvent($this);
        }

        return $this;
    }

    public function removeRegistration(Registration $registration): static
    {
        if ($this->registrations->removeElement($registration) && $registration->getEvent() === $this) {
            $registration->setEvent(null);
        }

        return $this;
    }
}
