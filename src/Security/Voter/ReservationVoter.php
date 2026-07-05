<?php

namespace App\Security\Voter;

use App\Entity\Fan;
use App\Entity\Reservation;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Un fan ne peut annuler que SES réservations, et seulement si le match n'a pas encore eu lieu.
 */
class ReservationVoter extends Voter
{
    public const CANCEL = 'RESERVATION_CANCEL';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::CANCEL === $attribute && $subject instanceof Reservation;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof Fan) {
            return false;
        }

        /** @var Reservation $reservation */
        $reservation = $subject;

        return $reservation->getFan() === $user
            && $reservation->getGame()->getPlayedAt() > new \DateTimeImmutable();
    }
}
