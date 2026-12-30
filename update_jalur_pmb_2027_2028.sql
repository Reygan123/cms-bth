-- ==============================================================================
-- SCRIPT SQL UPDATE & INPUT DATA JALUR PENDAFTARAN + FAQ PMB TA 2027/2028
-- Institusi : STIKes Budi Luhur Cimahi
-- Target DB : MySQL / MariaDB (CMS Admisi - cms-bth)
-- Catatan   :
--   1. Aman dijalankan berulang (idempoten) pada MySQL 5.7/8.0 & MariaDB.
--   2. Menambahkan kolom detail registrations (title1..3, description1..3,
--      image1..3) jika belum ada di server agar halaman /jalur/:slug lengkap.
--   3. Memperbarui 3 jalur lama (id=1,2,3) dan menambahkan 3 jalur baru (total 6)
--      beserta relasi prodi (registration_programs) dan 4 FAQ resmi.
-- ==============================================================================

-- ------------------------------------------------------------------------------
-- BAGIAN 1: Pastikan kolom yang hilang pada `registrations` & `faqs` tersedia
-- ------------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_add_col_if_missing;
DELIMITER $$
CREATE PROCEDURE sp_add_col_if_missing(
    IN p_table_name VARCHAR(64),
    IN p_col_name   VARCHAR(64),
    IN p_col_def    VARCHAR(255)
)
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = p_table_name
          AND COLUMN_NAME = p_col_name
    ) THEN
        SET @sql_stmt = CONCAT('ALTER TABLE `', p_table_name, '` ADD COLUMN `', p_col_name, '` ', p_col_def);
        PREPARE stmt FROM @sql_stmt;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$
DELIMITER ;

CALL sp_add_col_if_missing('registrations', 'title1', 'TEXT NULL AFTER `content`');
CALL sp_add_col_if_missing('registrations', 'title2', 'TEXT NULL AFTER `title1`');
CALL sp_add_col_if_missing('registrations', 'title3', 'TEXT NULL AFTER `title2`');
CALL sp_add_col_if_missing('registrations', 'description1', 'LONGTEXT NULL AFTER `title3`');
CALL sp_add_col_if_missing('registrations', 'description2', 'LONGTEXT NULL AFTER `description1`');
CALL sp_add_col_if_missing('registrations', 'description3', 'LONGTEXT NULL AFTER `description2`');
CALL sp_add_col_if_missing('registrations', 'image1', 'TEXT NULL AFTER `description3`');
CALL sp_add_col_if_missing('registrations', 'image2', 'TEXT NULL AFTER `image1`');
CALL sp_add_col_if_missing('registrations', 'image3', 'TEXT NULL AFTER `image2`');

CALL sp_add_col_if_missing('faqs', 'id_kategori', 'INT NULL AFTER `id`');

DROP PROCEDURE IF EXISTS sp_add_col_if_missing;

-- ------------------------------------------------------------------------------
-- BAGIAN 2: Transaksi Update & Insert 6 Jalur Pendaftaran TA 2027/2028
-- ------------------------------------------------------------------------------
START TRANSACTION;

