<?php

declare(strict_types=1);

namespace App\\Migrations;

use Doctrine\\DBAL\\Schema\\Schema;
use Doctrine\\Migrations\\AbstractMigration;

final class Version20261229190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create canonical EZStudio identity and global role tables.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE roles (id SERIAL NOT NULL, code VARCHAR(64) NOT NULL, label VARCHAR(120) NOT NULL, CONSTRAINT PK_ROLES PRIMARY KEY(id))");
        $this->addSql('CREATE UNIQUE INDEX uniq_roles_code ON roles (code)');
        $this->addSql("CREATE TABLE users (id SERIAL NOT NULL, email VARCHAR(190) NOT NULL, display_name VARCHAR(120) NOT NULL, password VARCHAR(255) DEFAULT NULL, active BOOLEAN NOT NULL, google_sub VARCHAR(255) DEFAULT NULL, avatar_url VARCHAR(600) DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, locale VARCHAR(5) NOT NULL, email_verified_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, activation_token_hash VARCHAR(255) DEFAULT NULL, activation_expires_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, activation_requested_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, notify_new_songs BOOLEAN NOT NULL, CONSTRAINT PK_USERS PRIMARY KEY(id))");
        $this->addSql('CREATE UNIQUE INDEX uniq_users_email ON users (email)');
        $this->addSql('CREATE INDEX idx_users_active ON users (active)');
        $this->addSql("CREATE TABLE user_roles (id SERIAL NOT NULL, user_id INT NOT NULL, role_id INT NOT NULL, assigned_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, CONSTRAINT PK_USER_ROLES PRIMARY KEY(id))");
        $this->addSql('CREATE UNIQUE INDEX uniq_user_role ON user_roles (user_id, role_id)');
        $this->addSql('ALTER TABLE user_roles ADD CONSTRAINT FK_USER_ROLES_USER FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE user_roles ADD CONSTRAINT FK_USER_ROLES_ROLE FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql("CREATE TABLE user_source_identities (id SERIAL NOT NULL, user_id INT NOT NULL, source_system VARCHAR(64) NOT NULL, source_user_id VARCHAR(190) NOT NULL, source_email VARCHAR(190) DEFAULT NULL, status VARCHAR(24) NOT NULL, source_snapshot JSON DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, CONSTRAINT PK_USER_SOURCE_IDENTITIES PRIMARY KEY(id))");
        $this->addSql('CREATE UNIQUE INDEX uniq_user_source_identity ON user_source_identities (source_system, source_user_id)');
        $this->addSql('ALTER TABLE user_source_identities ADD CONSTRAINT FK_USER_SOURCE_IDENTITY_USER FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql("INSERT INTO roles (code, label) VALUES ('ROLE_USER', 'User'), ('ROLE_READER', 'Reader'), ('ROLE_EDITOR', 'Editor'), ('ROLE_ADMIN', 'Administrator')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE user_source_identities');
        $this->addSql('DROP TABLE user_roles');
        $this->addSql('DROP TABLE users');
        $this->addSql('DROP TABLE roles');
    }
}
