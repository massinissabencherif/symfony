<?php

namespace App\Tests\Functional;

use App\Entity\Fan;
use App\Entity\Game;
use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ReservationGaugeTest extends WebTestCase
{
    public function testReservationIsRefusedWhenExceedingRemainingSeats(): void
    {
        $client = static::createClient();
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $fan = $em->getRepository(Fan::class)->findOneBy(['email' => 'fan@hoopseat.fr']);
        self::assertNotNull($fan);

        $game = $em->getRepository(Game::class)->createQueryBuilder('g')
            ->where('g.playedAt > :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
        self::assertNotNull($game, 'Fixtures must contain at least one upcoming game.');

        $ticketCategory = $game->getTicketCategories()->first();
        $tooMany = $game->getRemainingSeats() + 1;

        $reservationCountBefore = (int) $em->getRepository(Reservation::class)->count([]);

        $client->loginUser($fan);
        $crawler = $client->request('GET', '/reservation/nouvelle');
        $token = $crawler->filter('input[name="reservation[_token]"]')->attr('value');

        $client->request('POST', '/reservation/nouvelle', [
            'reservation' => [
                'game' => $game->getId(),
                'ticketCategory' => $ticketCategory->getId(),
                'quantity' => $tooMany,
                '_token' => $token,
            ],
        ]);

        self::assertResponseRedirects(sprintf('/matchs/%d', $game->getId()));

        $reservationCountAfter = (int) $em->getRepository(Reservation::class)->count([]);
        self::assertSame($reservationCountBefore, $reservationCountAfter, 'No reservation should be created when exceeding the gym capacity.');
    }
}
