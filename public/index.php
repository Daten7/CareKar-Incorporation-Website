<?php

declare(strict_types=1);

/*
 * Front controller: every request that is not a real file in public/ ends up here.
 * Also works as the router script for PHP's built-in server (composer start).
 */

if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if ($file !== __DIR__ . '/' && is_file($file) && !str_ends_with($file, '.php')) {
        return false; // let the built-in server send static assets
    }
}

require dirname(__DIR__) . '/vendor/autoload.php';

$app = CareKar\App::boot(dirname(__DIR__));
$app->handle(CareKar\Http\Request::capture())->send();
