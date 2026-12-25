<?php

declare(strict_types=1);

namespace Kenny1911\DoctrineViewsSyncBundle\Tests\Fixture;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;

final class Database
{
    public static function create(string $metadataTable = 'doctrine_views_sync_metadata'): Connection
    {
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);

        $connection->executeStatement('CREATE TABLE users (id INTEGER NOT NULL PRIMARY KEY, username VARCHAR(255) NOT NULL)');
        $connection->executeStatement(\sprintf(
            'CREATE TABLE %s (view_name VARCHAR(255) NOT NULL PRIMARY KEY, data TEXT NOT NULL)',
            $metadataTable,
        ));

        $connection->executeStatement("INSERT INTO users (id, username) VALUES (1, 'foo')");
        $connection->executeStatement("INSERT INTO users (id, username) VALUES (2, 'bar')");

        return $connection;
    }
}
