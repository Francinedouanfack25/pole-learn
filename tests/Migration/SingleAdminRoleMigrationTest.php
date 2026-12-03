<?php

namespace App\Tests\Migration;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use DoctrineMigrations\Version20261128000000;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

require_once dirname(__DIR__, 2).'/migrations/Version20261128000000.php';

class SingleAdminRoleMigrationTest extends TestCase
{
    public function testLegacyRolesAreConvertedWithoutChangingAccounts(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $connection->executeStatement('CREATE TABLE user (id INTEGER PRIMARY KEY, email TEXT, roles TEXT, password TEXT, is_disabled INTEGER)');
        $roleSets = [
            1 => ['ROLE_USER'],
            2 => ['ROLE_ADMIN'],
            3 => ['ROLE_SUPER_ADMIN'],
            4 => ['ROLE_USER', 'ROLE_SUPER_ADMIN', 'ROLE_ADMIN'],
        ];

        foreach ($roleSets as $id => $roles) {
            $connection->insert('user', [
                'id' => $id,
                'email' => 'member'.$id.'@example.test',
                'roles' => json_encode($roles),
                'password' => 'original-hash-'.$id,
                'is_disabled' => $id % 2,
            ]);
        }

        $before = $connection->fetchAllAssociative('SELECT * FROM user ORDER BY id');
        $migration = new Version20261128000000($connection, new NullLogger());
        $migration->up(new Schema());

        foreach ($migration->getSql() as $query) {
            $connection->executeStatement($query->getStatement(), $query->getParameters(), $query->getTypes());
        }

        $after = $connection->fetchAllAssociative('SELECT * FROM user ORDER BY id');
        self::assertCount(4, $after);
        $expectedRoles = [1 => ['ROLE_USER'], 2 => ['ROLE_ADMIN'], 3 => ['ROLE_ADMIN'], 4 => ['ROLE_USER', 'ROLE_ADMIN']];

        foreach ($after as $index => $account) {
            self::assertSame($expectedRoles[$account['id']], json_decode($account['roles'], true));
            unset($account['roles'], $before[$index]['roles']);
            self::assertSame($before[$index], $account);
        }

        $secondRun = new Version20261128000000($connection, new NullLogger());
        $secondRun->up(new Schema());
        self::assertSame([], $secondRun->getSql());
        $connection->close();
    }
}
