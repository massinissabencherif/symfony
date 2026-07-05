<?php

namespace App\Service;

use App\Entity\Game;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;

/**
 * Pousse le nombre de places restantes d'un match en temps réel (Mercure) : le compteur affiché
 * sur la page du match se met à jour chez tous les visiteurs dès qu'une réservation est
 * créée ou annulée, sans qu'ils aient besoin de recharger la page.
 */
class SeatAvailabilityPublisher
{
    public function __construct(private HubInterface $hub)
    {
    }

    public static function topicFor(Game $game): string
    {
        return sprintf('https://hoopseat.fr/games/%d', $game->getId());
    }

    public function publish(Game $game): void
    {
        $update = new Update(
            self::topicFor($game),
            json_encode(['remainingSeats' => $game->getRemainingSeats()], JSON_THROW_ON_ERROR),
        );

        $this->hub->publish($update);
    }
}
