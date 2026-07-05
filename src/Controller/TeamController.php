<?php

namespace App\Controller;

use App\Entity\Fan;
use App\Entity\Team;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class TeamController extends AbstractController
{
    #[Route('/equipes/{id}', name: 'app_team_show')]
    public function show(Team $team): Response
    {
        return $this->render('team/show.html.twig', [
            'team' => $team,
        ]);
    }

    #[Route('/equipes/{id}/suivre', name: 'app_team_follow', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function follow(Team $team, EntityManagerInterface $entityManager): Response
    {
        /** @var Fan $fan */
        $fan = $this->getUser();
        $fan->followTeam($team);
        $entityManager->flush();

        $this->addFlash('success', sprintf('Vous suivez désormais %s.', $team->getName()));

        return $this->redirectToRoute('app_team_show', ['id' => $team->getId()]);
    }

    #[Route('/equipes/{id}/ne-plus-suivre', name: 'app_team_unfollow', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function unfollow(Team $team, EntityManagerInterface $entityManager): Response
    {
        /** @var Fan $fan */
        $fan = $this->getUser();
        $fan->unfollowTeam($team);
        $entityManager->flush();

        $this->addFlash('success', sprintf('Vous ne suivez plus %s.', $team->getName()));

        return $this->redirectToRoute('app_team_show', ['id' => $team->getId()]);
    }
}
