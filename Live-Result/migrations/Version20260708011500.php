<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260708011500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add favorite matches storage';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE favorite_match (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, sport VARCHAR(40) NOT NULL, match_id INT NOT NULL, match_key VARCHAR(120) NOT NULL, home_team_name VARCHAR(180) NOT NULL, away_team_name VARCHAR(180) NOT NULL, league_name VARCHAR(180) DEFAULT NULL, league_country VARCHAR(120) DEFAULT NULL, match_date VARCHAR(40) DEFAULT NULL, created_at DATETIME NOT NULL, INDEX IDX_834BFD56A76ED395 (user_id), UNIQUE INDEX uniq_user_match_key (user_id, match_key), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE favorite_match ADD CONSTRAINT FK_834BFD56A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE favorite_match');
    }
}
