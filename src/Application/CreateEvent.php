<?php

namespace App\Application;

use App\Entity\Event;
use App\Entity\User;
use Symfony\Component\String\Slugger\AsciiSlugger;

final class CreateEvent
{
    public function __invoke(Event $event, User $organizer): Event
    {
        $event->setOrganizer($organizer);

        if ($event->getSlug() === '') {
            $event->setSlug(
                (new AsciiSlugger())->slug($event->getTitle())->lower()->toString()
            );
        }

        return $event;
    }
}