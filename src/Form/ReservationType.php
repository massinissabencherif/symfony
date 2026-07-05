<?php

namespace App\Form;

use App\Entity\Game;
use App\Entity\Reservation;
use App\Entity\TicketCategory;
use App\Repository\GameRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Le choix de la catégorie de billet dépend du match sélectionné (chaque match a ses propres
 * tarifs) : on la reconstruit dynamiquement via les Form Events plutôt qu'un choix statique.
 */
class ReservationType extends AbstractType
{
    public function __construct(private GameRepository $gameRepository)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('game', EntityType::class, [
                'class' => Game::class,
                'choice_label' => fn (Game $game) => sprintf(
                    '%s vs %s — %s',
                    $game->getHomeTeam()->getName(),
                    $game->getAwayTeam()->getName(),
                    $game->getPlayedAt()->format('d/m/Y H:i'),
                ),
                'query_builder' => fn (\App\Repository\GameRepository $repo) => $repo->createQueryBuilder('g')
                    ->where('g.playedAt > :now')
                    ->andWhere('g.status != :cancelled')
                    ->setParameter('now', new \DateTimeImmutable())
                    ->setParameter('cancelled', Game::STATUS_CANCELLED)
                    ->orderBy('g.playedAt', 'ASC'),
                // form.submit() (et non requestSubmit()) pour ignorer la validation HTML5 native :
                // les autres champs (catégorie, quantité) ne sont pas encore renseignés à ce stade.
                'attr' => ['onchange' => 'this.form.submit()'],
            ])
            ->add('quantity', IntegerType::class, [
                // Évite un TypeError sur Reservation::setQuantity(int) quand le formulaire est
                // soumis sans quantité (cas du rechargement automatique au changement de match).
                'empty_data' => '1',
                'attr' => ['min' => 1, 'max' => 6],
            ]);

        $formModifier = static function (FormInterface $form, ?Game $game): void {
            $categories = $game?->getTicketCategories() ?? [];
            $form->add('ticketCategory', EntityType::class, [
                'class' => TicketCategory::class,
                'choices' => $categories,
                'choice_label' => fn (TicketCategory $category) => sprintf('%s — %s €', $category->getLabel(), $category->getPrice()),
                'placeholder' => $game ? null : 'Choisissez d\'abord un match',
            ]);
        };

        // Affichage initial (édition d'une réservation existante, ou pré-sélection depuis le contrôleur)
        $builder->addEventListener(
            FormEvents::PRE_SET_DATA,
            static function (FormEvent $event) use ($formModifier): void {
                $formModifier($event->getForm(), $event->getData()?->getGame());
            }
        );

        // Quand l'utilisateur soumet le formulaire (dont le rechargement automatique au
        // changement de match) : à ce stade $event->getData() est le tableau brut soumis
        // (les ids), pas encore l'entité Reservation — il faut recharger le Game nous-mêmes.
        $builder->addEventListener(
            FormEvents::PRE_SUBMIT,
            function (FormEvent $event) use ($formModifier): void {
                $data = $event->getData();
                $gameId = is_array($data) ? ($data['game'] ?? null) : null;
                $game = (null !== $gameId && ctype_digit((string) $gameId))
                    ? $this->gameRepository->find((int) $gameId)
                    : null;

                $formModifier($event->getForm(), $game);
            }
        );
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reservation::class,
        ]);
    }
}
