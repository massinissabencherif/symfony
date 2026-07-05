<?php

namespace App\Controller\Api;

use App\Entity\Game;
use App\Repository\CompetitionRepository;
use App\Repository\GameRepository;
use App\Repository\TeamRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/v1')]
class GameApiController extends AbstractController
{
    #[Route('/games', name: 'api_games_list', methods: ['GET'])]
    public function list(
        Request $request,
        GameRepository $gameRepository,
        TeamRepository $teamRepository,
        CompetitionRepository $competitionRepository,
    ): JsonResponse {
        // ->getInt() plante sur une chaîne vide ou non numérique : on valide avant de caster.
        $teamRaw = $request->query->get('team');
        $competitionRaw = $request->query->get('competition');
        $team = ctype_digit((string) $teamRaw) ? $teamRepository->find((int) $teamRaw) : null;
        $competition = ctype_digit((string) $competitionRaw) ? $competitionRepository->find((int) $competitionRaw) : null;
        $city = $request->query->get('city');

        $games = $gameRepository->findUpcomingWithDetails($team, $competition, $city);

        return $this->json($games, 200, [], ['groups' => ['game:list']]);
    }

    #[Route('/games/{id}', name: 'api_games_show', methods: ['GET'])]
    public function show(Game $game): JsonResponse
    {
        return $this->json($game, 200, [], ['groups' => ['game:read']]);
    }
}
