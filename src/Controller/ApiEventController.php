<?php

namespace App\Controller;

use App\Application\ApiEventListQueryFactory;
use App\Application\CancelRegistration;
use App\Application\CreateEventFromInput;
use App\Application\PatchEventFromInput;
use App\Application\PublishEvent;
use App\Application\RegisterToEvent;
use App\Dto\CreateEventInput;
use App\Dto\PatchEventInput;
use App\Dto\RegistrationView;
use App\Entity\Event;
use App\Entity\User;
use App\Exception\AlreadyRegistered;
use App\Exception\ApiResourceNotFound;
use App\Exception\CancellationClosed;
use App\Exception\EventNotPublishable;
use App\Exception\EventRegistrationClosed;
use App\Exception\NotYourRegistration;
use App\Repository\EventRepository;
use App\Repository\RegistrationRepository;
use App\Security\EventVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ApiEventController extends AbstractController
{
    /**
     * @var array<string, mixed>
     */
    private const DETAIL_CONTEXT = ['groups' => ['event:detail', 'venue:read', 'category:read']];

    public function __construct(
        private readonly EventRepository $events,
        private readonly RegistrationRepository $registrations,
        private readonly RegisterToEvent $registerToEvent,
        private readonly CancelRegistration $cancelRegistration,
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('/api/events', name: 'api_event_index', methods: ['GET'])]
    public function index(Request $request, ApiEventListQueryFactory $listQueryFactory): JsonResponse
    {
        $listContext = ['groups' => ['event:list', 'venue:read']];

        if ($listQueryFactory->isLegacyLimitOnlyRequest($request)) {
            return $this->json(
                $this->events->findByFilters($listQueryFactory->legacyLimitFilters($request)),
                Response::HTTP_OK,
                context: $listContext,
            );
        }

        $filters = $listQueryFactory->fromRequest($request);
        $total = $this->events->countByFilters($filters);

        return $this->json(
            [
                'items' => $this->events->findByFilters($filters),
                'total' => $total,
                'page' => max(1, $filters->page),
                'perPage' => $filters->perPage,
            ],
            Response::HTTP_OK,
            context: $listContext,
        );
    }

    #[Route('/api/events', name: 'api_event_create', methods: ['POST'])]
    #[IsGranted('ROLE_ORGANIZER')]
    public function create(
        Request $request,
        CreateEventFromInput $createEventFromInput,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $input = $this->deserializeInput($request, CreateEventInput::class);
        if ($input instanceof JsonResponse) {
            return $input;
        }

        $violations = $this->validator->validate($input);
        if ($violations->count() > 0) {
            return $this->validationErrorResponse($violations);
        }

        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(
                ['error' => 'Authentication required.'],
                Response::HTTP_UNAUTHORIZED,
            );
        }

        try {
            $event = ($createEventFromInput)($input, $user);
        } catch (ApiResourceNotFound $exception) {
            return $this->json(
                ['error' => $exception->getMessage()],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $violations = $this->validator->validate($event);
        if ($violations->count() > 0) {
            return $this->validationErrorResponse($violations);
        }

        $entityManager->persist($event);
        $entityManager->flush();

        return $this->json(
            $event,
            Response::HTTP_CREATED,
            context: self::DETAIL_CONTEXT,
        );
    }

    #[Route('/api/events/{id}', name: 'api_event_show', methods: ['GET'])]
    public function show(Event $event): JsonResponse
    {
        if ($event->getStatus() !== 'published' && !$this->isGranted(EventVoter::EDIT, $event)) {
            return $this->json(
                ['error' => 'Not found.'],
                Response::HTTP_NOT_FOUND,
            );
        }

        return $this->json(
            $event,
            Response::HTTP_OK,
            context: self::DETAIL_CONTEXT,
        );
    }

    #[Route('/api/events/{id}', name: 'api_event_patch', methods: ['PATCH'])]
    #[IsGranted(EventVoter::EDIT, 'event')]
    public function patch(
        Request $request,
        Event $event,
        PatchEventFromInput $patchEventFromInput,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $input = $this->deserializeInput($request, PatchEventInput::class);
        if ($input instanceof JsonResponse) {
            return $input;
        }

        $violations = $this->validator->validate($input);
        if ($violations->count() > 0) {
            return $this->validationErrorResponse($violations);
        }

        if (!$this->patchHasChanges($input)) {
            return $this->json(
                ['error' => 'No fields to update.'],
                Response::HTTP_BAD_REQUEST,
            );
        }

        try {
            ($patchEventFromInput)($event, $input);
        } catch (ApiResourceNotFound $exception) {
            return $this->json(
                ['error' => $exception->getMessage()],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $violations = $this->validator->validate($event);
        if ($violations->count() > 0) {
            return $this->validationErrorResponse($violations);
        }

        $entityManager->flush();

        return $this->json(
            $event,
            Response::HTTP_OK,
            context: self::DETAIL_CONTEXT,
        );
    }

    #[Route('/api/events/{id}/publish', name: 'api_event_publish', methods: ['POST'])]
    #[IsGranted(EventVoter::PUBLISH, 'event')]
    public function publish(Event $event, PublishEvent $publishEvent): JsonResponse
    {
        try {
            ($publishEvent)($event);
        } catch (EventNotPublishable $exception) {
            return $this->json(
                ['error' => $exception->getMessage()],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        return $this->json(
            $event,
            Response::HTTP_OK,
            context: self::DETAIL_CONTEXT,
        );
    }

    #[Route('/api/events/{id}/register', name: 'api_event_register', methods: ['POST'])]
    public function register(Event $event): JsonResponse
    {
        return $this->registerToPublishedEvent($event);
    }

    /**
     * Alias cours partie 8 (même comportement que /register).
     */
    #[Route('/api/events/{id}/registrations', name: 'api_event_register_legacy', methods: ['POST'])]
    public function registerLegacy(Event $event): JsonResponse
    {
        return $this->registerToPublishedEvent($event);
    }

    private function registerToPublishedEvent(Event $event): JsonResponse
    {
        if ($event->getStatus() !== 'published') {
            return $this->json(
                ['error' => 'Not found.'],
                Response::HTTP_NOT_FOUND,
            );
        }

        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(
                ['error' => 'Authentication required.'],
                Response::HTTP_UNAUTHORIZED,
            );
        }

        try {
            $registration = ($this->registerToEvent)($user, $event);

            return $this->json(
                RegistrationView::fromEntity($registration)->toArray(),
                Response::HTTP_CREATED,
            );
        } catch (AlreadyRegistered $exception) {
            return $this->json(
                ['error' => $exception->getMessage()],
                Response::HTTP_CONFLICT,
            );
        } catch (EventRegistrationClosed $exception) {
            return $this->json(
                ['error' => $exception->getMessage()],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }
    }

    #[Route('/api/events/{id}/cancel', name: 'api_event_cancel', methods: ['POST'])]
    public function cancel(Event $event): JsonResponse
    {
        if ($event->getStatus() !== 'published') {
            return $this->json(
                ['error' => 'Not found.'],
                Response::HTTP_NOT_FOUND,
            );
        }

        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(
                ['error' => 'Authentication required.'],
                Response::HTTP_UNAUTHORIZED,
            );
        }

        try {
            ($this->cancelRegistration)($user, $event);
            $registration = $this->registrations->findFor($user, $event);
            if ($registration === null) {
                return $this->json(
                    ['error' => 'Registration not found.'],
                    Response::HTTP_INTERNAL_SERVER_ERROR,
                );
            }

            return $this->json(
                RegistrationView::fromEntity($registration)->toArray(),
                Response::HTTP_OK,
            );
        } catch (NotYourRegistration $exception) {
            return $this->json(
                ['error' => $exception->getMessage()],
                Response::HTTP_FORBIDDEN,
            );
        } catch (CancellationClosed $exception) {
            return $this->json(
                ['error' => $exception->getMessage()],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $type
     *
     * @return T|JsonResponse
     */
    private function deserializeInput(Request $request, string $type): mixed{
        $content = $request->getContent();
        if ($content === '') {
            return $this->json(
                ['error' => 'Request body required.'],
                Response::HTTP_BAD_REQUEST,
            );
        }

        try {
            return $this->serializer->deserialize($content, $type, 'json');
        } catch (\Throwable) {
            return $this->json(
                ['error' => 'Invalid JSON payload.'],
                Response::HTTP_BAD_REQUEST,
            );
        }
    }

    private function validationErrorResponse(ConstraintViolationListInterface $violations): JsonResponse
    {
        $messages = [];
        foreach ($violations as $violation) {
            $messages[] = $violation->getMessage();
        }

        return $this->json(
            [
                'error' => $messages[0] ?? 'Validation failed.',
                'violations' => $messages,
            ],
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    private function patchHasChanges(PatchEventInput $input): bool
    {
        return $input->title !== null
            || $input->description !== null
            || $input->startsAt !== null
            || $input->endsAt !== null
            || $input->capacity !== null
            || $input->registrationDeadline !== null
            || $input->category !== null
            || $input->venue !== null;
    }
}