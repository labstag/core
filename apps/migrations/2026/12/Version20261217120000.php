<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add index on person(deleted_at, title) for admin list sort performance';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX IDX_PERSON_TITLE ON person (deleted_at, title)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX IDX_PERSON_TITLE ON person');
    }
}