-- 1) Update ID=1 -> Jalur Beasiswa PMDK (Akademik & Non-Akademik)
UPDATE `registrations`
SET
    `name`         = 'Jalur Beasiswa PMDK (Akademik & Non-Akademik)',
    `slug`         = 'jalur-beasiswa-pmdk',
    `start_date`   = '2026-12-01',
    `end_date`     = '2027-03-31',
    `start_time`   = '08:00:00',
    `end_time`     = '23:59:59',
    `description`  = 'Bebas Tes Tulis • Diskon s.d. 30% (Gelombang 1)',
    `content`      = 'Apresiasi khusus bagi siswa berprestasi akademik maupun kejuaraan non-akademik agar dapat diterima lebih cepat tanpa melalui ujian tulis online (CBT).',
    `title1`       = 'Tentang Jalur Beasiswa PMDK TA 2027/2028',
    `description1` = '<p>Jalur Penelusuran Minat dan Kemampuan (PMDK) ditujukan bagi lulusan SMA/SMK/MA sederajat berprestasi di bidang akademik maupun non-akademik untuk berkuliah pada program D3 &amp; S1 Keperawatan dan Kebidanan tanpa mengikuti tes tulis CBT.</p>',
    `title2`       = 'Keunggulan & Benefit Jalur PMDK',
    `description2` = '<p>Bebas ujian tulis (CBT), keringanan biaya pendaftaran/pendidikan, serta kesempatan memperoleh <strong>potongan pelunasan 30%</strong> biaya Semester 1 pada Gelombang 1 (1 Desember 2026 – 31 Maret 2027).</p>',
    `title3`       = 'Persyaratan Utama Jalur PMDK',
    `description3` = '<ul><li>Lulusan SMA/SMK/MA sederajat (maksimal 2 tahun gap year).</li><li>Prestasi Akademik: Peringkat 10 besar kelas XI–XII (melampirkan fotokopi/scan rapor).</li><li>Prestasi Non-Akademik: Juara 1–3 minimal tingkat Kabupaten/Kota (melampirkan piagam/sertifikat resmi).</li><li>Mengikuti verifikasi berkas, tes kesehatan, dan wawancara.</li></ul>',
    `cta`          = 'Ajukan Jalur PMDK',
    `link`         = 'https://pendaftaran.stikesbudiluhurcimahi.ac.id/login',
    `pricing`      = 'Potongan s.d. 30% (Gelombang 1)',
    `status`       = 'Aktif',
    `updated_at`   = NOW()
WHERE `id` = 1;

-- 2) Update ID=2 -> Jalur Reguler (Gelombang 1)
UPDATE `registrations`
SET
    `name`         = 'Jalur Reguler (Gelombang 1)',
    `slug`         = 'jalur-reguler',
    `start_date`   = '2026-12-01',
    `end_date`     = '2027-03-31',
    `start_time`   = '08:00:00',
    `end_time`     = '23:59:59',
    `description`  = 'Paling Diminati • Semester Ganjil TA 2027/2028',
    `content`      = 'Jalur seleksi umum untuk lulusan SMA/SMK/MA sederajat yang ingin berkuliah penuh waktu (Senin–Jumat) pada program studi D3/S1 Keperawatan dan Kebidanan.',
    `title1`       = 'Tentang Jalur Reguler TA 2027/2028',
    `description1` = '<p>Jalur Reguler dibuka dalam 3 gelombang (Gelombang 1: 1 Des 2026 – 31 Mar 2027, Gelombang 2: Apr – Mei 2027, Gelombang 3: Jun – Agu 2027). Pendaftar kelas XII dapat menggunakan rapor semester 5 atau surat keterangan aktif sekolah.</p>',
    `title2`       = 'Keunggulan & Benefit Jalur Reguler',
    `description2` = '<p>Biaya kuliah transparan &amp; all-in (fasilitas laboratorium, praktikum, sertifikasi, dan TOEFL), skema cicilan 6 bulan, serta <strong>potongan pelunasan awal 15% di Gelombang 1</strong> (10% di Gelombang 2, 5% di Gelombang 3) sesuai SK No. 1432/KU/BAKEU-STIKES/XII/2026.</p>',
    `title3`       = 'Persyaratan Utama Jalur Reguler',
    `description3` = '<ul><li>Lulusan SMA/SMK/MA sederajat (maksimal 2 tahun lulusan terakhir).</li><li>Melampirkan ijazah atau rapor semester 5 / surat keterangan aktif kelas XII.</li><li>Mengikuti seleksi online (CBT), tes kesehatan, dan wawancara.</li></ul>',
    `cta`          = 'Daftar Jalur Reguler',
    `link`         = 'https://pendaftaran.stikesbudiluhurcimahi.ac.id/login',
    `pricing`      = 'Diskon Lunas 15% Gel. 1 / Cicilan 6x',
    `status`       = 'Aktif',
    `updated_at`   = NOW()
