<?php

namespace App\Repository;

use App\Entity\Competition;
use App\Entity\Game;
use App\Entity\Team;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Game>
 */
class GameRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Game::class);
    }

    /**
     * Liste les prochains matchs avec toutes leurs relations hydratées en une seule requête
     * (anti N+1 : évite 1 requête par match pour homeTeam/awayTeam/gym/competition).
     *
     * @return Game[]
     */
    public function findUpcomingWithDetails(?Team $team = null, ?Competition $competition = null, ?string $city = null): array
    {
        $qb = $this->createQueryBuilder('g')
            ->addSelect('ht', 'at', 'gym', 'c')
            ->join('g.homeTeam', 'ht')
            ->join('g.awayTeam', 'at')
            ->join('g.gym', 'gym')
            ->leftJoin('g.competition', 'c')
            ->where('g.playedAt > :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('g.playedAt', 'ASC');

        if ($team) {
            $qb->andWhere('g.homeTeam = :team OR g.awayTeam = :team')
                ->setParameter('team', $team);
        }

        if ($competition) {
            $qb->andWhere('g.competition = :competition')
                ->setParameter('competition', $competition);
        }

        if ($city) {
            $qb->andWhere('gym.city = :city')
                ->setParameter('city', $city);
        }

        return $qb->getQuery()->getResult();
    }

    /** @return Game[] */
    public function findMostBookedGames(int $limit = 5): array
    {
        return $this->createQueryBuilder('g')
            ->addSelect('ht', 'at')
            ->join('g.homeTeam', 'ht')
            ->join('g.awayTeam', 'at')
            ->leftJoin('g.reservations', 'r')
            ->groupBy('g.id, ht.id, at.id')
            ->orderBy('COUNT(r.id)', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
