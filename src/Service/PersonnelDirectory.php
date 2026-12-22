<?php

namespace App\Service;

use App\Entity\ClubPosition;
use Doctrine\ORM\EntityManagerInterface;

final readonly class PersonnelDirectory
{
    public function __construct(private EntityManagerInterface $manager)
    {
    }

    /** @return array<string, list<ClubPosition>> */
    public function getGroups(): array
    {
        $groups = [];
        foreach ($this->manager->getRepository(ClubPosition::class)->findBy([], ['id' => 'ASC']) as $position) {
            $groups[$position->getSection()][] = $position;
        }

        return $groups;
    }
}
