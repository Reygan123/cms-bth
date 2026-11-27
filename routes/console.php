<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('testimoni:sync', function () {
    $this->info("Menjalankan sinkronisasi data testimoni baru (PMB)...");
    $seeder = new \Database\Seeders\TestimonySeeder();
    $seeder->run();
    $this->info("Membersihkan cache aplikasi...");
    Artisan::call('optimize:clear');
    $this->info("Berhasil! Semua 15 data testimoni baru telah aktif di database PMB.");
})->purpose('Sync all new testimonials from docx to database');
