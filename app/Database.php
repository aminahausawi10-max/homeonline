<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

final class Database
{
    private static ?PDO $instance = null;

    public static function pdo(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $dbDir = dirname(DB_PATH);
        if (!is_dir($dbDir)) {
            mkdir($dbDir, 0775, true);
        }

        $needsSeed = !file_exists(DB_PATH) || filesize(DB_PATH) === 0;

        $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA journal_mode = WAL;');
        $pdo->exec('PRAGMA busy_timeout = 5000;');

        self::$instance = $pdo;

        if ($needsSeed) {
            self::initializeSchemaAndSeed($pdo);
        }

        return self::$instance;
    }

    private static function initializeSchemaAndSeed(PDO $pdo): void
    {
        $schemaPath = BASE_PATH . '/database/schema.sql';
        if (file_exists($schemaPath)) {
            $sql = file_get_contents($schemaPath);
            if ($sql !== false) {
                $pdo->exec($sql);
            }
        }

        require_once BASE_PATH . '/database/seed.php';
        seed_gidaonline_database($pdo);
    }
}
