<?php

namespace App\Twig;

use App\Entity\Game;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class AppExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('price', $this->formatPrice(...)),
            new TwigFilter('score', $this->formatScore(...)),
        ];
    }

    public function formatPrice(float $amount): string
    {
        return $amount == 0 ? 'Gratuit' : number_format($amount, 2, ',', ' ') . ' €';
    }

    public function formatScore(Game $game): string
    {
        if (null === $game->getHomeScore()) {
            return 'À venir — ' . $game->getPlayedAt()->format('d/m à H\hi');
        }

        return sprintf('%d – %d', $game->getHomeScore(), $game->getAwayScore());
    }
}
