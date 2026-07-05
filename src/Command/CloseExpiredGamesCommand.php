<?php

namespace App\Command;

use App\Entity\Game;
use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:games:close-expired',
    description: 'Passe les matchs passés en statut "terminé" et libère les réservations non payées',
)]
class CloseExpiredGamesCommand extends Command
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $games = $this->entityManager->getRepository(Game::class)->createQueryBuilder('g')
            ->where('g.playedAt < :now')
            ->andWhere('g.status = :scheduled')
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('scheduled', Game::STATUS_SCHEDULED)
            ->getQuery()
            ->getResult();

        $releasedReservations = 0;
        foreach ($games as $game) {
            $game->setStatus(Game::STATUS_FINISHED);

            foreach ($game->getReservations() as $reservation) {
                if ($reservation->getStatus() === Reservation::STATUS_CONFIRMED && $reservation->getPayments()->isEmpty()) {
                    $reservation->setStatus(Reservation::STATUS_CANCELLED);
                    ++$releasedReservations;
                }
            }
        }

        $this->entityManager->flush();

        $io->success(sprintf(
            '%d match(s) clôturé(s), %d réservation(s) non payée(s) libérée(s).',
            count($games),
            $releasedReservations,
        ));

        return Command::SUCCESS;
    }
}
