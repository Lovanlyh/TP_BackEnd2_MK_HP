<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\InfractionRepository;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: InfractionRepository::class)]
#[ORM\Table(name: 'infraction')]
class Infraction
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\Column(length: 20)]
        private string $type,
        #[ORM\Column(type: 'text')]
        private string $description,
        #[ORM\Column(length: 255)]
        private string $raceName,
        #[ORM\Column(type: 'datetime_immutable')]
        private DateTimeImmutable $occurredAt,
        #[ORM\Column(nullable: true)]
        private ?int $points,
        #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
        private ?string $amount,
        #[ORM\ManyToOne(targetEntity: Driver::class)]
        #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
        private ?Driver $driver,
        #[ORM\ManyToOne(targetEntity: Team::class)]
        #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
        private ?Team $team,
    ) {
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function toArray(): array
    {
        // MySQL DATETIME ne stocke pas le fuseau : les dates sont écrites en UTC.
        $occurredAt = $this->occurredAt->format('Y-m-d\TH:i:s') . '+00:00';

        return [
            'id' => $this->id,
            'type' => $this->type,
            'description' => $this->description,
            'race' => $this->raceName,
            'occurredAt' => $occurredAt,
            'points' => $this->points,
            'fine' => $this->amount,
            'driver' => $this->driver?->toArray()['id'],
            'team' => $this->team?->toArray()['id'],
        ];
    }
}