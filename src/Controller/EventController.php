<?php

namespace App\Controller;

use App\Application\CancelRegistration;
use App\Application\RegisterToEvent;
use App\Entity\Event;
use App\Entity\User;
use App\Repository\EventRepository;
use App\Repository\RegistrationRepository;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class EventController extends AbstractController
{
    public function __construct(
        private readonly EventRepository $events,
        private readonly RegistrationRepository $registrations,
        private readonly RegisterToEvent $registerToEvent,
        private readonly CancelRegistration $cancelRegistration,
    ) {
    }

    #[Route('/events', name: 'app_event_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('event/index.html.twig', [
            'events' => $this->events->findUpcomingPublished(),
        ]);
    }

    #[Route('/events/{slug}', name: 'app_event_show', methods: ['GET'])]
    public function show(
        #[MapEntity(mapping: ['slug' => 'slug'])]
        Event $event
    ): Response {
        $user = $this->getUser();
        $registration = $user instanceof User
            ? $this->registrations->findFor($user, $event)
            : null;

        return $this->render('event/show.html.twig', [
            'event' => $event,
            'registration' => $registration,
        ]);
    }

    #[Route('/events/{id}/register', name: 'app_event_register', methods: ['POST'])]
    public function register(Event $event): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        try {
            ($this->registerToEvent)($user, $event);
            $this->addFlash('success', 'Inscription confirmée.');
        } catch (\DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_event_show', [
            'slug' => $event->getSlug(),
        ]);
    }

    #[Route('/events/{id}/cancel', name: 'app_event_cancel', methods: ['POST'])]
    public function cancel(Event $event): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        try {
            ($this->cancelRegistration)($user, $event);
            $this->addFlash('success', 'Inscription annulée.');
        } catch (\DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_event_show', [
            'slug' => $event->getSlug(),
        ]);
    }
}
