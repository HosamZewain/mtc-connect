<?php

namespace App\Database;

use Illuminate\Database\Connectors\SQLiteConnector;
use PDO;

final class ImmediateSQLiteConnector extends SQLiteConnector
{
    public function createConnection($dsn, array $config, array $options): PDO
    {
        if (PHP_VERSION_ID >= 80400 || ($config['transaction_mode'] ?? null) !== 'IMMEDIATE') {
            return parent::createConnection($dsn, $config, $options);
        }

        return new ImmediateSQLitePdo($dsn, null, null, $options);
    }
}
