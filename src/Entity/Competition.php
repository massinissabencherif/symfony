<?php

namespace App\Entity;

use App\Repository\CompetitionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: CompetitionRepository::class)]
class Competition
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    #[Groups(['game:read', 'game:list'])]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Groups(['game:read', 'game:list'])]
    private ?string $name = null;

    #[ORM\Column(length: 50)]
    private ?string $season = null;

    /** @var Collection<int, Game> */
    #[ORM\OneToMany(mappedBy: 'competition', targetEntity: Game::class)]
    private Collection $games;

    /** @var Collection<int, Team> Équipes engagées — ManyToMany n°2 */
    #[ORM\ManyToMany(targetEntity: Team::class, inversedBy: 'competitions')]
    #[ORM\JoinTable(name: 'competition_team')]
    private Collection $teams;

    public function __construct()
    {
        $this->games = new ArrayCollection();
        $this->teams = new ArrayCollection();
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

    public function getSeason(): ?string
    {
        return $this->season;
    }

    public function setSeason(string $season): static
    {
        $this->season = $season;

        return $this;
    }

    /** @return Collection<int, Game> */
    public function getGames(): Collection
    {
        return $this->games;
    }

    /** @return Collection<int, Team> */
    public function getTeams(): Collection
    {
        return $this->teams;
    }

    public function addTeam(Team $team): static
    {
        if (!$this->teams->contains($team)) {
            $this->teams->add($team);
        }

        return $this;
    }

    public function removeTeam(Team $team): static
    {
        $this->teams->removeElement($team);

        return $this;
    }
}
