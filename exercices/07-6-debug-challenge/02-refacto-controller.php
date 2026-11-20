<?php

/**
 * EXERCICE 05 — proposition de refacto (controller mince).
 *
 * Identique à EventController::register() déjà en production.
 * Le métier est dans src/Application/RegisterToEvent.php.
 */

namespace Exercice\DebugChallenge;

use App\Application\RegisterToEvent;
use App\Entity\Event;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class RegisterRefactoController extends AbstractController
{
    #[Route('/events/{id}/register', name: 'app_event_register', methods: ['POST'])]
    public function register(Event $event, RegisterToEvent $registerToEvent): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        try {
            $registerToEvent($user, $event);
            $this->addFlash('success', 'Inscription confirmée.');
        } catch (\DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_event_show', [
            'slug' => $event->getSlug(),
        ]);
    }
}
