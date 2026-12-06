<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261206090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute le rôle médecin et l’auteur des avis ESE.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE utilisateur ADD medecin BOOLEAN DEFAULT FALSE NOT NULL');
        $this->addSql('ALTER TABLE avis_ese ADD auteur_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE avis_ese ADD CONSTRAINT fk_avis_ese_auteur FOREIGN KEY (auteur_id) REFERENCES utilisateur (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX idx_avis_ese_auteur ON avis_ese (auteur_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE avis_ese DROP auteur_id');
        $this->addSql('ALTER TABLE utilisateur DROP medecin');
    }
}
