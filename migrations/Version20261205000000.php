<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261205000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Clear validated_by and rejected_by on rows that are no longer validated or rejected';
    }

    public function up(Schema $schema): void
    {
        foreach (['track', 'collective'] as $table) {
            $this->addSql("UPDATE $table SET validated_by_id = NULL WHERE COALESCE(validated, 0) = 0");
            $this->addSql("UPDATE $table SET rejected_by_id = NULL WHERE COALESCE(rejected, 0) = 0");
        }
    }

    public function down(Schema $schema): void
    {
    }
}
