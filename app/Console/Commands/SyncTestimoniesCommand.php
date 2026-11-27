<?php

namespace App\Console\Commands;

use Database\Seeders\TestimonySeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class SyncTestimoniesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'testimoni:sync';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mengganti seluruh data tabel testimonies dengan data testimoni alumni terbaru';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $oldCount = DB::table('testimonies')->count();
        $this->info("Data testimoni lama: {$oldCount} baris.");

        $seeder = new TestimonySeeder();
        $seeder->setCommand($this);
        $inserted = $seeder->run();

        Artisan::call('cache:clear');
        $this->info("Selesai! {$inserted} testimoni baru telah disimpan dan cache dibersihkan.");

        return self::SUCCESS;
    }
}
