<?php

namespace App\Entity;

use App\Repository\FanRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FanRepository::class)]
class Fan extends User
{
    /** @var Collection<int, Team> Équipes suivies — ManyToMany n°1 */
    #[ORM\ManyToMany(targetEntity: Team::class, inversedBy: 'followers')]
    #[ORM\JoinTable(name: 'fan_team')]
    private Collection $followedTeams;

    /** @var Collection<int, Reservation> */
    #[ORM\OneToMany(mappedBy: 'fan', targetEntity: Reservation::class, orphanRemoval: true)]
    private Collection $reservations;

    public function __construct()
    {
        parent::__construct();
        $this->followedTeams = new ArrayCollection();
        $this->reservations = new ArrayCollection();
    }

    /** @return Collection<int, Team> */
    public function getFollowedTeams(): Collection
    {
        return $this->followedTeams;
    }

    public function followTeam(Team $team): static
    {
        if (!$this->followedTeams->contains($team)) {
            $this->followedTeams->add($team);
        }

        return $this;
    }

    public function unfollowTeam(Team $team): static
    {
        $this->followedTeams->removeElement($team);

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
            $reservation->setFan($this);
        }

        return $this;
    }

    public function removeReservation(Reservation $reservation): static
    {
        $this->reservations->removeElement($reservation);

        return $this;
    }
}
