<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class EventController extends AbstractController
{
    #[Route('/events', name: 'app_event_index', methods: ['GET'])]
    public function index(): Response
    {
        // Faux événements le temps d'apprendre Twig (Doctrine viendra en partie 3)
        $events = [
            ['title' => 'Symfony Live', 'slug' => 'symfony-live'],
            ['title' => 'PHP Meetup', 'slug' => 'php-meetup'],
        ];

        return $this->render('event/index.html.twig', [
            'events' => $events,
        ]);
    }

    #[Route('/events/{slug}', name: 'app_event_show', methods: ['GET'])]
    public function show(string $slug): Response
    {
        return $this->render('event/show.html.twig', [
            'slug' => $slug,
        ]);
    }
}
