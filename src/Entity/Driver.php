<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'driver')]
class Driver
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private int $licensePoints = 12;

    #[ORM\Column(length: 20)]
    private string $state = 'active';

    public function __construct(
        #[ORM\Column(length: 255)]
        private string $firstName,
        #[ORM\Column(length: 255)]
        private string $lastName,
        #[ORM\Column(type: 'datetime_immutable')]
        private DateTimeImmutable $startedAt,
        #[ORM\Column(length: 20)]
        private string $status = 'titulaires',
        #[ORM\ManyToOne(targetEntity: Team::class)]
        #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
        private ?Team $team = null,
    ) {
    }

    public function getTeam(): ?Team
    {
        return $this->team;
    }

    public function setTeam(?Team $team): void
    {
        $this->team = $team;
    }

    public function deductLicensePoints(int $points): void
    {
        $this->licensePoints = max(0, $this->licensePoints - $points);

        if ($this->licensePoints === 0) {
            $this->state = 'suspended';
        }
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'firstName' => $this->firstName,
            'lastName' => $this->lastName,
            'status' => $this->status,
            'licensePoints' => $this->licensePoints,
            'state' => $this->state,
        ];
    }
}