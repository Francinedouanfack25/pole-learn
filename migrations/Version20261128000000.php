<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261128000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Convertit les anciens Super Admin en Admin sans supprimer de compte.';
    }

    public function up(Schema $schema): void
    {
        $users = $this->connection->fetchAllAssociative('SELECT id, roles FROM user');

        foreach ($users as $user) {
            $roles = json_decode($user['roles'], true, 512, JSON_THROW_ON_ERROR);

            if (!in_array('ROLE_SUPER_ADMIN', $roles, true)) {
                continue;
            }

            $roles = array_map(
                static fn (string $role): string => $role === 'ROLE_SUPER_ADMIN'
                    ? 'ROLE_ADMIN'
                    : $role,
                $roles
            );

            $this->addSql('UPDATE user SET roles = :roles WHERE id = :id', [
                'roles' => json_encode(array_values(array_unique($roles)), JSON_THROW_ON_ERROR),
                'id' => (int) $user['id'],
            ]);
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException(
            'Les anciens Super Admin ne peuvent pas être distingués des autres Admin.'
        );
    }
}
