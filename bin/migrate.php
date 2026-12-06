<?php

declare(strict_types=1);

/** Create or update the database schema. Safe to run repeatedly. Usage: php bin/migrate.php */

$app = require __DIR__ . '/bootstrap.php';

try {
    CareKar\Database::migrate($app->db(), $app->config->path('database'));
    echo 'Database ready (' . $app->config->get('db.connection') . ').' . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
