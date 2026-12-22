<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class ClubPosition
{
    #[ORM\Id]
    #[ORM\Column]
    private int $id;

    #[ORM\Column(length: 60)]
    private string $section;

    #[ORM\Column(length: 80)]
    private string $title;

    #[ORM\Column(length: 120, nullable: true)]
    #[Assert\Length(max: 120)]
    private ?string $name = null;

    public function getId(): int
    {
        return $this->id;
    }

    public function getSection(): string
    {
        return $this->section;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }
}
