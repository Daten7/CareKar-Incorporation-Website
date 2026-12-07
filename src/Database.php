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
            // Overwrite deleted content with zeros so erased personal data can't be recovered from
            // the file (Data Protection Act 2012, s.24(6): deletion must prevent reconstruction).
            $pdo->exec('PRAGMA secure_delete = ON');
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

    /**
     * Create the base tables if they do not exist, then apply any migrations in
     * database/migrations that have not run yet (recorded in schema_migrations).
     * Safe to run repeatedly.
     *
     * @return list<string> names of the migrations applied by this run
     */
    public static function migrate(PDO $pdo, string $schemaDir): array
    {
        $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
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

        $pdo->exec($driver === 'mysql'
            ? 'CREATE TABLE IF NOT EXISTS schema_migrations (name VARCHAR(190) NOT NULL PRIMARY KEY, applied_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            : 'CREATE TABLE IF NOT EXISTS schema_migrations (name TEXT NOT NULL PRIMARY KEY, applied_at TEXT NOT NULL)');
        $done = $pdo->query('SELECT name FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);

        $applied = [];
        $files = glob($schemaDir . '/migrations/*.php') ?: [];
        sort($files);
        foreach ($files as $migration) {
            $name = basename($migration, '.php');
            if (in_array($name, $done, true)) {
                continue;
            }
            $run = require $migration;
            if (!is_callable($run)) {
                throw new RuntimeException("Migration {$name} must return a callable(PDO \$pdo, string \$driver).");
            }
            // MySQL commits DDL implicitly, so migrations are written to be safe to re-run if one
            // fails half-way; the name is only recorded once the whole migration succeeded.
            $run($pdo, $driver);
            $pdo->prepare('INSERT INTO schema_migrations (name, applied_at) VALUES (?, ?)')->execute([$name, now_string()]);
            $applied[] = $name;
        }

        return $applied;
    }

    /** True if $table has $column (portable across SQLite and MySQL). */
    public static function hasColumn(PDO $pdo, string $table, string $column): bool
    {
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            foreach ($pdo->query('PRAGMA table_info(' . preg_replace('/\W/', '', $table) . ')')->fetchAll() as $col) {
                if ($col['name'] === $column) {
                    return true;
                }
            }

            return false;
        }
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $stmt->execute([$table, $column]);

        return (int) $stmt->fetchColumn() > 0;
    }
}
