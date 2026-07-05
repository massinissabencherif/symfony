<?php

namespace App\Service;

use App\Entity\Fan;
use App\Entity\Game;
use App\Entity\Reservation;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

/**
 * Centralise les emails transactionnels de HoopSeat (bienvenue, billet, alerte match).
 */
class MailService
{
    public function __construct(
        private MailerInterface $mailer,
        private string $fromAddress = 'noreply@hoopseat.fr',
        private string $fromName = 'HoopSeat',
    ) {
    }

    public function sendWelcomeEmail(Fan $fan): void
    {
        $email = (new TemplatedEmail())
            ->from(new Address($this->fromAddress, $this->fromName))
            ->to($fan->getEmail())
            ->subject('Bienvenue sur HoopSeat !')
            ->htmlTemplate('emails/welcome.html.twig')
            ->context(['fan' => $fan]);

        $this->mailer->send($email);
    }

    public function sendTicketEmail(Reservation $reservation): void
    {
        $game = $reservation->getGame();

        $email = (new TemplatedEmail())
            ->from(new Address($this->fromAddress, $this->fromName))
            ->to($reservation->getFan()->getEmail())
            ->subject(sprintf(
                'Vos places pour %s vs %s',
                $game->getHomeTeam()->getName(),
                $game->getAwayTeam()->getName(),
            ))
            ->htmlTemplate('emails/ticket.html.twig')
            ->context(['reservation' => $reservation]);

        $this->mailer->send($email);
    }

    public function sendNewGameAlert(Fan $fan, Game $game): void
    {
        $email = (new TemplatedEmail())
            ->from(new Address($this->fromAddress, $this->fromName))
            ->to($fan->getEmail())
            ->subject(sprintf('Nouveau match : %s vs %s', $game->getHomeTeam()->getName(), $game->getAwayTeam()->getName()))
            ->htmlTemplate('emails/new_game_alert.html.twig')
            ->context(['fan' => $fan, 'game' => $game]);

        $this->mailer->send($email);
    }
}
