<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version2026_1 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute les écuries, pilotes et infractions F1.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            !($this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform),
            'Cette migration est prévue pour MySQL ou MariaDB.',
        );

        $this->addSql(<<<'SQL'
            CREATE TABLE team (
                id INT AUTO_INCREMENT NOT NULL,
                name VARCHAR(255) NOT NULL,
                engine_brand VARCHAR(255) DEFAULT NULL,
                UNIQUE INDEX UNIQ_C4E0A61F5E237E06 (name),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB
            SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE driver (
                id INT AUTO_INCREMENT NOT NULL,
                team_id INT DEFAULT NULL,
                first_name VARCHAR(255) NOT NULL,
                last_name VARCHAR(255) NOT NULL,
                started_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
                status VARCHAR(20) NOT NULL,
                license_points INT NOT NULL,
                state VARCHAR(20) NOT NULL,
                INDEX IDX_11667CD9296CD8AE (team_id),
                PRIMARY KEY (id),
                CONSTRAINT FK_11667CD9296CD8AE FOREIGN KEY (team_id) REFERENCES team (id) ON DELETE SET NULL
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB
            SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE infraction (
                id INT AUTO_INCREMENT NOT NULL,
                driver_id INT DEFAULT NULL,
                team_id INT DEFAULT NULL,
                type VARCHAR(20) NOT NULL,
                description LONGTEXT NOT NULL,
                race_name VARCHAR(255) NOT NULL,
                occurred_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
                created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
                points INT DEFAULT NULL,
                amount NUMERIC(10, 2) DEFAULT NULL,
                INDEX IDX_C1A458F5C3423909 (driver_id),
                INDEX IDX_C1A458F5296CD8AE (team_id),
                PRIMARY KEY (id),
                CONSTRAINT FK_C1A458F5C3423909 FOREIGN KEY (driver_id) REFERENCES driver (id) ON DELETE SET NULL,
                CONSTRAINT FK_C1A458F5296CD8AE FOREIGN KEY (team_id) REFERENCES team (id) ON DELETE SET NULL
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE infraction');
        $this->addSql('DROP TABLE driver');
        $this->addSql('DROP TABLE team');
    }
}