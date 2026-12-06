<?php

declare(strict_types=1);

// Shared bootstrap for command-line scripts.
$root = dirname(__DIR__);
if (!is_file($root . '/vendor/autoload.php')) {
    fwrite(STDERR, "Dependencies are missing. Run: composer install\n");
    exit(1);
}
require $root . '/vendor/autoload.php';

return CareKar\App::boot($root);
