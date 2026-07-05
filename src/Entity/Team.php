<?php

namespace App\Entity;

use App\Repository\TeamRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: TeamRepository::class)]
class Team
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    #[Groups(['game:read', 'game:list'])]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Groups(['game:read', 'game:list'])]
    private ?string $name = null;

    #[ORM\ManyToOne(inversedBy: 'teams')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Club $club = null;

    /** @var Collection<int, Player> */
    #[ORM\OneToMany(mappedBy: 'team', targetEntity: Player::class, orphanRemoval: true)]
    private Collection $players;

    /** @var Collection<int, Game> */
    #[ORM\OneToMany(mappedBy: 'homeTeam', targetEntity: Game::class)]
    private Collection $homeGames;

    /** @var Collection<int, Game> */
    #[ORM\OneToMany(mappedBy: 'awayTeam', targetEntity: Game::class)]
    private Collection $awayGames;

    /** @var Collection<int, Fan> Fans suivant cette équipe — inverse ManyToMany n°1 */
    #[ORM\ManyToMany(targetEntity: Fan::class, mappedBy: 'followedTeams')]
    private Collection $followers;

    /** @var Collection<int, Competition> Compétitions où l'équipe est engagée — inverse ManyToMany n°2 */
    #[ORM\ManyToMany(targetEntity: Competition::class, mappedBy: 'teams')]
    private Collection $competitions;

    public function __construct()
    {
        $this->players = new ArrayCollection();
        $this->homeGames = new ArrayCollection();
        $this->awayGames = new ArrayCollection();
        $this->followers = new ArrayCollection();
        $this->competitions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getClub(): ?Club
    {
        return $this->club;
    }

    public function setClub(?Club $club): static
    {
        $this->club = $club;

        return $this;
    }

    /** @return Collection<int, Player> */
    public function getPlayers(): Collection
    {
        return $this->players;
    }

    public function addPlayer(Player $player): static
    {
        if (!$this->players->contains($player)) {
            $this->players->add($player);
            $player->setTeam($this);
        }

        return $this;
    }

    public function removePlayer(Player $player): static
    {
        $this->players->removeElement($player);

        return $this;
    }

    /** @return Collection<int, Game> */
    public function getHomeGames(): Collection
    {
        return $this->homeGames;
    }

    /** @return Collection<int, Game> */
    public function getAwayGames(): Collection
    {
        return $this->awayGames;
    }

    /** @return Collection<int, Fan> */
    public function getFollowers(): Collection
    {
        return $this->followers;
    }

    /** @return Collection<int, Competition> */
    public function getCompetitions(): Collection
    {
        return $this->competitions;
    }
}
