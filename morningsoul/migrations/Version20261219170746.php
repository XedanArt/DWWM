<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261219170746 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout des index de performance du forum : idx_topic_section_created (topic.section_id, created_at) et idx_post_created (post.created_at)';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE INDEX idx_post_created ON post (created_at)');
        $this->addSql('CREATE INDEX idx_topic_section_created ON topic (section_id, created_at)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX idx_topic_section_created ON topic');
        $this->addSql('DROP INDEX idx_post_created ON post');
    }
}
