<?php

namespace App\Entity;

use App\Repository\ClubManagerRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ClubManagerRepository::class)]
class ClubManager extends User
{
    #[ORM\Column(length: 20, nullable: true)]
    private ?string $ffbbLicense = null;

    /** @var Collection<int, Club> */
    #[ORM\OneToMany(mappedBy: 'manager', targetEntity: Club::class)]
    private Collection $clubs;

    public function __construct()
    {
        parent::__construct();
        $this->clubs = new ArrayCollection();
    }

    public function getFfbbLicense(): ?string
    {
        return $this->ffbbLicense;
    }

    public function setFfbbLicense(?string $ffbbLicense): static
    {
        $this->ffbbLicense = $ffbbLicense;

        return $this;
    }

    /** @return Collection<int, Club> */
    public function getClubs(): Collection
    {
        return $this->clubs;
    }

    public function addClub(Club $club): static
    {
        if (!$this->clubs->contains($club)) {
            $this->clubs->add($club);
            $club->setManager($this);
        }

        return $this;
    }

    public function removeClub(Club $club): static
    {
        $this->clubs->removeElement($club);

        return $this;
    }
}