WHERE `id` = 2;

-- 3) Update ID=3 -> Jalur RPL / Alih Jenjang / Non-Reguler (Kelas Karyawan)
UPDATE `registrations`
SET
    `name`         = 'Jalur RPL / Alih Jenjang / Non-Reguler (Kelas Karyawan)',
    `slug`         = 'jalur-rpl-alih-jenjang',
    `start_date`   = '2027-01-16',
    `end_date`     = '2027-03-31',
    `start_time`   = '08:00:00',
    `end_time`     = '23:59:59',
    `description`  = 'Kuliah Sambil Bekerja • Mulai 16 Januari 2027 (Semester Genap)',
    `content`      = 'Jalur lanjutan khusus lulusan D3 Keperawatan/Kebidanan atau tenaga kesehatan aktif yang ingin meningkatkan jenjang pendidikan ke S1 tanpa mengganggu jam kerja.',
    `title1`       = 'Tentang Jalur RPL / Alih Jenjang Kelas Karyawan',
    `description1` = '<p>Program lanjutan Semester Genap mulai <strong>16 Januari 2027</strong> bagi lulusan D3 Keperawatan atau D3 Kebidanan serta praktisi kesehatan aktif dengan jadwal kuliah fleksibel (Kamis – Sabtu).</p>',
    `title2`       = 'Keunggulan & Benefit Kelas RPL / Karyawan',
    `description2` = '<p>Perkuliahan fleksibel (Kamis – Sabtu), masa studi lebih efisien melalui konversi SKS jalur Rekognisi Pembelajaran Lampau (RPL), serta dukungan skema cicilan biaya kuliah bulanan yang ringan.</p>',
    `title3`       = 'Persyaratan Utama Jalur RPL / Alih Jenjang',
    `description3` = '<ul><li>Lulusan D3 sesuai rumpun prodi terkait (D3 Keperawatan atau D3 Kebidanan).</li><li>Melampirkan scan ijazah dan transkrip nilai D3.</li><li>Melampirkan bukti pengalaman kerja untuk pengakuan/konversi SKS jalur RPL.</li></ul>',
    `cta`          = 'Konsultasi & Daftar Kelas RPL',
    `link`         = 'https://pendaftaran.stikesbudiluhurcimahi.ac.id/login',
    `pricing`      = 'Skema Cicilan Bulanan Fleksibel',
    `status`       = 'Aktif',
    `updated_at`   = NOW()
WHERE `id` = 3;

-- 4) Insert / Update Jalur Beasiswa Tahfidz Al-Qur'an
INSERT INTO `registrations`
    (`name`, `slug`, `start_date`, `end_date`, `start_time`, `end_time`, `description`, `content`,
     `title1`, `description1`, `title2`, `description2`, `title3`, `description3`,
     `cta`, `link`, `pricing`, `status`, `created_at`, `updated_at`)
