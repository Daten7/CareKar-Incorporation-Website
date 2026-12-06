<?php

declare(strict_types=1);

namespace CareKar;

use PDO;
use RuntimeException;

/**
 * PDO connection factory and schema migration for SQLite (default) or MySQL/MariaDB.
 * All queries in the app use prepared statements and portable SQL; dates are computed in PHP.
 */
final class Database
{
    public static function connect(Config $config): PDO
    {
        $driver = (string) $config->get('db.connection');
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        if ($driver === 'sqlite') {
            $file = (string) $config->get('db.database');
            if ($file !== ':memory:') {
                $file = $config->path($file);
                $dir = dirname($file);
                if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                    throw new RuntimeException("Cannot create database directory {$dir}");
                }
            }
            $pdo = new PDO('sqlite:' . $file, null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA busy_timeout = 5000');
            if ($file !== ':memory:') {
                $pdo->exec('PRAGMA journal_mode = WAL');
            }

            return $pdo;
        }

        if ($driver === 'mysql') {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $config->get('db.host'),
                $config->get('db.port'),
                $config->get('db.database'),
            );

            return new PDO($dsn, (string) $config->get('db.username'), (string) $config->get('db.password'), $options);
        }

        throw new RuntimeException("Unsupported DB_CONNECTION '{$driver}'. Use 'sqlite' or 'mysql'.");
    }

    /** Create all tables if they do not exist. Safe to run repeatedly. */
    public static function migrate(PDO $pdo, string $schemaDir): void
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $file = $schemaDir . "/schema.{$driver}.sql";
        if (!is_file($file)) {
            throw new RuntimeException("No schema file for driver {$driver}");
        }

        $sql = (string) file_get_contents($file);
        // Strip comments, then run statement by statement (works for both drivers).
        $sql = (string) preg_replace('/^\s*--.*$/m', '', $sql);
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
            $pdo->exec($statement);
        }
    }
}
