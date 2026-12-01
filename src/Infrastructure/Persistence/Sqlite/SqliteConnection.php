<?php

declare(strict_types=1);

namespace CompanyInfo\Infrastructure\Persistence\Sqlite;

final class SqliteConnection
{
    private const string SCHEMA_FILE = __DIR__ . '/../../../../database/schema.sql';

    /**
     * @param string $path путь к файлу базы или ":memory:"
     */
    public static function create(string $path): \PDO
    {
        if ($path !== ':memory:') {
            $dir = dirname($path);
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new \RuntimeException("Cannot create database directory $dir");
            }
        }

        $pdo = new \PDO('sqlite:' . $path, options: [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
        ]);

        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec((string) file_get_contents(self::SCHEMA_FILE));

        return $pdo;
    }
}
