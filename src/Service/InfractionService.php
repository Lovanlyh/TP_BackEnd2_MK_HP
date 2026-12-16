<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Driver;
use App\Entity\Infraction;
use App\Entity\Team;
use DateTimeImmutable;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class InfractionService
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function create(
        ?int $driverId,
        ?int $teamId,
        string $description,
        string $race,
        ?int $points,
        ?string $fine,
        DateTimeImmutable $occurredAt,
    ): Infraction {
        return $this->em->wrapInTransaction(
            function (EntityManagerInterface $em) use (
                $driverId, $teamId, $description, $race, $points, $fine, $occurredAt,
            ): Infraction {
                $driver = null;
                $team = null;

                if ($points !== null) {
                    $driver = $em->find(Driver::class, $driverId, LockMode::PESSIMISTIC_WRITE);

                    if (!$driver instanceof Driver) {
                        throw new NotFoundHttpException('Pilote introuvable.');
                    }

                    // Garde l’écurie au moment de la sanction, même si le pilote change ensuite.
                    $team = $driver->getTeam();
                    $driver->deductLicensePoints($points);
                } else {
                    $team = $em->find(Team::class, $teamId);

                    if (!$team instanceof Team) {
                        throw new NotFoundHttpException('Écurie introuvable.');
                    }
                }

                $infraction = new Infraction(
                    $points !== null ? 'penalty' : 'fine',
                    $description,
                    $race,
                    $occurredAt,
                    $points,
                    $fine,
                    $driver,
                    $team,
                );

                $em->persist($infraction);

                return $infraction;
            },
        );
    }
}