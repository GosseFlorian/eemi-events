<?php

namespace App\Controller;

use App\Application\CancelRegistration;
use App\Application\RegisterToEvent;
use App\Entity\Event;
use App\Entity\User;
use App\Repository\CategoryRepository;
use App\Repository\EventRepository;
use App\Repository\RegistrationRepository;
use App\Security\EventVoter;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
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
    public function index(Request $request, CategoryRepository $categories): Response
    {
        $categoryRaw = $request->query->getString('category');
        $categoryId = ctype_digit($categoryRaw) ? (int) $categoryRaw : null;
        $city = trim($request->query->getString('city'));
        $fromRaw = $request->query->getString('from');
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromRaw) === 1
            ? new \DateTimeImmutable($fromRaw)
            : null;

        $perPage = 5;
        $page = max(1, $request->query->getInt('page', 1));
        $cityFilter = $city !== '' ? $city : null;
        $total = $this->events->countUpcomingPublished($categoryId, $cityFilter, $from);
        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }

        return $this->render('event/index.html.twig', [
            'events' => $this->events->findUpcomingPublished(
                categoryId: $categoryId,
                city: $cityFilter,
                from: $from,
                page: $page,
                perPage: $perPage,
            ),
            'categories' => $categories->findBy([], ['name' => 'ASC']),
            'filters' => [
                'city' => $city,
                'category' => $categoryId,
                'from' => $fromRaw,
            ],
            'page' => $page,
            'totalPages' => $totalPages,
            'totalEvents' => $total,
            'perPage' => $perPage,
        ]);
    }

    #[Route('/events/{slug}', name: 'app_event_show', methods: ['GET'])]
    public function show(
        #[MapEntity(mapping: ['slug' => 'slug'])]
        Event $event
    ): Response {
        if ($event->getStatus() !== 'published' && !$this->isGranted(EventVoter::EDIT, $event)) {
            throw $this->createNotFoundException();
        }

        $user = $this->getUser();
        $registration = $user instanceof User
            ? $this->registrations->findFor($user, $event)
            : null;

        $confirmedCount = $this->registrations->countConfirmedFor($event);

        return $this->render('event/show.html.twig', [
            'event' => $event,
            'registration' => $registration,
            'remainingSpots' => max(0, $event->getCapacity() - $confirmedCount),
        ]);
    }

    #[Route('/events/{id}/register', name: 'app_event_register', methods: ['POST'])]
    public function register(Request $request, Event $event): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        if (!$this->isCsrfTokenValid('register'.$event->getId(), $request->request->get('_token'))) {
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
    public function cancel(Request $request, Event $event): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        if (!$this->isCsrfTokenValid('cancel'.$event->getId(), $request->request->get('_token'))) {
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
