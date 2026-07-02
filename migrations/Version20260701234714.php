<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260701234714 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `order` DROP FOREIGN KEY `FK_F529939866C5951B`');
        $this->addSql('DROP INDEX IDX_F529939866C5951B ON `order`');
        $this->addSql('ALTER TABLE `order` DROP stripe_session_id, DROP tracking_number, DROP shipped_at, DROP delivered_at, DROP processing_at, DROP paid_at, DROP coupon_id, CHANGE carrier_name carrier_name VARCHAR(255) DEFAULT NULL, CHANGE carrier_price carrier_price DOUBLE PRECISION DEFAULT NULL, CHANGE delivery delivery LONGTEXT DEFAULT NULL, CHANGE user_id user_id INT DEFAULT NULL, CHANGE discount_amount total DOUBLE PRECISION DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `order` ADD stripe_session_id LONGTEXT DEFAULT NULL, ADD tracking_number VARCHAR(255) DEFAULT NULL, ADD shipped_at DATETIME DEFAULT NULL, ADD delivered_at DATETIME DEFAULT NULL, ADD processing_at DATETIME DEFAULT NULL, ADD paid_at DATETIME DEFAULT NULL, ADD coupon_id INT DEFAULT NULL, CHANGE carrier_name carrier_name VARCHAR(255) NOT NULL, CHANGE carrier_price carrier_price DOUBLE PRECISION NOT NULL, CHANGE delivery delivery LONGTEXT NOT NULL, CHANGE user_id user_id INT NOT NULL, CHANGE total discount_amount DOUBLE PRECISION DEFAULT NULL');
        $this->addSql('ALTER TABLE `order` ADD CONSTRAINT `FK_F529939866C5951B` FOREIGN KEY (coupon_id) REFERENCES coupon (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE INDEX IDX_F529939866C5951B ON `order` (coupon_id)');
    }
}
