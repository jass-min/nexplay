<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261220213936 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE equipement (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, type VARCHAR(20) NOT NULL, photo VARCHAR(255) DEFAULT NULL, prix_heure DOUBLE PRECISION NOT NULL, capacite INT NOT NULL, disponible TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE equipement_jeu (equipement_id INT NOT NULL, jeu_id INT NOT NULL, INDEX IDX_8B6D97F6806F0F5C (equipement_id), INDEX IDX_8B6D97F68C9E392E (jeu_id), PRIMARY KEY (equipement_id, jeu_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE jeu (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(150) NOT NULL, genre VARCHAR(50) NOT NULL, plateforme VARCHAR(50) NOT NULL, jaquette VARCHAR(255) DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE equipement_jeu ADD CONSTRAINT FK_8B6D97F6806F0F5C FOREIGN KEY (equipement_id) REFERENCES equipement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE equipement_jeu ADD CONSTRAINT FK_8B6D97F68C9E392E FOREIGN KEY (jeu_id) REFERENCES jeu (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE equipement_jeu DROP FOREIGN KEY FK_8B6D97F6806F0F5C');
        $this->addSql('ALTER TABLE equipement_jeu DROP FOREIGN KEY FK_8B6D97F68C9E392E');
        $this->addSql('DROP TABLE equipement');
        $this->addSql('DROP TABLE equipement_jeu');
        $this->addSql('DROP TABLE jeu');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
