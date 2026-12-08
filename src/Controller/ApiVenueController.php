<?php

namespace App\Controller;

use App\Entity\Venue;
use App\Repository\VenueRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ApiVenueController extends AbstractController
{
    #[Route('/api/venues', name: 'api_venue_index', methods: ['GET'])]
    public function index(VenueRepository $venues): JsonResponse
    {
        return $this->json(
            $venues->findBy([], ['name' => 'ASC']),
            Response::HTTP_OK,
            context: ['groups' => ['venue:read']],
        );
    }

    #[Route('/api/venues/{id}', name: 'api_venue_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Venue $venue): JsonResponse
    {
        return $this->json(
            $venue,
            Response::HTTP_OK,
            context: ['groups' => ['venue:read']],
        );
    }
}