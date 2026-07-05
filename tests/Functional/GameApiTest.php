<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class GameApiTest extends WebTestCase
{
    public function testGamesListReturnsJson(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/games');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $data = json_decode($client->getResponse()->getContent(), true);
        self::assertIsArray($data);

        if ($data !== []) {
            self::assertArrayHasKey('homeTeam', $data[0]);
            self::assertArrayHasKey('awayTeam', $data[0]);
            self::assertArrayHasKey('remainingSeats', $data[0]);
            self::assertArrayNotHasKey('gym', $data[0], 'The list group must not expose gym details (only game:read should).');
        }
    }

    public function testGameDetailExposesGymAndTicketCategories(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/games');
        $games = json_decode($client->getResponse()->getContent(), true);
        self::assertNotEmpty($games, 'Fixtures must contain at least one upcoming game.');

        $client->request('GET', '/api/v1/games/'.$games[0]['id']);
        self::assertResponseIsSuccessful();

        $game = json_decode($client->getResponse()->getContent(), true);
        self::assertArrayHasKey('gym', $game);
        self::assertArrayHasKey('ticketCategories', $game);
    }
}