SELECT
    'Jalur Beasiswa Tahfidz Al-Qur\'an',
    'jalur-beasiswa-tahfidz',
    '2026-12-01',
    '2027-03-31',
    '08:00:00',
    '23:59:59',
    'Beasiswa Institusi • Kuota Terbatas (Gelombang 1)',
    'Program beasiswa unggulan STIKes Budi Luhur Cimahi sebagai bentuk penghargaan bagi calon tenaga kesehatan penghafal Al-Qur\'an.',
    'Tentang Jalur Beasiswa Tahfidz Al-Qur\'an',
    '<p>Beasiswa khusus institusi yang dibuka mulai Gelombang 1 (1 Desember 2026 – 31 Maret 2027) bagi calon mahasiswa penghafal Al-Qur\'an yang ingin menempuh pendidikan di bidang Keperawatan maupun Kebidanan.</p>',
    'Keunggulan & Benefit Beasiswa Tahfidz',
    '<p>Keringanan biaya pendidikan/SPP serta kesempatan memperoleh <strong>potongan pelunasan 30%</strong> biaya Semester 1 pada Gelombang 1.</p>',
    'Persyaratan Utama Beasiswa Tahfidz',
    '<ul><li>Lulusan SMA/SMK/MA sederajat.</li><li>Memiliki hafalan Al-Qur\'an minimal 1–5 juz mutqin (dibuktikan sertifikat/surat keterangan &amp; uji hafalan).</li><li>Mengikuti verifikasi administrasi dan wawancara.</li></ul>',
    'Daftar Jalur Tahfidz',
    'https://pendaftaran.stikesbudiluhurcimahi.ac.id/login',
    'Keringanan SPP & Diskon 30% (Gel. 1)',
    'Aktif',
    NOW(),
    NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM `registrations` WHERE `slug` = 'jalur-beasiswa-tahfidz'
);

-- 5) Insert / Update Jalur KIP-Kuliah (Beasiswa Pemerintah)
INSERT INTO `registrations`
    (`name`, `slug`, `start_date`, `end_date`, `start_time`, `end_time`, `description`, `content`,
     `title1`, `description1`, `title2`, `description2`, `title3`, `description3`,
     `cta`, `link`, `pricing`, `status`, `created_at`, `updated_at`)
SELECT
    'Jalur KIP-Kuliah (Beasiswa Pemerintah)',
    'jalur-kip-kuliah',
    '2027-06-01',
    '2027-08-31',
    '08:00:00',
    '23:59:59',
    'Buka Gelombang 3 (Juni 2027) • Khusus Reguler',
    'Fasilitas bantuan biaya pendidikan dari pemerintah (Kemendikbudristek/LLDIKTI) dengan kuota terbatas khusus bagi pendaftar Program Reguler.',
    'Tentang Jalur KIP-Kuliah TA 2027/2028',
    '<p>Peminat KIP-Kuliah sangat tinggi sementara kuota dari pemerintah terbatas dan cepat terisi. Pendaftaran resmi dibuka pada <strong>Gelombang 3 (Juni – Agustus 2027)</strong>, namun calon pendaftar dianjurkan menyiapkan dokumen serta validasi kelayakan Desil sejak awal.</p>',
    'Ketentuan & Keunggulan KIP-Kuliah',
    '<p>Bantuan biaya pendidikan resmi dari pemerintah khusus untuk Program Reguler (D3/S1 Keperawatan dan Kebidanan). Bagi calon mahasiswa kelas non-reguler/karyawan tersedia alternatif skema cicilan bulanan ringan.</p>',
    'Persyaratan Utama Jalur KIP-Kuliah',
    '<ul><li>Khusus lulusan SMA/SMK/MA sederajat Program Reguler (tidak berlaku untuk Non-Reguler/Karyawan).</li><li>Masuk Desil 1–4 pada sistem pemerintah; jika di atas Desil 4, wajib terdaftar sebagai penerima KIP tetap semasa SMA/sederajat (atau memiliki kartu PKH/KKS).</li><li>Wajib lulus 3 tahap seleksi: Tes Seleksi Online, Tes Kesehatan, dan Tes Wawancara.</li></ul>',
    'Masuk Waiting List & Cek Kelayakan KIP',
    'https://pendaftaran.stikesbudiluhurcimahi.ac.id/login',
    'Beasiswa Pemerintah (Kuota Terbatas)',
    'Aktif',
    NOW(),
    NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM `registrations` WHERE `slug` = 'jalur-kip-kuliah'
);

-- 6) Insert / Update Jalur Profesi Ners
INSERT INTO `registrations`
    (`name`, `slug`, `start_date`, `end_date`, `start_time`, `end_time`, `description`, `content`,
     `title1`, `description1`, `title2`, `description2`, `title3`, `description3`,
     `cta`, `link`, `pricing`, `status`, `created_at`, `updated_at`)
