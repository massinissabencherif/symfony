<?php

namespace App\Entity;

use App\Repository\TicketCategoryRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: TicketCategoryRepository::class)]
class TicketCategory
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    #[Groups(['game:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Groups(['game:read'])]
    private ?string $label = null;

    #[ORM\Column]
    #[Groups(['game:read'])]
    private ?float $price = null;

    #[ORM\ManyToOne(inversedBy: 'ticketCategories')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Game $game = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function getPrice(): ?float
    {
        return $this->price;
    }

    public function setPrice(float $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getGame(): ?Game
    {
        return $this->game;
    }

    public function setGame(?Game $game): static
    {
        $this->game = $game;

        return $this;
    }
}
