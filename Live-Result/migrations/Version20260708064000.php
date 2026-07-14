<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260708064000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Sync favorite_match index naming and store user roles as JSON';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_user CHANGE roles roles JSON NOT NULL');
        $this->addSql('ALTER TABLE favorite_match DROP FOREIGN KEY `FK_834BFD56A76ED395`');
        $this->addSql('DROP INDEX IDX_834BFD56A76ED395 ON favorite_match');
        $this->addSql('CREATE INDEX IDX_CCD3EE21A76ED395 ON favorite_match (user_id)');
        $this->addSql('ALTER TABLE favorite_match ADD CONSTRAINT `FK_834BFD56A76ED395` FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE favorite_match DROP FOREIGN KEY `FK_834BFD56A76ED395`');
        $this->addSql('DROP INDEX IDX_CCD3EE21A76ED395 ON favorite_match');
        $this->addSql('CREATE INDEX IDX_834BFD56A76ED395 ON favorite_match (user_id)');
        $this->addSql('ALTER TABLE favorite_match ADD CONSTRAINT `FK_834BFD56A76ED395` FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE app_user CHANGE roles roles LONGTEXT NOT NULL');
    }
}
