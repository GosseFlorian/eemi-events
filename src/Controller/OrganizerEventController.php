<?php

namespace App\Controller;

use App\Application\CreateEvent;
use App\Application\PublishEvent;
use App\Entity\Event;
use App\Entity\User;
use App\Exception\EventNotPublishable;
use App\Form\EventType;
use App\Repository\EventRepository;
use App\Security\EventVoter;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class OrganizerEventController extends AbstractController
{
    public function __construct(
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route('/organizer/events', name: 'app_organizer_event_index', methods: ['GET'])]
    public function index(EventRepository $events): Response
    {
        $organizer = $this->getUser();
        if (!$organizer instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('organizer/event/index.html.twig', [
            'events' => $events->findByOrganizer($organizer),
        ]);
    }

    #[Route('/organizer/events/new', name: 'app_event_new')]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        CreateEvent $createEvent,
    ): Response {
        $organizer = $this->getUser();
        if (!$organizer instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $event = new Event();
        $form = $this->createForm(EventType::class, $event);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            ($createEvent)($event, $organizer);
            $entityManager->persist($event);
            $entityManager->flush();
            $this->addFlash('success', 'Événement créé.');

            return $this->redirectToRoute('app_event_show', [
                'slug' => $event->getSlug(),
            ]);
        }

        return $this->render('event/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/organizer/events/{id}/edit', name: 'app_event_edit')]
    public function edit(
        Request $request,
        Event $event,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted(EventVoter::EDIT, $event);

        $form = $this->createForm(EventType::class, $event);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Événement modifié.');

            return $this->redirectToRoute('app_event_show', [
                'slug' => $event->getSlug(),
            ]);
        }

        return $this->render('event/edit.html.twig', [
            'form' => $form,
            'event' => $event,
        ]);
    }

    #[Route('/organizer/events/{id}', name: 'app_event_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Event $event,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted(EventVoter::DELETE, $event);

        if (!$this->isCsrfTokenValid('delete'.$event->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $entityManager->remove($event);
        $entityManager->flush();
        $this->addFlash('success', 'Événement supprimé.');

        return $this->redirectToRoute('app_event_index');
    }

    #[Route('/organizer/events/{id}/publish', name: 'app_event_publish', methods: ['POST'])]
    public function publish(
        Request $request,
        Event $event,
        PublishEvent $publishEvent,
    ): Response {
        $this->denyAccessUnlessGranted(EventVoter::PUBLISH, $event);

        if (!$this->isCsrfTokenValid('publish'.$event->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        try {
            ($publishEvent)($event);
            $this->logger->info('Event published', ['eventId' => $event->getId()]);
            $this->addFlash('success', 'Événement publié.');
        } catch (EventNotPublishable $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_event_show', [
            'slug' => $event->getSlug(),
        ]);
    }
}
