<?php

namespace App\Tests\Functional;

use App\Entity\ClubManager;
use App\Entity\Game;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ManagerAccessTest extends WebTestCase
{
    public function testManagerCannotEditAnotherClubsGame(): void
    {
        $client = static::createClient();
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $managers = $em->getRepository(ClubManager::class)->findAll();
        $games = $em->getRepository(Game::class)->findAll();

        $manager = null;
        $foreignGame = null;
        foreach ($managers as $candidate) {
            $ownedClubIds = array_map(static fn ($club) => $club->getId(), $candidate->getClubs()->toArray());
            foreach ($games as $game) {
                if (!in_array($game->getHomeTeam()->getClub()->getId(), $ownedClubIds, true)) {
                    $manager = $candidate;
                    $foreignGame = $game;
                    break 2;
                }
            }
        }

        self::assertNotNull($manager, 'Fixtures must contain at least one manager and one game they do not own.');

        $client->loginUser($manager);
        $client->request('GET', sprintf('/manager/matchs/%d/modifier', $foreignGame->getId()));

        self::assertResponseStatusCodeSame(403);
    }

    public function testManagerCanEditOwnGame(): void
    {
        $client = static::createClient();
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $game = $em->getRepository(Game::class)->createQueryBuilder('g')->setMaxResults(1)->getQuery()->getOneOrNullResult();
        self::assertNotNull($game);

        $owner = $game->getHomeTeam()->getClub()->getManager();

        $client->loginUser($owner);
        $client->request('GET', sprintf('/manager/matchs/%d/modifier', $game->getId()));

        self::assertResponseIsSuccessful();
    }
}
