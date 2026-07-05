<?php

namespace App\Controller;

use App\Entity\Fan;
use App\Entity\Reservation;
use App\Form\ReservationType;
use App\Repository\GameRepository;
use App\Service\MailService;
use App\Service\SeatAvailabilityPublisher;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/reservation')]
#[IsGranted('ROLE_USER')]
class ReservationController extends AbstractController
{
    #[Route('/nouvelle', name: 'app_reservation_new')]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        MailService $mailService,
        GameRepository $gameRepository,
        SeatAvailabilityPublisher $seatAvailabilityPublisher,
    ): Response {
        $reservation = new Reservation();

        // Pré-sélectionne le match quand on arrive depuis "Réserver mes places" sur la page
        // du match, pour que la liste des catégories de billets soit déjà à jour au chargement
        // (sinon il faut changer de match puis revenir dessus pour déclencher le rechargement JS).
        $gameId = $request->query->get('game');
        if (null !== $gameId && ctype_digit((string) $gameId)) {
            $preselectedGame = $gameRepository->find((int) $gameId);
            if ($preselectedGame) {
                $reservation->setGame($preselectedGame);
            }
        }

        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $game = $reservation->getGame();

            if ($reservation->getQuantity() > $game->getRemainingSeats()) {
                $this->addFlash('error', 'Il ne reste plus assez de places disponibles pour ce match.');

                return $this->redirectToRoute('app_game_show', ['id' => $game->getId()]);
            }

            /** @var Fan $fan */
            $fan = $this->getUser();
            $reservation->setFan($fan);

            $entityManager->persist($reservation);
            $entityManager->flush();

            $mailService->sendTicketEmail($reservation);
            $seatAvailabilityPublisher->publish($game);

            $this->addFlash('success', sprintf('Réservation confirmée ! Référence : %s. Billet envoyé par email.', $reservation->getReference()));

            return $this->redirectToRoute('app_fan_reservations');
        }

        return $this->render('reservation/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/annuler', name: 'app_reservation_cancel', methods: ['POST'])]
    public function cancel(
        Reservation $reservation,
        EntityManagerInterface $entityManager,
        SeatAvailabilityPublisher $seatAvailabilityPublisher,
    ): Response {
        $this->denyAccessUnlessGranted('RESERVATION_CANCEL', $reservation);

        $reservation->setStatus(Reservation::STATUS_CANCELLED);
        $entityManager->flush();

        $seatAvailabilityPublisher->publish($reservation->getGame());

        $this->addFlash('success', 'Votre réservation a bien été annulée.');

        return $this->redirectToRoute('app_fan_reservations');
    }
}
