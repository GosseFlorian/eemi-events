<?php

/**
 * EXERCICE 05 — version POURRIE (slide 7.6).
 *
 * Copie du controller donné dans le cours.
 * Ce fichier n’est PAS chargé par Symfony (hors src/, pas de route réelle).
 * Ne pas le copier dans src/Controller/ : ça casserait app_event_register.
 *
 * La vraie inscription : EventController::register() + RegisterToEvent.
 */

namespace Exercice\DebugChallenge;

use App\Entity\Event;
use App\Entity\Registration;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class RegisterPourriController extends AbstractController
{
    #[Route('/events/{id}/register')]
    public function register(
        Event $event,
        EntityManagerInterface $em
    ): Response {
        if ($event->getRegistrations()->count() < $event->getCapacity()) {
            $registration = new Registration();
            $registration->setEvent($event);
            $registration->setUser($this->getUser());
            $em->persist($registration);
            $em->flush();
        }

        return $this->redirectToRoute('app_event_show', [
            'id' => $event->getId(),
        ]);
    }
}
