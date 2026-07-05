<?php

namespace App\Controller\Admin;

use App\Repository\ClubRepository;
use App\Repository\GameRepository;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private ClubRepository $clubRepository,
        private GameRepository $gameRepository,
    ) {
    }

    public function index(): Response
    {
        $pendingClubs = $this->clubRepository->findPendingValidation();
        $topGames = $this->gameRepository->findMostBookedGames(5);

        $fillRates = [];
        foreach ($this->gameRepository->findUpcomingWithDetails() as $game) {
            $capacity = $game->getGym()->getCapacity();
            if ($capacity > 0) {
                $fillRates[] = (($capacity - $game->getRemainingSeats()) / $capacity) * 100;
            }
        }
        $averageFillRate = $fillRates ? array_sum($fillRates) / count($fillRates) : 0;

        return $this->render('admin/dashboard.html.twig', [
            'pendingClubs' => $pendingClubs,
            'topGames' => $topGames,
            'averageFillRate' => $averageFillRate,
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('HoopSeat — Administration');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Statistiques', 'fa fa-chart-line');
        yield MenuItem::linkTo(ClubCrudController::class, 'Clubs', 'fa fa-shield-halved');
        yield MenuItem::linkTo(TeamCrudController::class, 'Équipes', 'fa fa-people-group');
        yield MenuItem::linkTo(GymCrudController::class, 'Gymnases', 'fa fa-building');
        yield MenuItem::linkTo(CompetitionCrudController::class, 'Compétitions', 'fa fa-trophy');
        yield MenuItem::linkTo(GameCrudController::class, 'Matchs', 'fa fa-basketball');
        yield MenuItem::linkToRoute('Retour au site', 'fa fa-arrow-left', 'app_home');
    }
}
