<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261204161707 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE ban_ip ADD automatic TINYINT NOT NULL DEFAULT 0');
        $this->addSql('ALTER TABLE http_error_logs ADD hits INT DEFAULT 1 NOT NULL, ADD last_seen_at DATETIME DEFAULT NULL');
        $this->addSql('CREATE INDEX idx_http_error_logs_ip_last_seen ON http_error_logs (internet_protocol, last_seen_at)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX idx_http_error_logs_ip_last_seen ON http_error_logs');
        $this->addSql('ALTER TABLE ban_ip DROP automatic');
        $this->addSql('ALTER TABLE http_error_logs DROP hits, DROP last_seen_at');
    }
}
