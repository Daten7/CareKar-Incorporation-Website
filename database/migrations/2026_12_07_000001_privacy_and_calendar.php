<?php

declare(strict_types=1);

/*
 * Data-protection and calendar features (December 2026):
 *  - calendar_overrides: extra closed days (Eid, declared holidays, staff training) and
 *    "open anyway" days when the Government moves a holiday
 *  - audit_log: who did what with personal data (Act 843 s.17 accountability, s.28 security)
 *  - privacy_requests: data-subject requests with their legal deadline (Act 843 s.35, s.39)
 *  - consent and retention columns on users, bookings and subscribers
 *
 * Written to be safe to re-run if it stops half-way (MySQL commits DDL implicitly).
 */

use CareKar\Database;

return static function (PDO $pdo, string $driver): void {
    $mysql = $driver === 'mysql';
    $suffix = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    $id = $mysql ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $text = static fn (int $len): string => $mysql ? "VARCHAR({$len})" : 'TEXT';
    $long = $mysql ? 'TEXT' : 'TEXT';
    $datetime = $mysql ? 'DATETIME' : 'TEXT';
    $int = $mysql ? 'INT UNSIGNED' : 'INTEGER';

    $index = static function (string $name, string $table, string $columns, bool $unique = false) use ($pdo, $mysql): void {
        if ($mysql) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?');
            $stmt->execute([$table, $name]);
            if ((int) $stmt->fetchColumn() > 0) {
                return;
            }
            $pdo->exec('CREATE ' . ($unique ? 'UNIQUE ' : '') . "INDEX {$name} ON {$table} ({$columns})");

            return;
        }
        $pdo->exec('CREATE ' . ($unique ? 'UNIQUE ' : '') . "INDEX IF NOT EXISTS {$name} ON {$table} ({$columns})");
    };
    $addColumn = static function (string $table, string $column, string $definition) use ($pdo): void {
        if (!Database::hasColumn($pdo, $table, $column)) {
            $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
        }
    };

    $pdo->exec("CREATE TABLE IF NOT EXISTS calendar_overrides (
        id         {$id},
        day        {$text(10)} NOT NULL,
        is_open    " . ($mysql ? 'TINYINT(1)' : 'INTEGER') . " NOT NULL DEFAULT 0,
        reason     {$text(160)} NOT NULL,
        created_by {$int},
        created_at {$datetime} NOT NULL
    ){$suffix}");
    $index('idx_calendar_overrides_day', 'calendar_overrides', 'day', true);

    $pdo->exec("CREATE TABLE IF NOT EXISTS audit_log (
        id         " . ($mysql ? 'BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT') . ",
        user_id    {$int},
        action     {$text(60)} NOT NULL,
        subject    {$text(190)},
        details    {$long},
        ip         {$text(64)},
        created_at {$datetime} NOT NULL
    ){$suffix}");
    $index('idx_audit_log_created', 'audit_log', 'created_at');
    $index('idx_audit_log_action', 'audit_log', 'action');

    $pdo->exec("CREATE TABLE IF NOT EXISTS privacy_requests (
        id           {$id},
        name         {$text(120)} NOT NULL,
        email        {$text(190)} NOT NULL,
        type         {$text(30)} NOT NULL,
        details      {$long},
        status       {$text(20)} NOT NULL DEFAULT 'open',
        received_at  {$datetime} NOT NULL,
        due_at       {$text(10)} NOT NULL,
        completed_at {$datetime},
        outcome      {$long},
        message_id   {$int},
        created_by   {$int}
    ){$suffix}");
    $index('idx_privacy_requests_status', 'privacy_requests', 'status, due_at');

    // Users: when they last signed in (for the inactive-account retention rule) and when they
    // accepted the privacy notice and terms.
    $addColumn('users', 'last_login_at', "{$datetime} NULL");
    $addColumn('users', 'terms_accepted_at', "{$datetime} NULL");

    // Bookings: acceptance of the booking terms, and when personal details were removed.
    $addColumn('bookings', 'terms_accepted_at', "{$datetime} NULL");
    $addColumn('bookings', 'anonymised_at', "{$datetime} NULL");

    // Subscribers: double opt-in. A row stays "pending" (confirmed_at NULL) until the person
    // clicks the link in the confirmation email; the token also powers the unsubscribe link.
    $addColumn('subscribers', 'token', "{$text(64)} NULL");
    $addColumn('subscribers', 'confirmed_at', "{$datetime} NULL");
    $addColumn('subscribers', 'consent_source', "{$text(60)} NULL");
    // Existing subscribers signed up through the old single-step form: keep them, mark them as
    // confirmed on their sign-up date, and give each an unsubscribe token.
    $rows = $pdo->query('SELECT id, created_at FROM subscribers WHERE token IS NULL')->fetchAll(PDO::FETCH_ASSOC);
    $update = $pdo->prepare("UPDATE subscribers SET token = ?, confirmed_at = COALESCE(confirmed_at, ?), consent_source = COALESCE(consent_source, 'website (before double opt-in)') WHERE id = ?");
    foreach ($rows as $row) {
        $update->execute([bin2hex(random_bytes(24)), $row['created_at'], $row['id']]);
    }
    $index('idx_subscribers_token', 'subscribers', 'token', true);

    // Moveable Islamic holidays are fixed by moon sighting and announced by the Government, so
    // they can't be calculated. Start with the expected 2027 dates; staff confirm or move them
    // in Admin → Calendar when the date is announced.
    $insert = $pdo->prepare('INSERT INTO calendar_overrides (day, is_open, reason, created_by, created_at) VALUES (?, 0, ?, NULL, ?)');
    $exists = $pdo->prepare('SELECT COUNT(*) FROM calendar_overrides WHERE day = ?');
    foreach ([
        '2027-03-10' => 'Eid al-Fitr (expected date: confirm when announced)',
        '2027-05-17' => 'Eid al-Adha (expected date: confirm when announced)',
    ] as $day => $reason) {
        $exists->execute([$day]);
        if ((int) $exists->fetchColumn() === 0) {
            $insert->execute([$day, $reason, now_string()]);
        }
    }
};
