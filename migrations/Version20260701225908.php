<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260701225908 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE coupon ADD code VARCHAR(50) NOT NULL, ADD discount_type VARCHAR(20) NOT NULL, ADD discount_value DOUBLE PRECISION NOT NULL, ADD min_purchase DOUBLE PRECISION DEFAULT NULL, ADD max_uses INT DEFAULT NULL, ADD used_count INT NOT NULL, ADD expires_at DATETIME DEFAULT NULL, ADD is_active TINYINT NOT NULL, ADD created_at DATETIME NOT NULL, ADD updated_at DATETIME DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_64BF3F0277153098 ON coupon (code)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_64BF3F0277153098 ON coupon');
        $this->addSql('ALTER TABLE coupon DROP code, DROP discount_type, DROP discount_value, DROP min_purchase, DROP max_uses, DROP used_count, DROP expires_at, DROP is_active, DROP created_at, DROP updated_at');
    }
}
