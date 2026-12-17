<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217121000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add indexes on (deleted_at, title) for admin list sort performance';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX IDX_MOVIE_TITLE ON movie (deleted_at, title)');
        $this->addSql('CREATE INDEX IDX_SERIE_TITLE ON serie (deleted_at, title)');
        $this->addSql('CREATE INDEX IDX_GAME_TITLE ON game (deleted_at, title)');
        $this->addSql('CREATE INDEX IDX_SAGA_TITLE ON saga (deleted_at, title)');
        $this->addSql('CREATE INDEX IDX_COMPANY_TITLE ON company (deleted_at, title)');
        $this->addSql('CREATE INDEX IDX_PLATFORM_TITLE ON platform (deleted_at, title)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX IDX_MOVIE_TITLE ON movie');
        $this->addSql('DROP INDEX IDX_SERIE_TITLE ON serie');
        $this->addSql('DROP INDEX IDX_GAME_TITLE ON game');
        $this->addSql('DROP INDEX IDX_SAGA_TITLE ON saga');
        $this->addSql('DROP INDEX IDX_COMPANY_TITLE ON company');
        $this->addSql('DROP INDEX IDX_PLATFORM_TITLE ON platform');
    }
}
