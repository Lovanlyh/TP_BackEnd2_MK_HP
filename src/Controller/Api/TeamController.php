<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\Driver;
use App\Entity\Team;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class TeamController
{
    #[Route('/api/teams', name: 'api_list_teams', methods: ['GET'])]
    public function list(EntityManagerInterface $em): JsonResponse
    {
        $driversByTeam = [];

        foreach ($em->getRepository(Driver::class)->findBy([], ['id' => 'ASC']) as $driver) {
            $team = $driver->getTeam();
            if ($team !== null) {
                $driversByTeam[$team->toArray()['id']][] = $driver->toArray();
            }
        }

        $result = [];
        foreach ($em->getRepository(Team::class)->findBy([], ['id' => 'ASC']) as $team) {
            $row = $team->toArray();
            $row['drivers'] = $driversByTeam[$row['id']] ?? [];
            $result[] = $row;
        }

        return new JsonResponse($result);
    }

    #[Route('/api/teams/{id}/drivers', name: 'api_edit_team_drivers', requirements: ['id' => '[1-9][0-9]{0,9}'], methods: ['PUT'])]
    public function updateDrivers(int $id, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $team = $em->find(Team::class, $id);
        if (!$team instanceof Team) {
            return new JsonResponse(['message' => 'Écurie introuvable.'], 404);
        }

        $data = json_decode($request->getContent());
        if (!$data instanceof \stdClass || !is_array($data->drivers ?? null)) {
            return new JsonResponse(['message' => 'Le tableau drivers est requis.'], 400);
        }

        $selected = [];
        foreach ($data->drivers as $driverId) {
            if (!is_int($driverId) || $driverId < 1) {
                return new JsonResponse(['message' => 'Chaque identifiant pilote doit être un entier positif.'], 400);
            }

            $driver = $em->find(Driver::class, $driverId);
            if (!$driver instanceof Driver) {
                return new JsonResponse(['message' => "Pilote $driverId introuvable."], 404);
            }

            $selected[$driverId] = $driver;
        }

        foreach ($em->getRepository(Driver::class)->findBy(['team' => $team]) as $driver) {
            if (!isset($selected[$driver->toArray()['id']])) {
                $driver->setTeam(null);
            }
        }

        foreach ($selected as $driver) {
            $driver->setTeam($team);
        }

        $em->flush();

        return new JsonResponse($team->toArray() + [
            'drivers' => array_values(array_map(
                static fn (Driver $driver): array => $driver->toArray(),
                $selected,
            )),
        ]);
    }
}