<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261221215644 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE equipement ADD statut VARCHAR(20) NOT NULL DEFAULT 'ACTIF'");
        $this->addSql("UPDATE equipement SET statut = CASE WHEN disponible = 1 THEN 'ACTIF' ELSE 'INACTIF' END");
        $this->addSql("ALTER TABLE equipement DROP disponible, CHANGE statut statut VARCHAR(20) NOT NULL, CHANGE prix_heure prix_heure NUMERIC(10, 2) NOT NULL");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("ALTER TABLE equipement ADD disponible TINYINT(1) NOT NULL DEFAULT 1");
        $this->addSql("UPDATE equipement SET disponible = CASE WHEN statut = 'ACTIF' THEN 1 ELSE 0 END");
        $this->addSql("ALTER TABLE equipement DROP statut, CHANGE disponible disponible TINYINT(1) NOT NULL, CHANGE prix_heure prix_heure DOUBLE PRECISION NOT NULL");
    }
}
