<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260331190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create concerts, seats, and reservations tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE concerts (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, date DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', location VARCHAR(255) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE seats (id INT AUTO_INCREMENT NOT NULL, concert_id INT NOT NULL, row_label VARCHAR(16) NOT NULL, number INT NOT NULL, price NUMERIC(10, 2) NOT NULL, status VARCHAR(32) NOT NULL, UNIQUE INDEX seat_concert_row_number (concert_id, row_label, number), INDEX IDX_D9497722137FB443 (concert_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE reservations (id INT AUTO_INCREMENT NOT NULL, seat_id INT NOT NULL, user_email VARCHAR(255) NOT NULL, expires_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', status VARCHAR(32) NOT NULL, INDEX IDX_4DA239C541B31B (seat_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE seats ADD CONSTRAINT FK_D9497722137FB443 FOREIGN KEY (concert_id) REFERENCES concerts (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE reservations ADD CONSTRAINT FK_4DA239C541B31B FOREIGN KEY (seat_id) REFERENCES seats (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE reservations DROP FOREIGN KEY FK_4DA239C541B31B');
        $this->addSql('ALTER TABLE seats DROP FOREIGN KEY FK_D9497722137FB443');
        $this->addSql('DROP TABLE reservations');
        $this->addSql('DROP TABLE seats');
        $this->addSql('DROP TABLE concerts');
    }
}
