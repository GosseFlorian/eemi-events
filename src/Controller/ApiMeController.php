<?php

namespace App\Controller;

use App\Dto\RegistrationView;
use App\Entity\Registration;
use App\Entity\User;
use App\Repository\RegistrationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class ApiMeController extends AbstractController
{
    #[Route('/api/me/registrations', name: 'api_me_registrations', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function registrations(RegistrationRepository $registrations): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(
                ['error' => 'Authentication required.'],
                Response::HTTP_UNAUTHORIZED,
            );
        }

        $items = array_map(
            static fn (Registration $registration): array => RegistrationView::fromEntity($registration)->toArray(),
            $registrations->findForUser($user),
        );

        return $this->json($items, Response::HTTP_OK);
    }
}