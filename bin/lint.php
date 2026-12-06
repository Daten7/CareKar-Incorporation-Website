<?php

declare(strict_types=1);

/** Syntax-check every PHP file in the project (php -l). Usage: php bin/lint.php */

$root = dirname(__DIR__);
$failed = 0;
$count = 0;
foreach (['src', 'templates', 'config', 'bin', 'public', 'tests'] as $dir) {
    if (!is_dir("{$root}/{$dir}")) {
        continue;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/{$dir}", FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }
        $count++;
        exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file->getPathname()) . ' 2>&1', $out, $code);
        if ($code !== 0) {
            $failed++;
            echo implode(PHP_EOL, $out) . PHP_EOL;
        }
        $out = [];
    }
}
echo $failed === 0 ? "Lint OK: {$count} files." . PHP_EOL : "Lint failed in {$failed} of {$count} files." . PHP_EOL;
exit($failed === 0 ? 0 : 1);
