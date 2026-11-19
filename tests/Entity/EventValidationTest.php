<?php

namespace App\Tests\Entity;

use App\Entity\Event;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class EventValidationTest extends KernelTestCase
{
    public function testRegistrationDeadlineAfterStartIsInvalid(): void
    {
        $event = $this->validEvent()
            ->setStartsAt(new \DateTimeImmutable('+10 days 18:00'))
            ->setEndsAt(new \DateTimeImmutable('+10 days 20:00'))
            ->setRegistrationDeadline(new \DateTimeImmutable('+11 days 18:00'));

        $violations = $this->validator()->validate($event);

        $messages = [];
        foreach ($violations as $violation) {
            if ($violation->getPropertyPath() === 'registrationDeadline') {
                $messages[] = $violation->getMessage();
            }
        }

        self::assertNotEmpty($messages);
        self::assertContains(
            'La date limite d\'inscription doit être avant le début.',
            $messages
        );
    }

    public function testRegistrationDeadlineBeforeStartIsValid(): void
    {
        $event = $this->validEvent()
            ->setStartsAt(new \DateTimeImmutable('+10 days 18:00'))
            ->setEndsAt(new \DateTimeImmutable('+10 days 20:00'))
            ->setRegistrationDeadline(new \DateTimeImmutable('+8 days 18:00'));

        $violations = $this->validator()->validate($event);

        $paths = [];
        foreach ($violations as $violation) {
            $paths[] = $violation->getPropertyPath();
        }

        self::assertNotContains('registrationDeadline', $paths);
    }

    private function validator(): ValidatorInterface
    {
        self::bootKernel();

        return static::getContainer()->get(ValidatorInterface::class);
    }

    private function validEvent(): Event
    {
        return (new Event())
            ->setTitle('Symfony Live')
            ->setDescription('Découvrir Symfony en pratique.')
            ->setCapacity(80);
    }
}
