<?php

namespace App\Entity;

use App\Repository\GameRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: GameRepository::class)]
class Game
{
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_FINISHED = 'finished';
    public const STATUS_CANCELLED = 'cancelled';

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    #[Groups(['game:read', 'game:list'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'homeGames')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['game:read', 'game:list'])]
    private ?Team $homeTeam = null;

    #[ORM\ManyToOne(inversedBy: 'awayGames')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['game:read', 'game:list'])]
    private ?Team $awayTeam = null;

    #[ORM\ManyToOne(inversedBy: 'games')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['game:read'])]
    private ?Gym $gym = null;

    #[ORM\ManyToOne(inversedBy: 'games')]
    #[Groups(['game:read', 'game:list'])]
    private ?Competition $competition = null;

    /** @var Collection<int, TicketCategory> */
    #[ORM\OneToMany(mappedBy: 'game', targetEntity: TicketCategory::class, cascade: ['persist'], orphanRemoval: true)]
    #[Groups(['game:read'])]
    private Collection $ticketCategories;

    /** @var Collection<int, Reservation> */
    #[ORM\OneToMany(mappedBy: 'game', targetEntity: Reservation::class)]
    private Collection $reservations;

    #[ORM\Column]
    #[Groups(['game:read', 'game:list'])]
    private ?\DateTimeImmutable $playedAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['game:read', 'game:list'])]
    private ?int $homeScore = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['game:read', 'game:list'])]
    private ?int $awayScore = null;

    #[ORM\Column(length: 20)]
    #[Groups(['game:read', 'game:list'])]
    private string $status = self::STATUS_SCHEDULED;

    public function __construct()
    {
        $this->ticketCategories = new ArrayCollection();
        $this->reservations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHomeTeam(): ?Team
    {
        return $this->homeTeam;
    }

    public function setHomeTeam(?Team $homeTeam): static
    {
        $this->homeTeam = $homeTeam;

        return $this;
    }

    public function getAwayTeam(): ?Team
    {
        return $this->awayTeam;
    }

    public function setAwayTeam(?Team $awayTeam): static
    {
        $this->awayTeam = $awayTeam;

        return $this;
    }

    public function getGym(): ?Gym
    {
        return $this->gym;
    }

    public function setGym(?Gym $gym): static
    {
        $this->gym = $gym;

        return $this;
    }

    public function getCompetition(): ?Competition
    {
        return $this->competition;
    }

    public function setCompetition(?Competition $competition): static
    {
        $this->competition = $competition;

        return $this;
    }

    /** @return Collection<int, TicketCategory> */
    public function getTicketCategories(): Collection
    {
        return $this->ticketCategories;
    }

    public function addTicketCategory(TicketCategory $ticketCategory): static
    {
        if (!$this->ticketCategories->contains($ticketCategory)) {
            $this->ticketCategories->add($ticketCategory);
            $ticketCategory->setGame($this);
        }

        return $this;
    }

    public function removeTicketCategory(TicketCategory $ticketCategory): static
    {
        $this->ticketCategories->removeElement($ticketCategory);

        return $this;
    }

    /** @return Collection<int, Reservation> */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function addReservation(Reservation $reservation): static
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations->add($reservation);
            $reservation->setGame($this);
        }

        return $this;
    }

    public function removeReservation(Reservation $reservation): static
    {
        $this->reservations->removeElement($reservation);

        return $this;
    }

    public function getPlayedAt(): ?\DateTimeImmutable
    {
        return $this->playedAt;
    }

    public function setPlayedAt(\DateTimeImmutable $playedAt): static
    {
        $this->playedAt = $playedAt;

        return $this;
    }

    public function getHomeScore(): ?int
    {
        return $this->homeScore;
    }

    public function setHomeScore(?int $homeScore): static
    {
        $this->homeScore = $homeScore;

        return $this;
    }

    public function getAwayScore(): ?int
    {
        return $this->awayScore;
    }

    public function setAwayScore(?int $awayScore): static
    {
        $this->awayScore = $awayScore;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    /**
     * Jauge de salle : places restantes = capacité du gymnase − places réservées (hors annulées).
     * Calcul en mémoire pratique pour les tests unitaires ; en liste, préférer
     * ReservationRepository::countReservedSeats() pour éviter de charger toutes les réservations.
     */
    #[Groups(['game:read', 'game:list'])]
    public function getRemainingSeats(): int
    {
        $reserved = 0;
        foreach ($this->reservations as $reservation) {
            if ($reservation->getStatus() !== Reservation::STATUS_CANCELLED) {
                $reserved += $reservation->getQuantity();
            }
        }

        return max(0, ($this->gym?->getCapacity() ?? 0) - $reserved);
    }
}
