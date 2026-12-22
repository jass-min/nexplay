<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261222133911 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE tournoi (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(150) NOT NULL, description LONGTEXT NOT NULL, affiche VARCHAR(255) DEFAULT NULL, date_debut DATETIME NOT NULL, date_fin DATETIME NOT NULL, nbr_places_max INT NOT NULL, frais_inscription NUMERIC(10, 2) NOT NULL, statut VARCHAR(20) NOT NULL, photos JSON NOT NULL, jeu_id INT NOT NULL, INDEX IDX_18AFD9DF8C9E392E (jeu_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tournoi_equipement (tournoi_id INT NOT NULL, equipement_id INT NOT NULL, INDEX IDX_701FE9D6F607770A (tournoi_id), INDEX IDX_701FE9D6806F0F5C (equipement_id), PRIMARY KEY (tournoi_id, equipement_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE tournoi ADD CONSTRAINT FK_18AFD9DF8C9E392E FOREIGN KEY (jeu_id) REFERENCES jeu (id)');
        $this->addSql('ALTER TABLE tournoi_equipement ADD CONSTRAINT FK_701FE9D6F607770A FOREIGN KEY (tournoi_id) REFERENCES tournoi (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tournoi_equipement ADD CONSTRAINT FK_701FE9D6806F0F5C FOREIGN KEY (equipement_id) REFERENCES equipement (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE tournoi DROP FOREIGN KEY FK_18AFD9DF8C9E392E');
        $this->addSql('ALTER TABLE tournoi_equipement DROP FOREIGN KEY FK_701FE9D6F607770A');
        $this->addSql('ALTER TABLE tournoi_equipement DROP FOREIGN KEY FK_701FE9D6806F0F5C');
        $this->addSql('DROP TABLE tournoi');
        $this->addSql('DROP TABLE tournoi_equipement');
    }
}
