<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261106000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Attachment storage backend (s3|local)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE attachment ADD COLUMN storage VARCHAR(16) DEFAULT 's3' NOT NULL");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE attachment DROP COLUMN storage');
    }
}
