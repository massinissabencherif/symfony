<?php

namespace App\Controller;

use App\Entity\Game;
use App\Repository\CompetitionRepository;
use App\Repository\GameRepository;
use App\Repository\TeamRepository;
use App\Service\GeocodingService;
use App\Service\SeatAvailabilityPublisher;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class GameController extends AbstractController
{
    #[Route('/matchs', name: 'app_game_index')]
    public function index(
        Request $request,
        GameRepository $gameRepository,
        TeamRepository $teamRepository,
        CompetitionRepository $competitionRepository,
    ): Response {
        // ->getInt() plante sur une chaîne vide (cas du placeholder "Toutes les équipes" des
        // filtres) : on lit la valeur brute et on ne la caste que si elle ressemble à un id.
        $teamRaw = $request->query->get('team');
        $competitionRaw = $request->query->get('competition');
        $teamId = ctype_digit((string) $teamRaw) ? (int) $teamRaw : null;
        $competitionId = ctype_digit((string) $competitionRaw) ? (int) $competitionRaw : null;
        $city = $request->query->get('city') ?: null;

        $team = $teamId ? $teamRepository->find($teamId) : null;
        $competition = $competitionId ? $competitionRepository->find($competitionId) : null;

        $games = $gameRepository->findUpcomingWithDetails($team, $competition, $city);

        return $this->render('game/index.html.twig', [
            'games' => $games,
            'teams' => $teamRepository->findAll(),
            'competitions' => $competitionRepository->findAll(),
            'selectedTeam' => $team,
            'selectedCompetition' => $competition,
            'selectedCity' => $city,
        ]);
    }

    #[Route('/matchs/{id}', name: 'app_game_show')]
    public function show(Game $game, GeocodingService $geocodingService): Response
    {
        $weather = null;
        if ($game->getGym()->getLat() && $game->getGym()->getLon()) {
            $weather = $geocodingService->weatherForGame(
                $game->getGym()->getLat(),
                $game->getGym()->getLon(),
                $game->getPlayedAt(),
            );
        }

        return $this->render('game/show.html.twig', [
            'game' => $game,
            'weather' => $weather,
            'mercureTopic' => SeatAvailabilityPublisher::topicFor($game),
        ]);
    }
}
