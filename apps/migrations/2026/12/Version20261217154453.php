<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261217154453 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE INDEX IDX_BAN_IP_INTERNETPROTOCOL ON ban_ip (internet_protocol)');
        $this->addSql('CREATE INDEX IDX_BAN_IP_AUTO_CREATED ON ban_ip (automatic, created_at)');
        $this->addSql('CREATE INDEX IDX_CHAPTER_REFSTORY_POSITION ON chapter (refstory_id, position)');
        $this->addSql('CREATE INDEX IDX_CHAPTER_REFSTORY_SLUG ON chapter (refstory_id, slug)');
        $this->addSql('CREATE INDEX IDX_COMPANY_TITLE ON company (deleted_at, title)');
        $this->addSql('CREATE INDEX IDX_COMPANY_TMDB ON company (tmdb)');
        $this->addSql('CREATE INDEX IDX_EPISODE_REFSEASON_NUMBER ON episode (refseason_id, number)');
        $this->addSql('CREATE INDEX IDX_EPISODE_TMDB ON episode (tmdb)');
        $this->addSql('CREATE INDEX IDX_GAME_TITLE ON game (deleted_at, title)');
        $this->addSql('CREATE INDEX IDX_MOVIE_TITLE ON movie (deleted_at, title)');
        $this->addSql('CREATE INDEX IDX_MOVIE_TMDB ON movie (tmdb)');
        $this->addSql('CREATE INDEX IDX_MOVIE_IMDB ON movie (imdb)');
        $this->addSql('CREATE INDEX IDX_NOTIFICATION_REFUSER_CREATED ON notification (refuser_id, created_at)');
        $this->addSql('CREATE INDEX IDX_PARAGRAPH_BLOCK_POSITION ON paragraph (block_id, position)');
        $this->addSql('CREATE INDEX IDX_PARAGRAPH_CHAPTER_POSITION ON paragraph (chapter_id, position)');
        $this->addSql('CREATE INDEX IDX_PARAGRAPH_EDITO_POSITION ON paragraph (edito_id, position)');
        $this->addSql('CREATE INDEX IDX_PARAGRAPH_GAME_POSITION ON paragraph (game_id, position)');
        $this->addSql('CREATE INDEX IDX_PARAGRAPH_MEMO_POSITION ON paragraph (memo_id, position)');
        $this->addSql('CREATE INDEX IDX_PARAGRAPH_MOVIE_POSITION ON paragraph (movie_id, position)');
        $this->addSql('CREATE INDEX IDX_PARAGRAPH_PAGE_POSITION ON paragraph (page_id, position)');
        $this->addSql('CREATE INDEX IDX_PARAGRAPH_PERSON_POSITION ON paragraph (person_id, position)');
        $this->addSql('CREATE INDEX IDX_PARAGRAPH_POST_POSITION ON paragraph (post_id, position)');
        $this->addSql('CREATE INDEX IDX_PARAGRAPH_SAGA_POSITION ON paragraph (saga_id, position)');
        $this->addSql('CREATE INDEX IDX_PARAGRAPH_SEASON_POSITION ON paragraph (season_id, position)');
        $this->addSql('CREATE INDEX IDX_PARAGRAPH_SERIE_POSITION ON paragraph (serie_id, position)');
        $this->addSql('CREATE INDEX IDX_PARAGRAPH_STORY_POSITION ON paragraph (story_id, position)');
        $this->addSql('CREATE INDEX IDX_PERSON_TITLE ON person (deleted_at, title)');
        $this->addSql('CREATE INDEX IDX_PERSON_TMDB ON person (tmdb)');
        $this->addSql('CREATE INDEX IDX_PLATFORM_TITLE ON platform (deleted_at, title)');
        $this->addSql('CREATE INDEX IDX_REDIRECTION_MATCH ON redirection (enable, regex, position)');
        $this->addSql('CREATE INDEX IDX_SAGA_TITLE ON saga (deleted_at, title)');
        $this->addSql('CREATE INDEX IDX_SAGA_TMDB ON saga (tmdb)');
        $this->addSql('CREATE INDEX IDX_SEASON_REFSERIE_NUMBER ON season (refserie_id, number)');
        $this->addSql('CREATE INDEX IDX_SEASON_TMDB ON season (tmdb)');
        $this->addSql('CREATE INDEX IDX_SERIE_TITLE ON serie (deleted_at, title)');
        $this->addSql('CREATE INDEX IDX_SERIE_TMDB ON serie (tmdb)');
        $this->addSql('CREATE INDEX IDX_SERIE_IMDB ON serie (imdb)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX IDX_BAN_IP_INTERNETPROTOCOL ON ban_ip');
        $this->addSql('DROP INDEX IDX_BAN_IP_AUTO_CREATED ON ban_ip');
        $this->addSql('DROP INDEX IDX_CHAPTER_REFSTORY_POSITION ON chapter');
        $this->addSql('DROP INDEX IDX_CHAPTER_REFSTORY_SLUG ON chapter');
        $this->addSql('DROP INDEX IDX_COMPANY_TITLE ON company');
        $this->addSql('DROP INDEX IDX_COMPANY_TMDB ON company');
        $this->addSql('DROP INDEX IDX_EPISODE_REFSEASON_NUMBER ON episode');
        $this->addSql('DROP INDEX IDX_EPISODE_TMDB ON episode');
        $this->addSql('DROP INDEX IDX_GAME_TITLE ON game');
        $this->addSql('DROP INDEX IDX_MOVIE_TITLE ON movie');
        $this->addSql('DROP INDEX IDX_MOVIE_TMDB ON movie');
        $this->addSql('DROP INDEX IDX_MOVIE_IMDB ON movie');
        $this->addSql('DROP INDEX IDX_NOTIFICATION_REFUSER_CREATED ON notification');
        $this->addSql('DROP INDEX IDX_PARAGRAPH_BLOCK_POSITION ON paragraph');
        $this->addSql('DROP INDEX IDX_PARAGRAPH_CHAPTER_POSITION ON paragraph');
        $this->addSql('DROP INDEX IDX_PARAGRAPH_EDITO_POSITION ON paragraph');
        $this->addSql('DROP INDEX IDX_PARAGRAPH_GAME_POSITION ON paragraph');
        $this->addSql('DROP INDEX IDX_PARAGRAPH_MEMO_POSITION ON paragraph');
        $this->addSql('DROP INDEX IDX_PARAGRAPH_MOVIE_POSITION ON paragraph');
        $this->addSql('DROP INDEX IDX_PARAGRAPH_PAGE_POSITION ON paragraph');
        $this->addSql('DROP INDEX IDX_PARAGRAPH_PERSON_POSITION ON paragraph');
        $this->addSql('DROP INDEX IDX_PARAGRAPH_POST_POSITION ON paragraph');
        $this->addSql('DROP INDEX IDX_PARAGRAPH_SAGA_POSITION ON paragraph');
        $this->addSql('DROP INDEX IDX_PARAGRAPH_SEASON_POSITION ON paragraph');
        $this->addSql('DROP INDEX IDX_PARAGRAPH_SERIE_POSITION ON paragraph');
        $this->addSql('DROP INDEX IDX_PARAGRAPH_STORY_POSITION ON paragraph');
        $this->addSql('DROP INDEX IDX_PERSON_TITLE ON person');
        $this->addSql('DROP INDEX IDX_PERSON_TMDB ON person');
        $this->addSql('DROP INDEX IDX_PLATFORM_TITLE ON platform');
        $this->addSql('DROP INDEX IDX_REDIRECTION_MATCH ON redirection');
        $this->addSql('DROP INDEX IDX_SAGA_TITLE ON saga');
        $this->addSql('DROP INDEX IDX_SAGA_TMDB ON saga');
        $this->addSql('DROP INDEX IDX_SEASON_REFSERIE_NUMBER ON season');
        $this->addSql('DROP INDEX IDX_SEASON_TMDB ON season');
        $this->addSql('DROP INDEX IDX_SERIE_TITLE ON serie');
        $this->addSql('DROP INDEX IDX_SERIE_TMDB ON serie');
        $this->addSql('DROP INDEX IDX_SERIE_IMDB ON serie');
    }
}
