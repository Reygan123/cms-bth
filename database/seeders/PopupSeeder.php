<?php

namespace Database\Seeders;

use App\Models\Popup;
use Illuminate\Database\Seeder;

class PopupSeeder extends Seeder
{
    /**
     * Seed the application's popup banners.
     *
     * @return void
     */
    public function run()
    {
        $items = [
            [
                'title' => 'PMB Gelombang 1 Resmi Dibuka (TA 2027/2028)',
                'image' => 'popup-pmb-gelombang-1.webp',
                'link' => 'https://pendaftaran.stikesbudiluhurcimahi.ac.id/login',
                'order' => 1,
                'is_active' => true,
            ],
            [
                'title' => 'Pilihan Program Studi & Syarat Pendaftaran PMB',
                'image' => 'popup-program-studi-syarat.webp',
                'link' => 'https://pendaftaran.stikesbudiluhurcimahi.ac.id/login',
                'order' => 2,
                'is_active' => true,
            ],
        ];

        foreach ($items as $item) {
            Popup::updateOrCreate(
                ['image' => $item['image']],
                $item
            );
        }
    }
}
