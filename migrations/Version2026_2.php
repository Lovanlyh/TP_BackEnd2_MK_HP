<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version2026_2 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute la saison, les points de pénalité des écuries et la cible des infractions.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE driver ADD season INT DEFAULT 2026 NOT NULL');
        $this->addSql('ALTER TABLE team ADD penalty_points INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE infraction ADD target_type VARCHAR(10) DEFAULT NULL');
        $this->addSql("UPDATE infraction SET target_type = CASE WHEN driver_id IS NULL THEN 'team' ELSE 'driver' END");
        $this->addSql('ALTER TABLE infraction MODIFY target_type VARCHAR(10) NOT NULL');
        $this->addSql("UPDATE driver SET status = 'titulaire' WHERE status = 'titulaires'");
        $this->addSql("UPDATE driver SET status = 'reserviste' WHERE status IN ('reservistes', 'réserviste', 'réservistes')");
        $this->addSql("UPDATE driver SET status = 'suspendu', state = 'suspendu' WHERE license_points < 1 OR state = 'suspended'");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException(
            'Le retour arrière perdrait les saisons et les points de pénalité des écuries.',
        );
    }
}