SELECT
    'Jalur Profesi Ners (Reguler)',
    'jalur-profesi-ners',
    '2026-12-16',
    '2027-01-20',
    '08:00:00',
    '23:59:59',
    'Dibuka 16 Des 2026 – 20 Jan 2027 • Semester Genap',
    'Tahap pendidikan profesi klinis (1 tahun) bagi lulusan S1 Keperawatan (S.Kep.) untuk meraih gelar Ns. dan kesiapan menghadapi Uji Kompetensi Nasional (UKOM).',
    'Tentang Program Profesi Ners (1 Tahun)',
    '<p>Dibuka periode <strong>16 Desember 2026 – 20 Januari 2027</strong> untuk lulusan S1 Keperawatan (S.Kep.) baik Alumni STIKes Budi Luhur Cimahi maupun Non-Alumni.</p>',
    'Keunggulan & Benefit Profesi Ners',
    '<p>Biaya pendidikan all-in (termasuk praktikum dan vaksinasi), pelatihan klinis berstandar internasional (AHA BLS, Wound Care, Post Stroke), serta kesempatan <em>international training</em> ke Filipina.</p>',
    'Persyaratan Utama Jalur Profesi Ners',
    '<ul><li>Telah lulus program S1 Keperawatan (S.Kep.) dari STIKes Budi Luhur Cimahi (Alumni) maupun perguruan tinggi lain (Non-Alumni).</li><li>Melakukan registrasi akun PMB sebesar Rp 200.000.</li><li>Mengunggah berkas ijazah dan transkrip nilai S1 Keperawatan.</li></ul>',
    'Daftar Profesi Ners Sekarang',
    'https://pendaftaran.stikesbudiluhurcimahi.ac.id/login',
    'Registrasi Rp 200.000',
    'Aktif',
    NOW(),
    NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM `registrations` WHERE `slug` = 'jalur-profesi-ners'
);

-- ------------------------------------------------------------------------------
-- BAGIAN 3: Sinkronisasi Relasi Program Studi (`registration_programs`)
-- Program ID di server:
--   4 = S1 Keperawatan, 5 = Profesi Ners, 6 = D3 Keperawatan,
--   8 = S1 Kebidanan,   9 = D3 Kebidanan, 10 = Profesi Bidan
-- ------------------------------------------------------------------------------
DELETE rp FROM `registration_programs` rp
INNER JOIN `registrations` r ON r.`id` = rp.`registration_id`
WHERE r.`slug` IN (
    'jalur-beasiswa-pmdk',
    'jalur-reguler',
    'jalur-rpl-alih-jenjang',
    'jalur-beasiswa-tahfidz',
    'jalur-kip-kuliah',
    'jalur-profesi-ners'
);

-- PMDK, Reguler, Tahfidz, KIP-Kuliah -> D3 & S1 Keperawatan/Kebidanan (4, 6, 8, 9)
INSERT INTO `registration_programs` (`program_id`, `registration_id`, `created_at`, `updated_at`)
SELECT p.`id`, r.`id`, NOW(), NOW()
FROM `registrations` r
INNER JOIN `programs` p ON p.`id` IN (4, 6, 8, 9)
WHERE r.`slug` IN (
    'jalur-beasiswa-pmdk',
    'jalur-reguler',
    'jalur-beasiswa-tahfidz',
    'jalur-kip-kuliah'
);

-- RPL / Alih Jenjang -> S1 Keperawatan (4) & S1 Kebidanan (8)
INSERT INTO `registration_programs` (`program_id`, `registration_id`, `created_at`, `updated_at`)
SELECT p.`id`, r.`id`, NOW(), NOW()
FROM `registrations` r
INNER JOIN `programs` p ON p.`id` IN (4, 8)
WHERE r.`slug` = 'jalur-rpl-alih-jenjang';

