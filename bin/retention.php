<?php

declare(strict_types=1);

/**
 * Delete or de-identify personal data whose retention period is over (Data Protection Act 2012,
 * s.24). Periods are set in config/site.php → retention. The website also runs this once a day
 * by itself; schedule it with cron as well if the site gets little traffic:
 *
 *   15 2 * * *  cd /path/to/carekar && php bin/retention.php >> storage/logs/cron.log 2>&1
 *
 * Usage: php bin/retention.php
 */

$app = require __DIR__ . '/bootstrap.php';

try {
    CareKar\Database::migrate($app->db(), $app->config->path('database'));
    $counts = $app->retention()->run();
    $done = array_filter($counts);
    echo $done === []
        ? 'Retention clean-up: nothing had expired.' . PHP_EOL
        : 'Retention clean-up: ' . implode(', ', array_map(static fn (string $k, int $v): string => "{$k}={$v}", array_keys($done), $done)) . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Retention clean-up failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
