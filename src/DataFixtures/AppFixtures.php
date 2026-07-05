<?php

namespace App\DataFixtures;

use App\Entity\Admin;
use App\Entity\Club;
use App\Entity\ClubManager;
use App\Entity\Competition;
use App\Entity\Fan;
use App\Entity\Game;
use App\Entity\Gym;
use App\Entity\Payment;
use App\Entity\Player;
use App\Entity\Reservation;
use App\Entity\Team;
use App\Entity\TicketCategory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private const TEAM_LABELS = ['Seniors M', 'Seniors F', 'U18', 'U15'];
    private const CLUB_SUFFIXES = ['Basket Club', 'BC', 'Étoile Sportive', 'AS', 'Élan', 'Union Sportive'];
    private const CATEGORIES = [
        ['label' => 'Plein tarif', 'price' => 8.0],
        ['label' => 'Tarif réduit', 'price' => 5.0],
        ['label' => 'Licencié', 'price' => 3.0],
        ['label' => '-12 ans', 'price' => 0.0],
    ];

    public function __construct(private UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $faker = \Faker\Factory::create('fr_FR');

        $admin = new Admin();
        $admin->setEmail('admin@hoopseat.fr')
            ->setFirstName('Alice')
            ->setLastName('Admin')
            ->setPassword($this->passwordHasher->hashPassword($admin, 'admin1234'))
            ->setRoles(['ROLE_ADMIN']);
        $manager->persist($admin);

        // --- Gymnases (100 à 400 places) ---
        $gyms = [];
        for ($i = 0; $i < 12; ++$i) {
            $gym = new Gym();
            $gym->setName('Gymnase ' . $faker->lastName())
                ->setAddress($faker->streetAddress())
                ->setCity($faker->city())
                ->setCapacity($faker->numberBetween(100, 400))
                ->setLat((float) $faker->latitude(41, 51))
                ->setLon((float) $faker->longitude(-4, 8));
            $manager->persist($gym);
            $gyms[] = $gym;
        }

        // --- Compétitions ---
        $competitions = [];
        foreach (['Championnat Départemental', 'Championnat Régional', 'Coupe de France Amateur'] as $name) {
            $competition = new Competition();
            $competition->setName($name)->setSeason('2025-2026');
            $manager->persist($competition);
            $competitions[] = $competition;
        }

        // --- Clubs, managers, équipes, joueurs ---
        /** @var Team[] $teams */
        $teams = [];
        for ($i = 0; $i < 15; ++$i) {
            $clubManager = new ClubManager();
            $clubManager->setEmail("manager$i@hoopseat.fr")
                ->setFirstName($faker->firstName())
                ->setLastName($faker->lastName())
                ->setPassword($this->passwordHasher->hashPassword($clubManager, 'manager1234'))
                ->setRoles(['ROLE_MANAGER'])
                ->setFfbbLicense((string) $faker->numberBetween(100000, 999999));
            $manager->persist($clubManager);

            $club = new Club();
            $club->setName($faker->city() . ' ' . $faker->randomElement(self::CLUB_SUFFIXES))
                ->setCity($faker->city())
                ->setValidated($faker->boolean(85))
                ->setManager($clubManager);
            $manager->persist($club);

            foreach (self::TEAM_LABELS as $label) {
                $team = new Team();
                $team->setName($label)->setClub($club);
                $manager->persist($team);
                $teams[] = $team;

                for ($p = 0; $p < $faker->numberBetween(8, 14); ++$p) {
                    $player = new Player();
                    $player->setFirstName($faker->firstName())
                        ->setLastName($faker->lastName())
                        ->setJerseyNumber($faker->numberBetween(0, 99))
                        ->setPosition($faker->randomElement(['Meneur', 'Arrière', 'Ailier', 'Ailier fort', 'Pivot']))
                        ->setTeam($team);
                    $manager->persist($player);
                }
            }

            // Engage 2 équipes du club dans des compétitions
            foreach ($faker->randomElements($teams, min(2, count($teams))) as $team) {
                $faker->randomElement($competitions)->addTeam($team);
            }
        }

        // --- Fans ---
        /** @var Fan[] $fans */
        $fans = [];
        for ($i = 0; $i < 60; ++$i) {
            $fan = new Fan();
            $fan->setEmail($i === 0 ? 'fan@hoopseat.fr' : "fan$i@hoopseat.fr")
                ->setFirstName($faker->firstName())
                ->setLastName($faker->lastName())
                ->setPassword($this->passwordHasher->hashPassword($fan, 'fan1234'))
                ->setRoles(['ROLE_USER']);

            foreach ($faker->randomElements($teams, $faker->numberBetween(1, 3)) as $team) {
                $fan->followTeam($team);
            }

            $manager->persist($fan);
            $fans[] = $fan;
        }

        // --- Matchs sur 3 mois (passés et à venir) + catégories de billets ---
        /** @var Game[] $games */
        $games = [];
        for ($i = 0; $i < 60; ++$i) {
            [$home, $away] = $faker->randomElements($teams, 2);
            $playedAt = \DateTimeImmutable::createFromMutable(
                $faker->dateTimeBetween('-1 month', '+2 months')
            );

            $game = new Game();
            $game->setHomeTeam($home)
                ->setAwayTeam($away)
                ->setGym($faker->randomElement($gyms))
                ->setCompetition($faker->randomElement($competitions))
                ->setPlayedAt($playedAt);

            if ($playedAt < new \DateTimeImmutable()) {
                $game->setStatus(Game::STATUS_FINISHED)
                    ->setHomeScore($faker->numberBetween(50, 100))
                    ->setAwayScore($faker->numberBetween(50, 100));
            }

            foreach (self::CATEGORIES as $cat) {
                $ticketCategory = new TicketCategory();
                $ticketCategory->setLabel($cat['label'])->setPrice($cat['price'])->setGame($game);
                $manager->persist($ticketCategory);
                $game->addTicketCategory($ticketCategory);
            }

            $manager->persist($game);
            $games[] = $game;
        }

        $manager->flush(); // nécessaire pour que getRemainingSeats() s'appuie sur des gymnases persistés

        // --- Réservations + paiements (respecte la jauge de chaque match) ---
        foreach ($games as $game) {
            $categories = $game->getTicketCategories();
            $nbReservations = $faker->numberBetween(3, 15);

            for ($r = 0; $r < $nbReservations; ++$r) {
                $remaining = $game->getRemainingSeats();
                if ($remaining < 1) {
                    break;
                }

                $quantity = $faker->numberBetween(1, min(4, $remaining));

                $reservation = new Reservation();
                $reservation->setFan($faker->randomElement($fans))
                    ->setGame($game)
                    ->setTicketCategory($faker->randomElement($categories->toArray()))
                    ->setQuantity($quantity)
                    ->setStatus($faker->boolean(90) ? Reservation::STATUS_CONFIRMED : Reservation::STATUS_CANCELLED);

                $manager->persist($reservation);
                $game->addReservation($reservation);

                if ($reservation->getStatus() === Reservation::STATUS_CONFIRMED && $reservation->getTotalPrice() > 0) {
                    $payment = new Payment();
                    $payment->setAmount($reservation->getTotalPrice())
                        ->setMethod($faker->randomElement([Payment::METHOD_CARD, Payment::METHOD_CASH]));
                    $reservation->addPayment($payment);
                    $manager->persist($payment);
                }
            }
        }

        $manager->flush();
    }
}
