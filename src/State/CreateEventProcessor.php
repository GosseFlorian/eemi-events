<?php

namespace App\State;

use ApiPlatform\Metadata\IriConverterInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\CreateEventInput;
use App\Application\CreateEvent;
use App\Entity\Category;
use App\Entity\Event;
use App\Entity\User;
use App\Entity\Venue;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * @implements ProcessorInterface<CreateEventInput, Event>
 */
final class CreateEventProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private ProcessorInterface $persistProcessor,
        private Security $security,
        private CreateEvent $createEvent,
        private IriConverterInterface $iriConverter,
    ) {
    }

    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): Event {
        if (!$data instanceof CreateEventInput) {
            throw new \LogicException('CreateEventInput expected.');
        }

        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('Organizer expected.');
        }

        $category = $this->iriConverter->getResourceFromIri($data->category);
        $venue = $this->iriConverter->getResourceFromIri($data->venue);
        if (!$category instanceof Category || !$venue instanceof Venue) {
            throw new \LogicException('Category and venue IRIs expected.');
        }

        $event = (new Event())
            ->setTitle($data->title)
            ->setDescription($data->description)
            ->setStartsAt(new \DateTimeImmutable($data->startsAt))
            ->setEndsAt(new \DateTimeImmutable($data->endsAt))
            ->setCapacity($data->capacity)
            ->setRegistrationDeadline(new \DateTimeImmutable($data->registrationDeadline))
            ->setCategory($category)
            ->setVenue($venue);

        ($this->createEvent)($event, $user);

        /** @var Event */
        return $this->persistProcessor->process($event, $operation, $uriVariables, $context);
    }
}