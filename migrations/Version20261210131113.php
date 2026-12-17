<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261210131113 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE finance_distrivet_order_invoice (id_order INT NOT NULL, distrivet_invoice VARCHAR(20) NOT NULL, invoice_date DATE NOT NULL, registered TINYINT NOT NULL, UNIQUE INDEX UNIQ_77CE03E3AB90FDF5 (distrivet_invoice), PRIMARY KEY (id_order)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE finance_distrivet_order_invoice');
    }
}
