<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260331203000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add unique ticket_code to reservations';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE reservations ADD ticket_code VARCHAR(36) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_RESERVATION_TICKET_CODE ON reservations (ticket_code)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_RESERVATION_TICKET_CODE ON reservations');
        $this->addSql('ALTER TABLE reservations DROP ticket_code');
    }
}
