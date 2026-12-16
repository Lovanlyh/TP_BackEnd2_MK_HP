<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Driver;
use App\Entity\Infraction;
use App\Entity\Team;
use App\Entity\User;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class F1Fixtures extends Fixture implements FixtureGroupInterface
{
    public function __construct(
        private UserPasswordHasherInterface $hasher,
        #[Autowire('%env(F1_FIXTURE_ADMIN_PASSWORD)%')]
        private string $adminPassword,
    ) {
    }

    public static function getGroups(): array
    {
        return ['f1'];
    }

    public function load(ObjectManager $manager): void
    {
        $email = 'admin-f1@example.test';
        $admin = $manager->getRepository(User::class)->findOneBy(['email' => $email]);

        if ($admin instanceof User && !in_array('ROLE_ADMIN', $admin->getRoles(), true)) {
            throw new \RuntimeException('L’adresse admin de test existe déjà sans le rôle ADMIN.');
        }

        if ($admin === null) {
            if (strlen($this->adminPassword) < 12 || strlen($this->adminPassword) > 72) {
                throw new \RuntimeException(
                    'Définis F1_FIXTURE_ADMIN_PASSWORD (12 à 72 octets) dans .env.local.'
                );
            }

            $admin = (new User())->setEmail($email)->setRoles(['ROLE_ADMIN']);
            $admin->setPassword($this->hasher->hashPassword($admin, $this->adminPassword));
            $manager->persist($admin);
        }

        $utc = new DateTimeZone('UTC');
        $start = new DateTimeImmutable('2026-01-01', $utc);
        $raceDate = new DateTimeImmutable('2026-03-08', $utc);
        $teams = $manager->getRepository(Team::class);

        foreach (['Aurore', 'Boréal', 'Comète', 'Delta', 'Équinoxe'] as $i => $name) {
            $name = "F1 $name";

            if ($teams->findOneBy(['name' => $name]) !== null) {
                continue;
            }

            $team = new Team($name, 'Moteur ' . ($i + 1));
            $manager->persist($team);

            foreach (['Alex', 'Camille', 'Sacha'] as $j => $firstName) {
                $driver = new Driver(
                    $firstName,
                    'Démo ' . ($i + 1),
                    $start,
                    $j < 2 ? Driver::TITULAIRE : Driver::RESERVISTE,
                    $team,
                    2026,
                );
                $manager->persist($driver);

                if ($i === 0 && $j === 2) {
                    $driver->deductLicensePoints(2);
                    $manager->persist(new Infraction(
                        'penalty', 'Limites de piste.', 'Grand Prix de démo',
                        $raceDate, 2, null, $driver, $team, 'driver',
                    ));
                }
            }

            if ($i === 1) {
                $manager->persist(new Infraction(
                    'fine', 'Non-respect de la procédure.', 'Grand Prix de démo',
                    $raceDate, null, '250.00', null, $team, 'team',
                ));
            }
        }

        $manager->flush();
    }
}