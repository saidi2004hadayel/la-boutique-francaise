<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260702164041 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `order` ADD tracking_number VARCHAR(255) DEFAULT NULL, ADD shipped_at DATETIME DEFAULT NULL, ADD delivered_at DATETIME DEFAULT NULL, ADD processing_at DATETIME DEFAULT NULL, ADD paid_at DATETIME DEFAULT NULL, DROP total');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE `order` ADD total DOUBLE PRECISION DEFAULT NULL, DROP tracking_number, DROP shipped_at, DROP delivered_at, DROP processing_at, DROP paid_at');
    }
}
