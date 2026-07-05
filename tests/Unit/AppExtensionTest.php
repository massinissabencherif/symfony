<?php

namespace App\Tests\Unit;

use App\Entity\Game;
use App\Entity\Gym;
use App\Twig\AppExtension;
use PHPUnit\Framework\TestCase;

class AppExtensionTest extends TestCase
{
    public function testFormatPriceForFreeTicket(): void
    {
        $extension = new AppExtension();

        $this->assertSame('Gratuit', $extension->formatPrice(0.0));
    }

    public function testFormatPriceForPaidTicket(): void
    {
        $extension = new AppExtension();

        $this->assertSame('5,00 €', $extension->formatPrice(5.0));
    }

    public function testFormatScoreBeforeGameIsPlayed(): void
    {
        $extension = new AppExtension();
        $gym = (new Gym())->setName('Gymnase')->setAddress('1 rue')->setCity('Testville')->setCapacity(100);
        $game = (new Game())->setGym($gym)->setPlayedAt(new \DateTimeImmutable('2030-01-01 18:00'));

        $this->assertStringContainsString('À venir', $extension->formatScore($game));
    }

    public function testFormatScoreAfterGameIsPlayed(): void
    {
        $extension = new AppExtension();
        $gym = (new Gym())->setName('Gymnase')->setAddress('1 rue')->setCity('Testville')->setCapacity(100);
        $game = (new Game())->setGym($gym)->setPlayedAt(new \DateTimeImmutable('2020-01-01 18:00'))
            ->setHomeScore(78)->setAwayScore(65);

        $this->assertSame('78 – 65', $extension->formatScore($game));
    }
}
