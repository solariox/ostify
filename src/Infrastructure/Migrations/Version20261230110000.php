<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261230110000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store the Spotify accounts linked by the players';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE spotify_account (steam_id VARCHAR(255) NOT NULL, encrypted_refresh_token TEXT NOT NULL, PRIMARY KEY (steam_id))');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE spotify_account');
    }
}
