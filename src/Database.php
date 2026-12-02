<?php
/**
 * talknook - PDO database access.
 * Author: Vaibhav - https://github.com/thisisforlearn
 * License: GPL-3.0
 */

declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;
    private static string $driver = 'mysql';

    public static function init(array $config): void
    {
        if (self::$pdo !== null) {
            return;
        }

        self::$driver = (string)($config['driver'] ?? 'mysql');

        if (self::$driver === 'sqlite') {
            $path = (string)($config['sqlite_path'] ?? __DIR__ . '/../tests/tmp/talknook.sqlite');
            $dir = dirname($path);
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $dsn = 'sqlite:' . $path;
        } else {
            $host = (string)($config['host'] ?? 'localhost');
            $name = (string)($config['database'] ?? '');
            $dsn = 'mysql:host=' . $host . ';dbname=' . $name . ';charset=utf8mb4';
        }

        self::$pdo = new PDO($dsn, (string)($config['username'] ?? ''), (string)($config['password'] ?? ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);

        if (self::$driver === 'sqlite') {
            self::$pdo->exec('PRAGMA foreign_keys = ON');
            self::$pdo->exec('PRAGMA busy_timeout = 5000');
        } else {
            self::$pdo->exec("SET NAMES utf8mb4");
        }
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            throw new RuntimeException('Database is not initialised.');
        }
        return self::$pdo;
    }

    public static function driver(): string
    {
        return self::$driver;
    }

    public static function prefix(): string
    {
        return self::$driver === 'mysql' ? '' : '';
    }

    /** Execute a statement and return the PDOStatement. */
    public static function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function value(string $sql, array $params = []): mixed
    {
        return self::run($sql, $params)->fetchColumn();
    }
}
