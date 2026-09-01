<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260808140152 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE commande_achat (id INT AUTO_INCREMENT NOT NULL, reference VARCHAR(30) NOT NULL, statut VARCHAR(20) NOT NULL, date_validation DATETIME DEFAULT NULL, commentaire_refus LONGTEXT DEFAULT NULL, date_commande DATETIME NOT NULL, fournisseur_id INT NOT NULL, projet_id INT NOT NULL, createur_id INT NOT NULL, validateur_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_1FC15B95AEA34913 (reference), INDEX IDX_1FC15B95670C757F (fournisseur_id), INDEX IDX_1FC15B95C18272 (projet_id), INDEX IDX_1FC15B9573A201E5 (createur_id), INDEX IDX_1FC15B95E57AEF2F (validateur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE historique_statut_commande (id INT AUTO_INCREMENT NOT NULL, ancien_statut VARCHAR(20) DEFAULT NULL, nouveau_statut VARCHAR(20) NOT NULL, commentaire LONGTEXT DEFAULT NULL, date_changement DATETIME NOT NULL, commande_id INT NOT NULL, utilisateur_id INT DEFAULT NULL, INDEX IDX_CAB4641E82EA2E54 (commande_id), INDEX IDX_CAB4641EFB88E14F (utilisateur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ligne_commande_achat (id INT AUTO_INCREMENT NOT NULL, quantite INT NOT NULL, prix_unitaire NUMERIC(10, 3) NOT NULL, quantite_recue INT NOT NULL, commande_id INT NOT NULL, article_id INT NOT NULL, INDEX IDX_257F695A82EA2E54 (commande_id), INDEX IDX_257F695A7294869C (article_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE projet (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(150) NOT NULL, description LONGTEXT DEFAULT NULL, statut VARCHAR(20) NOT NULL, date_creation DATETIME NOT NULL, responsable_id INT DEFAULT NULL, INDEX IDX_50159CA953C59D72 (responsable_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE commande_achat ADD CONSTRAINT FK_1FC15B95670C757F FOREIGN KEY (fournisseur_id) REFERENCES fournisseur (id)');
        $this->addSql('ALTER TABLE commande_achat ADD CONSTRAINT FK_1FC15B95C18272 FOREIGN KEY (projet_id) REFERENCES projet (id)');
        $this->addSql('ALTER TABLE commande_achat ADD CONSTRAINT FK_1FC15B9573A201E5 FOREIGN KEY (createur_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE commande_achat ADD CONSTRAINT FK_1FC15B95E57AEF2F FOREIGN KEY (validateur_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE historique_statut_commande ADD CONSTRAINT FK_CAB4641E82EA2E54 FOREIGN KEY (commande_id) REFERENCES commande_achat (id)');
        $this->addSql('ALTER TABLE historique_statut_commande ADD CONSTRAINT FK_CAB4641EFB88E14F FOREIGN KEY (utilisateur_id) REFERENCES `user` (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE ligne_commande_achat ADD CONSTRAINT FK_257F695A82EA2E54 FOREIGN KEY (commande_id) REFERENCES commande_achat (id)');
        $this->addSql('ALTER TABLE ligne_commande_achat ADD CONSTRAINT FK_257F695A7294869C FOREIGN KEY (article_id) REFERENCES article (id)');
        $this->addSql('ALTER TABLE projet ADD CONSTRAINT FK_50159CA953C59D72 FOREIGN KEY (responsable_id) REFERENCES `user` (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commande_achat DROP FOREIGN KEY FK_1FC15B95670C757F');
        $this->addSql('ALTER TABLE commande_achat DROP FOREIGN KEY FK_1FC15B95C18272');
        $this->addSql('ALTER TABLE commande_achat DROP FOREIGN KEY FK_1FC15B9573A201E5');
        $this->addSql('ALTER TABLE commande_achat DROP FOREIGN KEY FK_1FC15B95E57AEF2F');
        $this->addSql('ALTER TABLE historique_statut_commande DROP FOREIGN KEY FK_CAB4641E82EA2E54');
        $this->addSql('ALTER TABLE historique_statut_commande DROP FOREIGN KEY FK_CAB4641EFB88E14F');
        $this->addSql('ALTER TABLE ligne_commande_achat DROP FOREIGN KEY FK_257F695A82EA2E54');
        $this->addSql('ALTER TABLE ligne_commande_achat DROP FOREIGN KEY FK_257F695A7294869C');
        $this->addSql('ALTER TABLE projet DROP FOREIGN KEY FK_50159CA953C59D72');
        $this->addSql('DROP TABLE commande_achat');
        $this->addSql('DROP TABLE historique_statut_commande');
        $this->addSql('DROP TABLE ligne_commande_achat');
        $this->addSql('DROP TABLE projet');
    }
}
