<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class OrganizerEventControllerTest extends WebTestCase
{
    public function testOrganizerAreaRedirectsAnonymousToLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/organizer/events');

        self::assertResponseRedirects('/login');
    }

}