-- Profesi Ners -> Profesi Ners (5)
INSERT INTO `registration_programs` (`program_id`, `registration_id`, `created_at`, `updated_at`)
SELECT p.`id`, r.`id`, NOW(), NOW()
FROM `registrations` r
INNER JOIN `programs` p ON p.`id` IN (5)
WHERE r.`slug` = 'jalur-profesi-ners';

-- ------------------------------------------------------------------------------
-- BAGIAN 4: Input 4 FAQ Resmi Jalur & Jadwal PMB 2027/2028
-- Menggunakan lookup id_kategori Pendaftaran (fallback 1) secara aman
-- ------------------------------------------------------------------------------
SET @cat_pendaftaran = COALESCE(
    (SELECT `id` FROM `kategori_faqs` WHERE `title` LIKE '%Pendaftaran%' LIMIT 1),
    1
);
SET @cat_beasiswa = COALESCE(
    (SELECT `id` FROM `kategori_faqs` WHERE `title` LIKE '%Beasiswa%' LIMIT 1),
    @cat_pendaftaran
);

INSERT INTO `faqs` (`id_kategori`, `title`, `description`, `created_at`, `updated_at`)
SELECT @cat_pendaftaran,
       'Kapan batas akhir pendaftaran Gelombang 1?',
       '<p>Pendaftaran Gelombang 1 berlangsung mulai 1 Desember 2026 hingga 31 Maret 2027. Mendaftar di periode ini membuka peluang Beasiswa PMDK, Beasiswa Tahfidz, serta potongan pelunasan awal biaya Semester 1 sesuai ketentuan SK PMB.</p>',
       NOW(), NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM `faqs` WHERE `title` = 'Kapan batas akhir pendaftaran Gelombang 1?'
);

INSERT INTO `faqs` (`id_kategori`, `title`, `description`, `created_at`, `updated_at`)
SELECT @cat_pendaftaran,
       'Siswa kelas XII yang belum punya ijazah, apakah sudah bisa mendaftar?',
       '<p>Bisa. Pendaftar kelas XII dapat menggunakan rapor semester terakhir atau surat keterangan aktif dari sekolah untuk mengamankan kuota Gelombang 1, sementara ijazah dapat menyusul setelah kelulusan.</p>',
       NOW(), NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM `faqs` WHERE `title` = 'Siswa kelas XII yang belum punya ijazah, apakah sudah bisa mendaftar?'
);

INSERT INTO `faqs` (`id_kategori`, `title`, `description`, `created_at`, `updated_at`)
SELECT @cat_beasiswa,
       'Kapan jalur KIP-Kuliah dibuka dan apakah berlaku untuk Kelas Karyawan?',
       '<p>Jalur KIP-Kuliah dibuka pada Gelombang 3 (mulai Juni 2027) dan sesuai regulasi pemerintah hanya berlaku untuk Program Reguler. Bagi calon mahasiswa Program Non-Reguler/Karyawan, tersedia solusi cicilan biaya kuliah bulanan yang ringan dan fleksibel.</p>',
       NOW(), NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM `faqs` WHERE `title` = 'Kapan jalur KIP-Kuliah dibuka dan apakah berlaku untuk Kelas Karyawan?'
);

INSERT INTO `faqs` (`id_kategori`, `title`, `description`, `created_at`, `updated_at`)
SELECT @cat_beasiswa,
       'Apakah pendaftar di atas Desil 4 masih bisa mendaftar KIP-Kuliah?',
       '<p>Bisa, dengan ketentuan wajib memiliki status terdaftar sebagai penerima KIP tetap pada masa SMA/sederajat serta lulus 3 tahap seleksi (tes online, kesehatan, dan wawancara).</p>',
       NOW(), NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM `faqs` WHERE `title` = 'Apakah pendaftar di atas Desil 4 masih bisa mendaftar KIP-Kuliah?'
);

COMMIT;
