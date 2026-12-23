<?php

namespace App\Database;

use PDO;
use PDOException;
use Throwable;

// Before PHP 8.4 PDO SQLite does not track transactions started via SQL.
// Keep the outer transaction on one API. Laravel manages nested savepoints.
final class ImmediateSQLitePdo extends PDO
{
    private bool $started = false;

    public function beginTransaction(): bool
    {
        if ($this->started) {
            throw new PDOException('There is already an active transaction');
        }

        // Wait for the writer slot before reading a snapshot. Never replay the callback.
        $this->exec('BEGIN IMMEDIATE');

        return $this->started = true;
    }

    public function inTransaction(): bool
    {
        return $this->started;
    }

    public function commit(): bool
    {
        try {
            $this->exec('COMMIT');
        } catch (Throwable $error) {
            // A failed commit can leave SQLite holding the writer lock.
            if ($this->started) {
                $this->rollBack();
            }
            throw $error;
        }
        $this->started = false;

        return true;
    }

    public function rollBack(): bool
    {
        try {
            $this->exec('ROLLBACK');
        } finally {
            $this->started = false;
        }

        return true;
    }
}
