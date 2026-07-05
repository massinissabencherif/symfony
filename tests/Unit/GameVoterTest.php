<?php

namespace App\Tests\Unit;

use App\Entity\Club;
use App\Entity\ClubManager;
use App\Entity\Game;
use App\Entity\Gym;
use App\Entity\Team;
use App\Security\Voter\GameVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class GameVoterTest extends TestCase
{
    private function createGame(ClubManager $owner): Game
    {
        $club = (new Club())->setName('Club Test')->setCity('Testville')->setManager($owner);
        $team = (new Team())->setName('Seniors M')->setClub($club);
        $gym = (new Gym())->setName('Gymnase')->setAddress('1 rue')->setCity('Testville')->setCapacity(100);

        return (new Game())->setHomeTeam($team)->setAwayTeam($team)->setGym($gym);
    }

    private function tokenFor(?ClubManager $user): TokenInterface
    {
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        return $token;
    }

    public function testManagerCanEditOwnGame(): void
    {
        $owner = new ClubManager();
        $game = $this->createGame($owner);

        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(false);

        $voter = new GameVoter($security);

        $this->assertSame(
            VoterInterface::ACCESS_GRANTED,
            $voter->vote($this->tokenFor($owner), $game, [GameVoter::EDIT])
        );
    }

    public function testManagerCannotEditAnotherClubsGame(): void
    {
        $owner = new ClubManager();
        $someoneElse = new ClubManager();
        $game = $this->createGame($owner);

        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(false);

        $voter = new GameVoter($security);

        $this->assertSame(
            VoterInterface::ACCESS_DENIED,
            $voter->vote($this->tokenFor($someoneElse), $game, [GameVoter::EDIT])
        );
    }

    public function testAdminCanEditAnyGame(): void
    {
        $owner = new ClubManager();
        $game = $this->createGame($owner);

        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(true);

        $voter = new GameVoter($security);

        $this->assertSame(
            VoterInterface::ACCESS_GRANTED,
            $voter->vote($this->tokenFor(new ClubManager()), $game, [GameVoter::EDIT])
        );
    }

    public function testDeleteIsDeniedWhenGameHasReservations(): void
    {
        $owner = new ClubManager();
        $game = $this->createGame($owner);
        $game->addReservation(new \App\Entity\Reservation());

        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn(false);

        $voter = new GameVoter($security);

        $this->assertSame(
            VoterInterface::ACCESS_DENIED,
            $voter->vote($this->tokenFor($owner), $game, [GameVoter::DELETE])
        );
    }
}
