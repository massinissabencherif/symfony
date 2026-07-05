<?php

namespace App\Tests\Functional;

use App\Entity\Fan;
use App\Entity\Game;
use App\Entity\Gym;
use App\Entity\Reservation;
use App\Entity\TicketCategory;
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

        // Petite salle dédiée (2 places) pour tester la jauge indépendamment des données
        // aléatoires des fixtures, tout en restant dans la limite [1,6] billets/réservation.
        $existingGame = $em->getRepository(Game::class)->createQueryBuilder('g')
            ->where('g.playedAt > :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
        self::assertNotNull($existingGame, 'Fixtures must contain at least one upcoming game.');

        $gym = (new Gym())->setName('Micro-gymnase de test')->setAddress('1 rue du Test')->setCity('Testville')->setCapacity(2);
        $game = (new Game())
            ->setHomeTeam($existingGame->getHomeTeam())
            ->setAwayTeam($existingGame->getAwayTeam())
            ->setGym($gym)
            ->setPlayedAt(new \DateTimeImmutable('+1 month'));
        $ticketCategory = (new TicketCategory())->setLabel('Plein tarif')->setPrice(5.0)->setGame($game);
        $game->addTicketCategory($ticketCategory);

        $em->persist($gym);
        $em->persist($game);
        $em->persist($ticketCategory);
        $em->flush();

        $tooMany = $game->getRemainingSeats() + 1; // 3 places demandées pour une salle de 2, reste dans [1,6]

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
