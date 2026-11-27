<?php

/**
 * CLI runner to replace all testimonies in the database without manually importing SQL.
 * Usage on server: php scripts/sync-testimonies.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden: CLI only.\n");
}

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$exitCode = Illuminate\Support\Facades\Artisan::call('testimoni:sync');
echo Illuminate\Support\Facades\Artisan::output();

exit($exitCode);
