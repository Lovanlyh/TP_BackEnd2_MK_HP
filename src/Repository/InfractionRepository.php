<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Infraction;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Infraction> */
final class InfractionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Infraction::class);
    }

    /** @return list<Infraction> */
    public function findByFilters(?int $team, ?int $driver, ?DateTimeImmutable $day): array
    {
        $qb = $this->createQueryBuilder('i')
            ->leftJoin('i.team', 't')->addSelect('t')
            ->leftJoin('i.driver', 'd')->addSelect('d')
            ->orderBy('i.occurredAt', 'DESC')
            ->addOrderBy('i.id', 'DESC');

        if ($team !== null) {
            $qb->andWhere('t.id = :team')->setParameter('team', $team);
        }

        if ($driver !== null) {
            $qb->andWhere('d.id = :driver')->setParameter('driver', $driver);
        }

        if ($day !== null) {
            $qb->andWhere('i.occurredAt >= :start AND i.occurredAt < :end')
                ->setParameter('start', $day, Types::DATETIME_IMMUTABLE)
                ->setParameter('end', $day->modify('+1 day'), Types::DATETIME_IMMUTABLE);
        }

        return $qb->getQuery()->getResult();
    }
}