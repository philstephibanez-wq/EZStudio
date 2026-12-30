<?php
declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261230100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add canonical username for local authentication.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users ADD username VARCHAR(64) DEFAULT NULL');
        $this->addSql("UPDATE users SET username = 'user-' || id WHERE username IS NULL");
        $this->addSql('ALTER TABLE users ALTER COLUMN username SET NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_users_username ON users (username)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX uniq_users_username');
        $this->addSql('ALTER TABLE users DROP username');
    }
}
