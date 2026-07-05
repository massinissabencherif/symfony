<?php

namespace App\Controller;

use App\Entity\Fan;
use App\Repository\ReservationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/mon-compte')]
#[IsGranted('ROLE_USER')]
class FanController extends AbstractController
{
    #[Route('', name: 'app_fan_profile')]
    public function profile(): Response
    {
        return $this->render('fan/profile.html.twig');
    }

    #[Route('/reservations', name: 'app_fan_reservations')]
    public function reservations(ReservationRepository $reservationRepository): Response
    {
        /** @var Fan $fan */
        $fan = $this->getUser();

        return $this->render('fan/reservations.html.twig', [
            'reservations' => $reservationRepository->findUpcomingForFan($fan->getId()),
        ]);
    }

    #[Route('/equipes', name: 'app_fan_teams')]
    public function teams(): Response
    {
        /** @var Fan $fan */
        $fan = $this->getUser();

        return $this->render('fan/teams.html.twig', [
            'teams' => $fan->getFollowedTeams(),
        ]);
    }
}
