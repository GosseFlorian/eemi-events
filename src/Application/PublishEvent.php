<?php

namespace App\Application;

use App\Entity\Event;
use App\Exception\EventNotPublishable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class PublishEvent
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ValidatorInterface $validator,
    ) {
    }

    public function __invoke(Event $event): Event
    {
        if ($event->isPast()) {
            throw new EventNotPublishable(
                'Un événement passé ne peut pas être publié.'
            );
        }

        $violations = $this->validator->validate($event);
        if ($violations->count() > 0) {
            throw new EventNotPublishable(
                (string) $violations->get(0)->getMessage()
            );
        }

        $event->setStatus('published');
        $this->entityManager->flush();

        return $event;
    }
}