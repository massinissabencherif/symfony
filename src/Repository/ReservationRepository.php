<?php

namespace App\Repository;

use App\Entity\Game;
use App\Entity\Reservation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /**
     * Calcul performant des places déjà réservées pour un match (une seule requête d'agrégation),
     * à préférer à Game::getRemainingSeats() dès qu'on affiche une liste de matchs.
     */
    public function countReservedSeats(Game $game): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COALESCE(SUM(r.quantity), 0)')
            ->where('r.game = :game')
            ->andWhere('r.status != :cancelled')
            ->setParameter('game', $game)
            ->setParameter('cancelled', Reservation::STATUS_CANCELLED)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /** @return Reservation[] */
    public function findUpcomingForFan(int $fanId): array
    {
        return $this->createQueryBuilder('r')
            ->addSelect('g', 'ht', 'at', 'tc')
            ->join('r.game', 'g')
            ->join('g.homeTeam', 'ht')
            ->join('g.awayTeam', 'at')
            ->join('r.ticketCategory', 'tc')
            ->where('r.fan = :fanId')
            ->andWhere('g.playedAt > :now')
            ->setParameter('fanId', $fanId)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('g.playedAt', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
