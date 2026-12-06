<?php

declare(strict_types=1);

/**
 * Create (or reset the password of) an admin account.
 * Usage: php bin/create-admin.php "Full Name" email@example.com
 * The password is read from the ADMIN_PASSWORD environment variable or prompted for.
 */

$app = require __DIR__ . '/bootstrap.php';

[$script, $name, $email] = array_pad($argv, 3, '');
if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php bin/create-admin.php \"Full Name\" email@example.com\n");
    exit(1);
}

$password = getenv('ADMIN_PASSWORD') ?: '';  // optional, for non-interactive use
if ($password === '') {
    echo 'Password (min ' . CareKar\Controllers\AuthController::MIN_PASSWORD . ' characters): ';
    if (DIRECTORY_SEPARATOR === '/') {
        shell_exec('stty -echo');
    }
    $password = trim((string) fgets(STDIN));
    if (DIRECTORY_SEPARATOR === '/') {
        shell_exec('stty echo');
    }
    echo PHP_EOL;
}
if (strlen($password) < CareKar\Controllers\AuthController::MIN_PASSWORD) {
    fwrite(STDERR, "Password too short.\n");
    exit(1);
}

CareKar\Database::migrate($app->db(), $app->config->path('database'));
$users = $app->users();
$existing = $users->findByEmail($email);
if ($existing) {
    $users->updatePassword((int) $existing['id'], CareKar\Services\Auth::hash($password));
    $app->db()->prepare("UPDATE users SET role = 'admin', is_active = 1 WHERE id = ?")->execute([$existing['id']]);
    echo "Updated {$email}: now an active admin with the new password." . PHP_EOL;
} else {
    $users->create($name, $email, null, CareKar\Services\Auth::hash($password), 'admin');
    echo "Admin {$email} created." . PHP_EOL;
}
