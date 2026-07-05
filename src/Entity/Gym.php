<?php

namespace App\Entity;

use App\Repository\GymRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: GymRepository::class)]
class Gym
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    #[Groups(['game:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Groups(['game:read'])]
    private ?string $name = null;

    #[ORM\Column(length: 200)]
    #[Groups(['game:read'])]
    private ?string $address = null;

    #[ORM\Column(length: 100)]
    #[Groups(['game:read'])]
    private ?string $city = null;

    #[ORM\Column]
    #[Groups(['game:read'])]
    private ?int $capacity = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['game:read'])]
    private ?float $lat = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['game:read'])]
    private ?float $lon = null;

    /** @var Collection<int, Game> */
    #[ORM\OneToMany(mappedBy: 'gym', targetEntity: Game::class)]
    private Collection $games;

    public function __construct()
    {
        $this->games = new ArrayCollection();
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

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(string $address): static
    {
        $this->address = $address;

        return $this;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(string $city): static
    {
        $this->city = $city;

        return $this;
    }

    public function getCapacity(): ?int
    {
        return $this->capacity;
    }

    public function setCapacity(int $capacity): static
    {
        $this->capacity = $capacity;

        return $this;
    }

    public function getLat(): ?float
    {
        return $this->lat;
    }

    public function setLat(?float $lat): static
    {
        $this->lat = $lat;

        return $this;
    }

    public function getLon(): ?float
    {
        return $this->lon;
    }

    public function setLon(?float $lon): static
    {
        $this->lon = $lon;

        return $this;
    }

    /** @return Collection<int, Game> */
    public function getGames(): Collection
    {
        return $this->games;
    }
}
