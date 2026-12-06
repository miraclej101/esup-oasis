<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261206092000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute les réglages des réponses médecin aux questionnaires.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE question ADD modifiable_par_medecin BOOLEAN DEFAULT FALSE NOT NULL');
        $this->addSql('ALTER TABLE question ADD reception_automatique_apres_depot_medecin BOOLEAN DEFAULT FALSE NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE question DROP modifiable_par_medecin, DROP reception_automatique_apres_depot_medecin');
    }
}
