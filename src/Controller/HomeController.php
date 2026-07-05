<?php

namespace App\Controller;

use App\Repository\GameRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(GameRepository $gameRepository): Response
    {
        $upcomingGames = array_slice($gameRepository->findUpcomingWithDetails(), 0, 6);

        return $this->render('home/index.html.twig', [
            'upcomingGames' => $upcomingGames,
        ]);
    }
}
