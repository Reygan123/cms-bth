<?php
/**
 * Script Update Testimoni CMS PMB STIKes
 * Jalankan di terminal server:
 *   php sync_testimoni.php
 */
define('LARAVEL_START', microtime(true));

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Artisan;

echo "=== SINKRONISASI TESTIMONI STIKES PMB ===\n";
Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\TestimonySeeder', '--force' => true]);
echo Artisan::output();
Artisan::call('optimize:clear');
echo Artisan::output();
echo "✅ BERHASIL! 15 data testimoni baru telah menggantikan data lama dan cache sudah dibersihkan.\n";
