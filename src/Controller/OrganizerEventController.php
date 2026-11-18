<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class OrganizerEventController extends AbstractController
{
    #[Route('/organizer/events', name: 'app_organizer_event_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('organizer/event/index.html.twig');
    }
}
