<?php

namespace App\Controller;

use App\Repository\EventRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class ApiEventController extends AbstractController
{
    public function __construct(
        private readonly EventRepository $events,
    ) {
    }

    #[Route('/api/events', name: 'api_event_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->json(
            $this->events->findUpcomingPublished(),
            context: ['groups' => ['event:read']],
        );
    }
}
