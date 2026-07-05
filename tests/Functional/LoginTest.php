<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class LoginTest extends WebTestCase
{
    public function testFanCanLogIn(): void
    {
        $client = static::createClient();
        $client->request('GET', '/login');
        self::assertResponseIsSuccessful();

        $client->submitForm('Se connecter', [
            'email' => 'fan@hoopseat.fr',
            'password' => 'fan1234',
        ]);

        self::assertResponseRedirects('/');
        $client->followRedirect();
        self::assertSelectorTextContains('nav', 'Déconnexion');
    }

    public function testLoginFailsWithWrongPassword(): void
    {
        $client = static::createClient();
        $client->request('GET', '/login');

        $client->submitForm('Se connecter', [
            'email' => 'fan@hoopseat.fr',
            'password' => 'wrong-password',
        ]);

        self::assertResponseRedirects('/login');
        $client->followRedirect();
        self::assertSelectorExists('.flash.error');
    }

    public function testAnonymousUserIsRedirectedFromReservation(): void
    {
        $client = static::createClient();
        $client->request('GET', '/reservation/nouvelle');

        self::assertResponseRedirects('/login');
    }
}
