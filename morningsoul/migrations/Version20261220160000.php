<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Ajout de la colonne created_at à la table contact (traçabilité des messages).
 */
final class Version20261220160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout de la colonne created_at à la table contact';
    }

    public function up(Schema $schema): void
    {
        // Pas de DEFAULT en base : l'entité Contact définit createdAt explicitement.
        $this->addSql('ALTER TABLE contact ADD created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE contact DROP created_at');
    }
}