<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261206091000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute les messages internes et leur statut de lecture par destinataire.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE SEQUENCE message_id_seq INCREMENT BY 1 START 1');
        $this->addSql('CREATE SEQUENCE message_destinataire_id_seq INCREMENT BY 1 START 1');
        $this->addSql('CREATE TABLE message (id INT NOT NULL, beneficiaire_id INT NOT NULL REFERENCES utilisateur (id), demande_id INT REFERENCES demande (id) ON DELETE CASCADE, expediteur_id INT NOT NULL REFERENCES utilisateur (id), contenu TEXT NOT NULL, date_creation TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, date_modification TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_message_beneficiaire ON message (beneficiaire_id)');
        $this->addSql('CREATE INDEX idx_message_expediteur ON message (expediteur_id)');
        $this->addSql('CREATE INDEX idx_message_demande ON message (demande_id)');
        $this->addSql('CREATE TABLE message_destinataire (id INT NOT NULL, message_id INT NOT NULL REFERENCES message (id) ON DELETE CASCADE, destinataire_id INT NOT NULL REFERENCES utilisateur (id), date_lecture TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id), CONSTRAINT uniq_message_destinataire UNIQUE(message_id, destinataire_id))');
        $this->addSql('CREATE INDEX idx_message_destinataire_utilisateur ON message_destinataire (destinataire_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE message_destinataire');
        $this->addSql('DROP TABLE message');
        $this->addSql('DROP SEQUENCE message_destinataire_id_seq');
        $this->addSql('DROP SEQUENCE message_id_seq');
    }
}
