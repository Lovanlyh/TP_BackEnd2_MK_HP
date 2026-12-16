<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\Infraction;
use App\Repository\InfractionRepository;
use App\Service\InfractionService;
use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class InfractionController
{
    #[Route('/api/infractions', name: 'api_list_infractions', methods: ['GET'])]
    public function list(Request $request, InfractionRepository $repository): JsonResponse
    {
        $query = $request->query->all();
        $team = self::queryId($query['team'] ?? null);
        $driver = self::queryId($query['driver'] ?? null);

        if ((isset($query['team']) && $team === null)
            || (isset($query['driver']) && $driver === null)) {
            return new JsonResponse(['message' => 'team et driver doivent être des identifiants positifs.'], 400);
        }

        $day = null;
        if (isset($query['date'])) {
            $day = self::parseDate($query['date'], true);
            if ($day === null) {
                return new JsonResponse(['message' => 'Date attendue : YYYY-MM-DD.'], 400);
            }
        }

        return new JsonResponse(array_map(
            static fn (Infraction $infraction): array => $infraction->toArray(),
            $repository->findByFilters($team, $driver, $day),
        ));
    }

    #[Route('/api/infractions', name: 'api_add_infraction', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(Request $request, InfractionService $service): JsonResponse
    {
        $data = json_decode($request->getContent());

        if (!$data instanceof \stdClass) {
            return new JsonResponse(['message' => 'Un objet JSON est requis.'], 400);
        }

        $description = is_string($data->description ?? null) ? trim($data->description) : '';
        $race = is_string($data->race ?? null) ? trim($data->race) : '';

        if ($description === '' || mb_strlen($description) > 4000
            || $race === '' || mb_strlen($race) > 255) {
            return new JsonResponse(['message' => 'Indique une description et un nom de course valides.'], 400);
        }

        $points = $data->points ?? null;
        $fine = $data->fine ?? null;
        $driver = $data->driver ?? null;
        $team = $data->team ?? null;

        if ($points !== null) {
            if (!is_int($points) || $points < 1 || $points > 12
                || !is_int($driver) || $driver < 1 || $team !== null || $fine !== null) {
                return new JsonResponse(['message' => 'Une pénalité exige un pilote et de 1 à 12 points.'], 400);
            }
        } else {
            if (is_int($fine) || is_float($fine)) {
                $fine = (string) $fine;
            }

            if ($driver !== null || !is_int($team) || $team < 1
                || !is_string($fine) || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $fine)
                || (float) $fine <= 0) {
                return new JsonResponse(['message' => 'Une amende exige une écurie et un montant positif avec au plus deux décimales.'], 400);
            }
        }

        $occurredAt = property_exists($data, 'date')
            ? self::parseDate($data->date, false)
            : new DateTimeImmutable('now', new DateTimeZone('UTC'));

        if ($occurredAt === null) {
            return new JsonResponse(['message' => 'Date attendue : YYYY-MM-DD ou ISO 8601 avec fuseau.'], 400);
        }

        try {
            $infraction = $service->create($driver, $team, $description, $race, $points, $fine, $occurredAt);
        } catch (NotFoundHttpException $e) {
            return new JsonResponse(['message' => $e->getMessage()], 404);
        }

        return new JsonResponse($infraction->toArray(), 201);
    }

    private static function queryId(mixed $value): ?int
    {
        if (!is_string($value) || !preg_match('/^[1-9][0-9]{0,9}$/D', $value)) {
            return null;
        }

        $id = (int) $value;

        return $id <= 2147483647 ? $id : null;
    }

    private static function parseDate(mixed $value, bool $dayOnly): ?DateTimeImmutable
    {
        if (!is_string($value)) {
            return null;
        }

        $utc = new DateTimeZone('UTC');

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
            $format = '!Y-m-d';
        } elseif (!$dayOnly && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-]\d{2}:\d{2})$/D', $value)) {
            $format = DATE_ATOM;
        } else {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat($format, $value, $utc);
        $errors = DateTimeImmutable::getLastErrors();

        if ($date === false || ($errors !== false && ($errors['warning_count'] || $errors['error_count']))) {
            return null;
        }

        $date = $date->setTimezone($utc);

        return (int) $date->format('Y') >= 1000 && (int) $date->format('Y') <= 9999
            ? $date
            : null;
    }
}