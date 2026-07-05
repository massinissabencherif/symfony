<?php

namespace App\Tests\Unit;

use App\Entity\Game;
use App\Entity\Gym;
use App\Entity\Reservation;
use App\Entity\TicketCategory;
use PHPUnit\Framework\TestCase;

class GameTest extends TestCase
{
    public function testRemainingSeatsDecreasesWithReservations(): void
    {
        $gym = (new Gym())->setName('Gymnase Test')->setAddress('1 rue du Test')->setCity('Testville')->setCapacity(200);
        $game = (new Game())->setGym($gym);

        $confirmed = (new Reservation())->setQuantity(4)->setStatus(Reservation::STATUS_CONFIRMED);
        $cancelled = (new Reservation())->setQuantity(2)->setStatus(Reservation::STATUS_CANCELLED);

        $game->addReservation($confirmed);
        $game->addReservation($cancelled);

        $this->assertSame(196, $game->getRemainingSeats()); // l'annulée ne compte pas
    }

    public function testRemainingSeatsNeverGoesBelowZero(): void
    {
        $gym = (new Gym())->setName('Petit gymnase')->setAddress('2 rue du Test')->setCity('Testville')->setCapacity(5);
        $game = (new Game())->setGym($gym);

        $game->addReservation((new Reservation())->setQuantity(10)->setStatus(Reservation::STATUS_CONFIRMED));

        $this->assertSame(0, $game->getRemainingSeats());
    }

    public function testReservationTotalPrice(): void
    {
        $ticketCategory = (new TicketCategory())->setLabel('Plein tarif')->setPrice(5.0);
        $reservation = (new Reservation())->setTicketCategory($ticketCategory)->setQuantity(3);

        $this->assertSame(15.0, $reservation->getTotalPrice());
    }

    public function testFreeTicketCategoryGivesZeroTotal(): void
    {
        $ticketCategory = (new TicketCategory())->setLabel('-12 ans')->setPrice(0.0);
        $reservation = (new Reservation())->setTicketCategory($ticketCategory)->setQuantity(4);

        $this->assertSame(0.0, $reservation->getTotalPrice());
    }
}
