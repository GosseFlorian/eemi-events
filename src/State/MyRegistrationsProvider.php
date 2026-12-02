<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\RegistrationView;
use App\Entity\Registration;
use App\Entity\User;
use App\Repository\RegistrationRepository;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * @implements ProviderInterface<RegistrationView>
 */
final class MyRegistrationsProvider implements ProviderInterface
{
    public function __construct(
        private Security $security,
        private RegistrationRepository $registrations,
    ) {
    }

    public function provide(
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): array {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return [];
        }

        return array_map(
            static fn (Registration $registration): RegistrationView => RegistrationView::fromEntity($registration),
            $this->registrations->findForUser($user),
        );
    }
}