<?php

namespace App\EventListener;

use App\Entity\Gym;
use App\Service\GeocodingService;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Doctrine\Persistence\Event\LifecycleEventArgs;

/**
 * Géocode automatiquement un gymnase (lat/lon) à sa création, pour afficher
 * une carte + itinéraire sur la page du match sans action manuelle du manager.
 */
#[AsEntityListener(event: Events::prePersist, method: 'prePersist', entity: Gym::class)]
class GymGeocodeListener
{
    public function __construct(private GeocodingService $geocodingService)
    {
    }

    public function prePersist(Gym $gym, LifecycleEventArgs $event): void
    {
        if (null !== $gym->getLat() && null !== $gym->getLon()) {
            return;
        }

        $coords = $this->geocodingService->geocode($gym->getAddress(), $gym->getCity());
        if ($coords) {
            $gym->setLat($coords['lat'])->setLon($coords['lon']);
        }
    }
}
