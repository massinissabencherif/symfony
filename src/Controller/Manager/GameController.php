<?php

namespace App\Controller\Manager;

use App\Entity\ClubManager;
use App\Entity\Game;
use App\Form\GameType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/manager/matchs')]
#[IsGranted('ROLE_MANAGER')]
class GameController extends AbstractController
{
    #[Route('', name: 'app_manager_game_index')]
    public function index(): Response
    {
        /** @var ClubManager $manager */
        $manager = $this->getUser();
        $games = [];
        foreach ($manager->getClubs() as $club) {
            foreach ($club->getTeams() as $team) {
                foreach ($team->getHomeGames() as $game) {
                    $games[$game->getId()] = $game;
                }
            }
        }

        return $this->render('manager/game/index.html.twig', [
            'games' => $games,
        ]);
    }

    #[Route('/nouveau', name: 'app_manager_game_new')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        /** @var ClubManager $manager */
        $manager = $this->getUser();
        $club = $manager->getClubs()->first() ?: null;
        if (!$club) {
            $this->addFlash('error', 'Vous devez gérer un club avant de créer un match.');

            return $this->redirectToRoute('app_manager_game_index');
        }

        $game = new Game();
        $form = $this->createForm(GameType::class, $game, ['club' => $club]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($game);
            $entityManager->flush();

            $this->addFlash('success', 'Match créé avec succès.');

            return $this->redirectToRoute('app_manager_game_index');
        }

        return $this->render('manager/game/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_manager_game_edit')]
    public function edit(Request $request, Game $game, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('GAME_EDIT', $game);

        $form = $this->createForm(GameType::class, $game, ['club' => $game->getHomeTeam()->getClub()]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Match mis à jour.');

            return $this->redirectToRoute('app_manager_game_index');
        }

        return $this->render('manager/game/edit.html.twig', [
            'form' => $form,
            'game' => $game,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_manager_game_delete', methods: ['POST'])]
    public function delete(Game $game, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('GAME_DELETE', $game);

        $entityManager->remove($game);
        $entityManager->flush();

        $this->addFlash('success', 'Match supprimé.');

        return $this->redirectToRoute('app_manager_game_index');
    }
}
