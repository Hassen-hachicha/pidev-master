<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Add contenu and resume columns to sujets_forum for AI auto-summary.
 */
final class Version20260302150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add contenu and resume columns to sujets_forum';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE sujets_forum ADD contenu LONGTEXT DEFAULT NULL, ADD resume LONGTEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE sujets_forum DROP contenu, DROP resume');
    }
}
