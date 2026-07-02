<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260701235002 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE order_detail DROP FOREIGN KEY `FK_ED896F46BFCDF877`');
        $this->addSql('DROP INDEX IDX_ED896F46BFCDF877 ON order_detail');
        $this->addSql('ALTER TABLE order_detail CHANGE product_illustration product_illustration VARCHAR(255) DEFAULT NULL, CHANGE my_order_id order_ref_id INT NOT NULL');
        $this->addSql('ALTER TABLE order_detail ADD CONSTRAINT FK_ED896F46E238517C FOREIGN KEY (order_ref_id) REFERENCES `order` (id)');
        $this->addSql('CREATE INDEX IDX_ED896F46E238517C ON order_detail (order_ref_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE order_detail DROP FOREIGN KEY FK_ED896F46E238517C');
        $this->addSql('DROP INDEX IDX_ED896F46E238517C ON order_detail');
        $this->addSql('ALTER TABLE order_detail CHANGE product_illustration product_illustration VARCHAR(255) NOT NULL, CHANGE order_ref_id my_order_id INT NOT NULL');
        $this->addSql('ALTER TABLE order_detail ADD CONSTRAINT `FK_ED896F46BFCDF877` FOREIGN KEY (my_order_id) REFERENCES `order` (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE INDEX IDX_ED896F46BFCDF877 ON order_detail (my_order_id)');
    }
}
