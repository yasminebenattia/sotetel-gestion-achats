<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260901113856 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE budget (id INT AUTO_INCREMENT NOT NULL, montant_alloue NUMERIC(12, 3) NOT NULL, periode VARCHAR(50) DEFAULT NULL, date_creation DATETIME NOT NULL, projet_id INT NOT NULL, UNIQUE INDEX UNIQ_73F2F77BC18272 (projet_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE mouvement_budget (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(10) NOT NULL, montant NUMERIC(12, 3) NOT NULL, motif VARCHAR(255) DEFAULT NULL, date_mouvement DATETIME NOT NULL, budget_id INT NOT NULL, commande_id INT DEFAULT NULL, INDEX IDX_9B2794D36ABA6B8 (budget_id), INDEX IDX_9B2794D82EA2E54 (commande_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE budget ADD CONSTRAINT FK_73F2F77BC18272 FOREIGN KEY (projet_id) REFERENCES projet (id)');
        $this->addSql('ALTER TABLE mouvement_budget ADD CONSTRAINT FK_9B2794D36ABA6B8 FOREIGN KEY (budget_id) REFERENCES budget (id)');
        $this->addSql('ALTER TABLE mouvement_budget ADD CONSTRAINT FK_9B2794D82EA2E54 FOREIGN KEY (commande_id) REFERENCES commande_achat (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE budget DROP FOREIGN KEY FK_73F2F77BC18272');
        $this->addSql('ALTER TABLE mouvement_budget DROP FOREIGN KEY FK_9B2794D36ABA6B8');
        $this->addSql('ALTER TABLE mouvement_budget DROP FOREIGN KEY FK_9B2794D82EA2E54');
        $this->addSql('DROP TABLE budget');
        $this->addSql('DROP TABLE mouvement_budget');
    }
}
