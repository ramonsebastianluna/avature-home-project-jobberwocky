<?php

declare(strict_types=1);

namespace App\Infrastructure\Database;

use PDO;
use PDOException;

class DatabaseConnection
{
    private PDO $pdo;

    public function __construct(?string $sqlitePath = null)
    {
        if ($sqlitePath === null) {
            $dbEnv = getenv('DB_PATH') ?: getenv('DB_DATABASE');
            if ($dbEnv !== false && $dbEnv !== '') {
                $sqlitePath = $dbEnv;
            } else {
                $dbDir = __DIR__ . '/../../../database';
                if (!is_dir($dbDir)) {
                    mkdir($dbDir, 0755, true);
                }
                $sqlitePath = $dbDir . '/jobberwocky.sqlite';
            }
        }


        $dsn = ($sqlitePath === ':memory:') ? 'sqlite::memory:' : "sqlite:{$sqlitePath}";

        try {
            $this->pdo = new PDO($dsn, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);

            $this->initializeSchema();
        } catch (PDOException $e) {
            throw new \RuntimeException('Database connection failed: ' . $e->getMessage(), (int)$e->getCode(), $e);
        }
    }

    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    public static function createInMemory(): PDO
    {
        $db = new self(':memory:');
        return $db->getPdo();
    }

    private function initializeSchema(): void
    {
        $sql = "
            CREATE TABLE IF NOT EXISTS jobs (
                id TEXT PRIMARY KEY,
                title TEXT NOT NULL,
                description TEXT NOT NULL,
                company TEXT NOT NULL,
                location TEXT NOT NULL,
                source TEXT NOT NULL DEFAULT 'internal',
                created_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS subscriptions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT NOT NULL,
                search_term TEXT NULL,
                created_at TEXT NOT NULL
            );
        ";
        $this->pdo->exec($sql);
    }
}

