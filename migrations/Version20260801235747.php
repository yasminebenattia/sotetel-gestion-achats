<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260801235747 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE article (id INT AUTO_INCREMENT NOT NULL, reference VARCHAR(50) NOT NULL, designation VARCHAR(150) NOT NULL, categorie VARCHAR(30) NOT NULL, prix_achat NUMERIC(10, 3) NOT NULL, prix_vente NUMERIC(10, 3) NOT NULL, quantite_stock INT NOT NULL, seuil_alerte INT NOT NULL, photo VARCHAR(255) DEFAULT NULL, date_ajout DATETIME NOT NULL, fournisseur_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_23A0E66AEA34913 (reference), INDEX IDX_23A0E66670C757F (fournisseur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE article ADD CONSTRAINT FK_23A0E66670C757F FOREIGN KEY (fournisseur_id) REFERENCES fournisseur (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE article DROP FOREIGN KEY FK_23A0E66670C757F');
        $this->addSql('DROP TABLE article');
    }
}
