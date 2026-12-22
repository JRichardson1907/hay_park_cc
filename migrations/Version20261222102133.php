<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261222102133 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create club positions and load the initial Hay Park roster.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE club_position (id INT NOT NULL, section VARCHAR(60) NOT NULL, title VARCHAR(80) NOT NULL, name VARCHAR(120) DEFAULT NULL, PRIMARY KEY (id))');

        $insert = $this->connection->createQueryBuilder()
            ->insert('club_position')
            ->values(['id' => '?', 'section' => '?', 'title' => '?', 'name' => '?']);

        foreach ([
            [1, 'Club Leadership', 'Chairman', 'Richard Ewing'],
            [2, 'Club Leadership', 'Head Coach', 'John Richardson'],
            [3, 'Team Captains', '1st Grade Captain', 'Shaun Bulman'],
            [4, 'Team Captains', '3rd Grade Captain', null],
            [5, 'Team Captains', '4th Grade Captain', null],
            [6, 'Team Captains', '5th Grade Captain', null],
        ] as $position) {
            $this->addSql($insert->getSQL(), $position);
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE club_position');
    }
}
