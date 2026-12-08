<?php

namespace App\Controller;

use App\Application\CancelRegistration;
use App\Application\RegisterToEvent;
use App\Dto\RegistrationView;
use App\Entity\Event;
use App\Entity\User;
use App\Exception\AlreadyRegistered;
use App\Exception\CancellationClosed;
use App\Exception\EventRegistrationClosed;
use App\Exception\NotYourRegistration;
use App\Repository\EventRepository;
use App\Repository\RegistrationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ApiEventController extends AbstractController
{
    public function __construct(
        private readonly EventRepository $events,
        private readonly RegistrationRepository $registrations,
        private readonly RegisterToEvent $registerToEvent,
        private readonly CancelRegistration $cancelRegistration,
    ) {
    }

    #[Route('/api/events', name: 'api_event_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $limit = $request->query->getInt('limit', 20);
        $limit = max(1, min($limit, 100));

        $categoryRaw = $request->query->getString('category');
        $categoryId = ctype_digit($categoryRaw) ? (int) $categoryRaw : null;
        $city = trim($request->query->getString('city'));
        $fromRaw = $request->query->getString('from');
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromRaw) === 1
            ? new \DateTimeImmutable($fromRaw)
            : null;

        return $this->json(
            $this->events->findUpcomingPublished(
                $limit,
                $categoryId,
                $city !== '' ? $city : null,
                $from,
            ),
            Response::HTTP_OK,
            context: ['groups' => ['event:read']],
        );
    }

    #[Route('/api/events/{id}', name: 'api_event_show', methods: ['GET'])]
    public function show(Event $event): JsonResponse
    {
        if ($event->getStatus() !== 'published') {
            return $this->json(
                ['error' => 'Not found.'],
                Response::HTTP_NOT_FOUND,
            );
        }

        return $this->json(
            $event,
            Response::HTTP_OK,
            context: ['groups' => ['event:read']],
        );
    }

    #[Route('/api/events/{id}/registrations', name: 'api_event_register', methods: ['POST'])]
    public function register(Event $event): JsonResponse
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
                [
                    'id' => $registration->getId(),
                    'status' => $registration->getStatus(),
                ],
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
}