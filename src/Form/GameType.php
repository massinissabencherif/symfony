<?php

namespace App\Form;

use App\Entity\Club;
use App\Entity\Competition;
use App\Entity\Game;
use App\Entity\Gym;
use App\Entity\Team;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class GameType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var Club $club */
        $club = $options['club'];

        $builder
            ->add('homeTeam', EntityType::class, [
                'class' => Team::class,
                'choices' => $club->getTeams(),
                'choice_label' => 'name',
                'label' => 'Équipe à domicile (votre club)',
            ])
            ->add('awayTeam', EntityType::class, [
                'class' => Team::class,
                'choice_label' => fn (Team $team) => sprintf('%s (%s)', $team->getName(), $team->getClub()->getName()),
                'label' => 'Équipe adverse',
            ])
            ->add('gym', EntityType::class, [
                'class' => Gym::class,
                'choice_label' => fn (Gym $gym) => sprintf('%s — %s', $gym->getName(), $gym->getCity()),
            ])
            ->add('competition', EntityType::class, [
                'class' => Competition::class,
                'choice_label' => 'name',
                'required' => false,
                'placeholder' => 'Match amical (hors compétition)',
            ])
            ->add('playedAt', DateTimeType::class, [
                'widget' => 'single_text',
                'label' => 'Date et heure du match',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Game::class]);
        $resolver->setRequired('club');
    }
}
