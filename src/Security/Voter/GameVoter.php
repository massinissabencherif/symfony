<?php

namespace App\Security\Voter;

use App\Entity\ClubManager;
use App\Entity\Game;
use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Un manager ne peut modifier que les matchs de SON club, et ne peut en supprimer
 * un que s'il n'a aucune réservation. L'admin peut tout faire.
 */
class GameVoter extends Voter
{
    public const EDIT = 'GAME_EDIT';
    public const DELETE = 'GAME_DELETE';

    public function __construct(private Security $security)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::EDIT, self::DELETE], true) && $subject instanceof Game;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        if ($this->security->isGranted('ROLE_ADMIN')) {
            return true;
        }

        if (!$user instanceof ClubManager) {
            return false;
        }

        /** @var Game $game */
        $game = $subject;
        $isOwner = $game->getHomeTeam()->getClub()->getManager() === $user;

        return match ($attribute) {
            self::EDIT => $isOwner,
            self::DELETE => $isOwner && $game->getReservations()->isEmpty(),
            default => false,
        };
    }
}
