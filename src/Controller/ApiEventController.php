<?php

/**
 * Historique — module Symfony, partie 8 « REST manuel (avant API Platform) ».
 *
 * Ce contrôleur exposait GET /api/events, GET /api/events/{id} et
 * POST /api/events/{id}/registrations en réutilisant RegisterToEvent.
 *
 * Désactivé : les mêmes URLs sont gérées par API Platform (#[ApiResource] sur Event).
 * Pour le réactiver, décommenter la classe ci-dessous et retirer ou restreindre les routes API Platform en conflit.
 *
 * @see COURS-PAS-A-PAS-SYMFONY.md#partie-8--rest-manuel-avant-api-platform
 */

/*
namespace App\Controller;

use App\Application\RegisterToEvent;
use App\Entity\Event;
use App\Entity\User;
use App\Exception\AlreadyRegistered;
use App\Exception\EventRegistrationClosed;
use App\Repository\EventRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ApiEventController extends AbstractController
{
    public function __construct(
        private readonly EventRepository $events,
        private readonly RegisterToEvent $registerToEvent,
    ) {
    }

    #[Route('/api/events', name: 'api_event_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $limit = $request->query->getInt('limit', 20);
        $limit = max(1, min($limit, 100));

        return $this->json(
            $this->events->findUpcomingPublished($limit),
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
            // Doublon = conflit de ressource (409), pas une erreur de validation (422).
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
}
*/