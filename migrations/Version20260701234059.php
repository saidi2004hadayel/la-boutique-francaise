<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260701234059 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_64BF3F0277153098 ON coupon');
        $this->addSql('ALTER TABLE coupon ADD expiration_date DATETIME DEFAULT NULL, ADD description VARCHAR(255) DEFAULT NULL, DROP expires_at, DROP created_at, DROP updated_at, CHANGE discount_type type VARCHAR(20) NOT NULL, CHANGE discount_value value DOUBLE PRECISION NOT NULL');
        $this->addSql('ALTER TABLE `order` ADD coupon_code VARCHAR(255) DEFAULT NULL, ADD coupon_discount DOUBLE PRECISION DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE coupon ADD created_at DATETIME NOT NULL, ADD updated_at DATETIME DEFAULT NULL, DROP description, CHANGE type discount_type VARCHAR(20) NOT NULL, CHANGE value discount_value DOUBLE PRECISION NOT NULL, CHANGE expiration_date expires_at DATETIME DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_64BF3F0277153098 ON coupon (code)');
        $this->addSql('ALTER TABLE `order` DROP coupon_code, DROP coupon_discount');
    }
}
