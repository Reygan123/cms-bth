<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TestimonySeeder extends Seeder
{
    /**
     * Replace all existing testimonies with the latest alumni testimonials.
     */
    public function run(): int
    {
        $programsBySlug = Schema::hasTable('programs')
            ? DB::table('programs')->pluck('id', 'slug')->toArray()
            : [];

        $defaultUserId = Schema::hasTable('users')
            ? (DB::table('users')->orderBy('id')->value('id') ?? 1)
            : 1;

        $resolveProgramId = function (string $preferredSlug, int $fallbackId) use ($programsBySlug): ?int {
            if (isset($programsBySlug[$preferredSlug])) {
                return (int) $programsBySlug[$preferredSlug];
            }

            if (Schema::hasTable('programs')) {
                if (DB::table('programs')->where('id', $fallbackId)->exists()) {
                    return $fallbackId;
                }

                $firstId = DB::table('programs')->orderBy('id')->value('id');
                return $firstId ? (int) $firstId : null;
            }

            return $fallbackId;
        };

        $items = [
            [
                'name' => 'Jefri Alexander, S.Kep.',
                'title' => 'Alumni Program Studi Pendidikan Ners (Angkatan 2026) - Cimaung, Banjaran',
                'program_slug' => 'profesi-ners',
                'program_fallback' => 5,
                'image' => null,
                'text' => 'Perasaannya sangat senang bisa menimba ilmu di STIKes Budi Luhur Cimahi dan banyak ilmu bermanfaat yang saya dapatkan. Buat adik-adik yang mau kuliah, ayo gabung ke STIKes Budi Luhur karena pendidikannya bagus, kampusnya hebat, dan bahkan sudah ada program go internasional.',
            ],
            [
                'name' => 'Rico Aldi, S.Kep.',
                'title' => 'Alumni Studi Profesi Ners (2025-2026) - Kabupaten Bandung Barat',
                'program_slug' => 'profesi-ners',
                'program_fallback' => 5,
                'image' => null,
                'text' => 'Pengalaman kuliah di STIKes Budi Luhur Cimahi sangat menyenangkan, mulai dari tahap akademik, ketemu teman dan dosen, hingga praktik klinik di rumah sakit dan puskesmas yang memberikan banyak pengalaman beragam. Fasilitas dan kualitas lulusannya semakin meningkat, serta dosen-dosennya sangat kompeten. Jangan ragu untuk kuliah di STIKes Budi Luhur Cimahi karena ini adalah kampus hebat yang mencetak tenaga kesehatan profesional dan unggul.',
            ],
            [
                'name' => 'Nani Sri Wahyuni, A.Md.Keb.',
                'title' => 'Alumni D3 Kebidanan (2013) - Klinikum Ludwigshafen, Jerman',
                'program_slug' => 'd3-kebidanan',
                'program_fallback' => 9,
                'image' => null,
                'text' => 'Perkenalkan, nama saya Nani Sri Wahyuni, A.Md.Keb., alumni D3 Kebidanan STIKes Budi Luhur Cimahi angkatan tahun 2013. Saat ini, saya sedang meniti karir dan bekerja di Klinikum Ludwigshafen, Jerman.<br><br>Selama bekerja di Eropa, banyak hal berharga yang saya pelajari, terutama pentingnya menguasai bahasa setempat yaitu bahasa Jerman sebagai kunci utama adaptasi. Selain itu, dunia kerja di sini sangat menuntut profesionalisme yang tinggi dan ketepatan sesuai dengan kompetensi bidang kerja kita masing-masing.<br><br>Terima kasih kepada STIKes Budi Luhur Cimahi yang telah menjadi bagian dari perjalanan awal kedisiplinan dan fondasi profesionalisme saya.',
            ],
            [
                'name' => 'Moktarul Anam, S.Kep.',
                'title' => 'Alumni S1 Keperawatan (2017) - Medic Site Proyek Saudi Aramco, Arab Saudi',
                'program_slug' => 's1-keperawatan',
                'program_fallback' => 4,
                'image' => 'testimonials/DwIuifS4VacFylikX8rSLnVNIF4D5sc3nRLHkk01.webp',
                'text' => 'Perkenalkan, nama saya Moktarul Anam, alumni S1 Keperawatan STIKes Budi Luhur Cimahi angkatan tahun 2017. Saat ini saya bekerja di Arab Saudi sebagai Medic Site di proyek Saudi Aramco.<br><br>Selama kuliah, STIKes Budi Luhur membekali saya dengan banyak hal untuk bisa bersaing secara global, termasuk program internasional, seminar, serta sertifikasi standar internasional seperti BLS dan ALS dari AHA yang sangat berguna untuk melamar kerja di luar negeri. Budi Luhur benar-benar membimbing kami menjadi perawat yang tangguh dan mampu berkarier di kancah internasional.',
            ],
            [
                'name' => 'Puspitasari, A.Md.Kep.',
                'title' => 'Alumni D3 Keperawatan (2017) - Program Magang / Internship, Jepang',
                'program_slug' => 'd3-keperawatan',
                'program_fallback' => 6,
                'image' => null,
                'text' => 'Assalamualaikum wr. wb. Perkenalkan, nama saya Puspitasari, alumni D3 Keperawatan STIKes Budi Luhur Cimahi angkatan 2017.<br><br>Setelah lulus kuliah pada tahun 2020, saya mengikuti program magang ke Jepang melalui LPK JTITSC dan melakukan wawancara program internship sejak tahun 2019. Alhamdulillah pada bulan Mei 2023, saya akhirnya bisa berangkat ke Jepang menyusul teman-teman yang lain. Buat teman-teman semua, ayo semangat dan sampai jumpa di Jepang!',
            ],
            [
                'name' => 'Habibah',
                'title' => 'Alumni STIKes Budi Luhur Cimahi - Jepang',
                'program_slug' => 's1-keperawatan',
                'program_fallback' => 4,
                'image' => null,
                'text' => 'Selama kuliah di STIKes Budi Luhur Cimahi, saya sangat berterima kasih karena pihak kampus sudah sangat sabar dan membantu menghadapi berbagai kendala saya, termasuk keterlambatan pembayaran dan ujian susulan. Berkat dukungan, doa, serta dorongan dari para dosen, teman-teman, dan restu orang tua setelah melalui proses yang panjang, akhirnya saya diberi kesempatan untuk berangkat dan meniti karir di Jepang tanpa perlu mengkhawatirkan biaya.',
            ],
            [
                'name' => 'Fati Silmi Sari, A.Md.Kep.',
                'title' => 'Alumni D3 Keperawatan - Bekerja di Jepang',
                'program_slug' => 'd3-keperawatan',
                'program_fallback' => 6,
                'image' => null,
                'text' => 'Halo teman-teman, perkenalkan nama saya Fati Silmi Sari, lulusan D3 Keperawatan STIKes Budi Luhur Cimahi. Setelah lulus, saya bekerja di Jepang melalui program kerja sama resmi dari kampus. Motivasi saya ke Jepang adalah untuk membanggakan orang tua serta ingin bekerja menggunakan teknologi medis yang canggih di sana. Buat adik-adik yang ingin menyusul ke Jepang, jangan pernah takut karena STIKes Budi Luhur Cimahi akan selalu mendampingi dan membantu. Terima kasih yang sebesar-besarnya kepada Ketua STIKes serta seluruh Ibu dan Bapak dosen yang telah membimbing dan mendorong kami sejauh ini. Semoga STIKes Budi Luhur Cimahi selalu jaya dan membanggakan.',
            ],
            [
                'name' => 'Aulia Pasya Agnia, A.Md.Kep.',
                'title' => 'Alumni D3 Keperawatan (2016) - Penanggung Jawab Hotel Isolasi Wisma Atlet Pademangan, Jakarta',
                'program_slug' => 'd3-keperawatan',
                'program_fallback' => 6,
                'image' => null,
                'text' => 'Perkenalkan nama saya Aulia Pasya Agnia, alumni D3 Keperawatan STIKes Budi Luhur Cimahi lulusan tahun 2016. Selama kuliah, saya mendapatkan banyak pengalaman berharga, seperti menjadi role model di Jakarta Expo dan bertugas sebagai tenaga kesehatan di Konferensi Asia-Afrika 2015, serta aktif di UKM Gema Reka 078.<br><br>Terima kasih yang sebesar-besarnya kepada STIKes Budi Luhur Cimahi dan seluruh dosen atas bimbingan serta ilmunya yang sangat luar biasa. Pesan saya, keep spirit and shine, eksis itu karena prestasi, bukan karena sensasi!',
            ],
            [
                'name' => 'Eka Nur Kurniati, A.Md.Keb.',
                'title' => 'Alumni D3 Kebidanan (2020) - Rumah Sakit Manaka, Kota Odawara, Prefektur Kanagawa, Jepang',
                'program_slug' => 'd3-kebidanan',
                'program_fallback' => 9,
                'image' => null,
                'text' => 'Halo, saya Eka Nur Kurniati, alumni D3 Kebidanan STIKes Budi Luhur Cimahi lulusan tahun 2020. Saat ini saya sedang bekerja di Jepang, tepatnya di Rumah Sakit Manaka, Kota Odawara, Prefektur Kanagawa.<br><br>Selama kuliah dulu, saya sempat terkendala biaya, namun berkat bantuan para dosen Budi Luhur, alhamdulillah saya bisa lulus tepat waktu. Setelah melalui proses belajar bahasa Jepang dan penantian keberangkatan, akhirnya pada tahun 2023 saya bisa berangkat ke Jepang dan kini sudah 3 tahun lebih bekerja di sini.<br><br>Saya mengucapkan banyak terima kasih kepada STIKes Budi Luhur Cimahi serta Ibu dan Bapak dosen yang sangat men-support dan membantu saya. Semoga STIKes Budi Luhur Cimahi kedepannya semakin go international dan semakin sukses!',
            ],
            [
                'name' => 'Cecep Priyatna, A.Md.Kep.',
                'title' => 'Alumni D3 Keperawatan (2016) - Perawat di Caritas Alten Service Zentrum St. Martin, Jerman',
                'program_slug' => 'd3-keperawatan',
                'program_fallback' => 6,
                'image' => null,
                'text' => 'Perkenalkan nama saya Cecep Priyatna, alumni D3 Keperawatan STIKes Budi Luhur Cimahi angkatan 2016. Saat ini saya bekerja sebagai perawat di Caritas Alten Service Zentrum St. Martin di Jerman. Saya ingin membawa nama Indonesia harum dan terbang tinggi di tingkat internasional melalui profesi saya dalam bidang keperawatan. Terima kasih kepada STIKes Budi Luhur Cimahi yang telah membimbing kami, semoga STIKes Budi Luhur Cimahi semakin sukses dan jaya!',
            ],
            [
                'name' => 'Sinjo Ota Virginia Yasmin, A.Md.Keb.',
                'title' => 'Alumni D3 Kebidanan (2021-2022) - Bekerja sebagai Kaigo / Perawat Lansia, Jepang',
                'program_slug' => 'd3-kebidanan',
                'program_fallback' => 9,
                'image' => null,
                'text' => 'Perkenalkan nama aku Sinjo Ota Virginia Yasmin, alumni D3 Kebidanan STIKes Budi Luhur Cimahi. Saat ini aku bekerja di Jepang sebagai perawat lansia (Kaigo). Walaupun bidangnya agak berbeda dari bidan di Indonesia, alhamdulillah berkat kampus hebat ini dan tekad yang kuat, aku bisa sampai di titik sekarang. Pilihan kalian menjadi nakes sudah sangat tepat karena banyak sekali manfaatnya. Selamat buat adik-adik yang sedang Capping Day, semoga ini menjadi awal perjalanan yang sangat bagus. Tetap semangat, jangan pernah menyerah, dan teruslah berjuang. Terima kasih banyak kepada STIKes Budi Luhur Cimahi!',
            ],
            [
                'name' => 'Ina Ferayuniar, S.Kep., Ners',
                'title' => 'Alumni Prodi Pendidikan Ners (2023) - King Saud Medical City, Riyadh, Arab Saudi',
                'program_slug' => 'profesi-ners',
                'program_fallback' => 5,
                'image' => null,
                'text' => 'Selamat dan sukses untuk rekan-rekan mahasiswa yang akan menjalani sumpah profesi. Junjung tinggi etika dalam merawat pasien dan buktikan bahwa perawat Budi Luhur siap bersaing di kancah global. Terima kasih banyak, STIKes Budi Luhur Cimahi!',
            ],
            [
                'name' => 'Siti Fatir Mulu, S.Kep., Ners',
                'title' => 'Alumni Prodi Pendidikan Ners (2023) - King Saud Medical City, Riyadh, Arab Saudi',
                'program_slug' => 'profesi-ners',
                'program_fallback' => 5,
                'image' => null,
                'text' => 'Selamat atas pengangkatan sumpah bagi seluruh mahasiswa. Jadilah perawat berintegritas dan berdedikasi tinggi yang siap mengabdi di dunia global. Sukses selalu dan terima kasih kepada STIKes Budi Luhur Cimahi!',
            ],
            [
                'name' => 'Siti Holilah, S.Kep., Ners',
                'title' => 'Alumni Prodi Pendidikan Ners (2023) - King Saud Medical City, Riyadh, Arab Saudi',
                'program_slug' => 'profesi-ners',
                'program_fallback' => 5,
                'image' => null,
                'text' => 'Selamat menempuh sumpah profesi untuk adik-adik mahasiswa. Semoga kelak menjadi nakes profesional dan beretika mulia yang mengharumkan nama bangsa. Terima kasih STIKes Budi Luhur Cimahi atas bimbingannya!',
            ],
            [
                'name' => 'Uli Sulan Kemas Fadilah, S.Kep., Ners',
                'title' => 'Pemberdayaan Alumni - Dr. Sulaiman Al-Habib Hospital, Riyadh, Saudi Arabia',
                'program_slug' => 'profesi-ners',
                'program_fallback' => 5,
                'image' => 'testimonials/Y2HrC3DL8vtYG7RhVrM3TuZX4UXENuRoKO3hDrHA.webp',
                'text' => 'Berkat jalur Bidikmisi dan dukungan kampus, saya bisa berkuliah di tengah keterbatasan ekonomi. Fasilitas dan program go international dari STIKes Budi Luhur Cimahi akhirnya mewujudkan impian saya berkarier di luar negeri. Terima kasih kepada STIKes Budi Luhur Cimahi dan para dosen atas bimbingannya!',
            ],
        ];

        $hasContent = Schema::hasColumn('testimonies', 'content');
        $hasDescription = Schema::hasColumn('testimonies', 'description');
        $hasProgramId = Schema::hasColumn('testimonies', 'program_id');
        $hasHome = Schema::hasColumn('testimonies', 'home');
        $hasFakultasDisplay = Schema::hasColumn('testimonies', 'fakultas_display');
        $hasUserId = Schema::hasColumn('testimonies', 'user_id');

        $now = now();
        $rows = [];

        foreach ($items as $index => $item) {
            $timestamp = $now->copy()->subMinutes(count($items) - $index);
            $row = [
                'name' => $item['name'],
                'title' => $item['title'],
                'slug' => Str::slug($item['name']),
                'image' => $item['image'],
                'yt_link' => null,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];

            if ($hasContent) {
                $row['content'] = $item['text'];
            }
            if ($hasDescription) {
                $row['description'] = $item['text'];
            }
            if ($hasProgramId) {
                $row['program_id'] = $resolveProgramId($item['program_slug'], $item['program_fallback']);
            }
            if ($hasHome) {
                $row['home'] = '1';
            }
            if ($hasFakultasDisplay) {
                $row['fakultas_display'] = '1';
            }
            if ($hasUserId) {
                $row['user_id'] = $defaultUserId;
            }

            $rows[] = $row;
        }

        DB::transaction(function () use ($rows) {
            DB::table('testimonies')->delete();
            DB::table('testimonies')->insert($rows);
        });

        $ver = (int) Cache::get('api_cache_version', 1);
        Cache::put('api_cache_version', $ver + 1, 2592000);

        if ($this->command) {
            $this->command->info('Berhasil mengganti seluruh data testimoni dengan ' . count($rows) . ' testimoni baru.');
        }

        return count($rows);
    }
}
