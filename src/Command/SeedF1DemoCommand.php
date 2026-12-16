<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Driver;
use App\Entity\Team;
use App\Entity\User;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:f1:seed-demo', description: 'Ajoute les données F1 de démonstration en dev.')]
final class SeedF1DemoCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        #[Autowire('%kernel.environment%')]
        private string $environment,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('admin-email', null, InputOption::VALUE_REQUIRED, 'Compte local existant à rendre admin.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($this->environment !== 'dev') {
            $output->writeln('<error>Commande réservée à l’environnement dev.</error>');
            return Command::FAILURE;
        }

        $email = $input->getOption('admin-email');
        $admin = null;

        if ($email !== null) {
            $admin = $this->em->getRepository(User::class)->findOneBy(['email' => trim($email)]);
            if (!$admin instanceof User) {
                $output->writeln('<error>Ce compte local n’existe pas.</error>');
                return Command::FAILURE;
            }
        }

        $team = $this->em->getRepository(Team::class)->findOneBy(['name' => 'Écurie Démo F1']);
        if (!$team instanceof Team) {
            $team = new Team('Écurie Démo F1', 'Moteur Démo');
            $this->em->persist($team);
        }

        $drivers = $this->em->getRepository(Driver::class);

        foreach (['Alex' => 'titulaires', 'Camille' => 'reservistes'] as $firstName => $status) {
            if ($drivers->findOneBy(['firstName' => $firstName, 'lastName' => 'DemoF1']) === null) {
                $this->em->persist(new Driver(
                    $firstName,
                    'DemoF1',
                    new DateTimeImmutable('2026-01-01T00:00:00+00:00'),
                    $status,
                    $team,
                ));
            }
        }

        if ($admin instanceof User) {
            $admin->setRoles(array_values(array_unique([...$admin->getRoles(), 'ROLE_ADMIN'])));
        }

        $this->em->flush();
        $output->writeln('<info>Données F1 prêtes. Liste les écuries avec GET /api/teams.</info>');

        return Command::SUCCESS;
    }
}