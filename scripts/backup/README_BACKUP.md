# Panduan Setup Backup Harian Otomatis (VPS + Google Drive)

Script ini mengamankan seluruh data **CMS PMB STIKes Budi Luhur Cimahi (`cms-bth`)** secara otomatis setiap hari pukul **02:00 WIB** dengan retensi **14 hari** di dua tempat sekaligus:

1. **Lokal VPS:** `/var/backups/pmb-stikes/YYYY-MM-DD_HHMMSS/`
2. **Google Drive:** `Backups/PMB-STIKes/YYYY-MM-DD_HHMMSS/` (melalui `rclone`)

### Isi Setiap Snapshot Backup
- `db_<nama_db>_<timestamp>.sql.gz` : Dump penuh database MySQL (`--single-transaction --no-tablespaces`, aman tanpa mengunci tabel).
- `storage_public_<timestamp>.tar.gz` : Seluruh isi `storage/app/public/` (gambar prodi, fasilitas, berita, testimoni, poster popup, PDF biaya & akreditasi).
- `env_<timestamp>.bak` : Salinan file `.env` (permission `600`).
- `SHA256SUMS.txt` : Checksum untuk memvalidasi integritas file saat restore.

> Kredensial database dibaca otomatis dari `.env` server dan ditulis ke file sementara dengan `chmod 600` (tidak disimpan di dalam script/Git).

---

## Langkah 1: Instal `rclone` di VPS Ubuntu

Login ke SSH server lalu jalankan:

```bash
sudo apt update && sudo apt install -y rclone
rclone version
```

---

## Langkah 2: Hubungkan `rclone` ke Google Drive Anda

Karena VPS Ubuntu tidak memiliki browser, gunakan alur *headless authorization*:

1. **Di VPS (SSH):** jalankan:
   ```bash
   rclone config
   ```
   - Ketik `n` (New remote)
   - Name: `gdrive` *(penting: nama default di script adalah `gdrive`)*
   - Storage: pilih **Google Drive** (ketik `drive`)
   - `client_id` & `client_secret`: tekan **Enter** (biarkan kosong untuk default)
   - `scope`: pilih `1` (`drive` — full access)
   - `service_account_file`: tekan **Enter**
   - `Edit advanced config?`: ketik `n`
   - `Use web browser to automatically authenticate?`: ketik **`n`**
   - `rclone` akan menampilkan perintah seperti:
     ```text
     rclone authorize "drive" "eyJ..."
     ```

2. **Di PC Windows Anda (lokal):**
   - Instal `rclone` sementara (via `winget install Rclone.Rclone` atau unduh dari https://rclone.org/downloads/).
   - Jalankan perintah `rclone authorize "drive" "..."` yang muncul dari VPS tadi.
   - Browser akan terbuka → login dengan akun Google langganan Google Drive Anda → klik **Allow / Izinkan**.
   - Salin token JSON (`{"access_token": ...}`) yang muncul di terminal Windows.

3. **Kembali ke VPS (SSH):**
   - Paste token JSON tersebut ke prompt `config_token>`.
   - `Configure this as a Shared Drive (Team Drive)?`: ketik `n`
   - Ketik `y` (simpan), lalu `q` (keluar).

4. **Verifikasi koneksi:**
   ```bash
   rclone lsd gdrive:
   ```
   Jika muncul daftar folder Google Drive Anda tanpa error, koneksi berhasil.

---

## Langkah 3: Beri Izin Eksekusi & Uji Backup Manual

Masuk ke folder CMS di server (sesuaikan path):

```bash
cd /path/ke/folder/cms-stikes-pmb
chmod +x scripts/backup/backup-pmb.sh scripts/backup/restore-pmb.sh

# Uji coba pertama kali
sudo ./scripts/backup/backup-pmb.sh
```

Periksa hasilnya:
```bash
# 1. Lihat isi backup lokal
ls -lh /var/backups/pmb-stikes/

# 2. Lihat log proses
tail -n 30 /var/log/pmb-stikes-backup.log

# 3. Pastikan file sudah masuk ke Google Drive
rclone ls gdrive:Backups/PMB-STIKes/
```

---

## Langkah 4: Atur Timezone & Cron Harian Jam 02:00 WIB

Pastikan timezone VPS memakai **Asia/Jakarta (WIB)**:

```bash
sudo timedatectl set-timezone Asia/Jakarta
timedatectl
```

Buka crontab (pakai `sudo crontab -e` agar script bisa menulis ke `/var/backups/pmb-stikes` dan `/var/log/pmb-stikes-backup.log`):

```bash
sudo crontab -e
```

Tambahkan baris berikut di paling bawah (ganti `/path/ke/folder/cms-stikes-pmb` dengan path asli di server):

```cron
0 2 * * * /bin/bash /path/ke/folder/cms-stikes-pmb/scripts/backup/backup-pmb.sh
```

> **Catatan penting:** Jika `rclone config` tadi dijalankan sebagai user non-root (misalnya user `ubuntu`), arahkan cron ke file config rclone milik user tersebut:
> ```cron
> 0 2 * * * RCLONE_CONFIG=/home/ubuntu/.config/rclone/rclone.conf /bin/bash /path/ke/folder/cms-stikes-pmb/scripts/backup/backup-pmb.sh
> ```
> (Atau jalankan `sudo rclone config` saat Langkah 2 agar config otomatis tersimpan di `/root/.config/rclone/rclone.conf`.)

---

## Langkah 5: Cara Cek Log & Melakukan Restore

### Cek Log Harian
```bash
tail -n 50 /var/log/pmb-stikes-backup.log
```

### Lihat Daftar Snapshot (Lokal & Google Drive)
```bash
sudo ./scripts/backup/restore-pmb.sh --list
```

### Restore dari Backup Lokal
```bash
# Restore penuh (Database + Gambar/PDF)
sudo ./scripts/backup/restore-pmb.sh /var/backups/pmb-stikes/2026-12-30_020001

# Hanya database
sudo ./scripts/backup/restore-pmb.sh /var/backups/pmb-stikes/2026-12-30_020001 --db-only

# Hanya gambar & dokumen PDF
sudo ./scripts/backup/restore-pmb.sh /var/backups/pmb-stikes/2026-12-30_020001 --storage-only

# Ikut restore .env
sudo ./scripts/backup/restore-pmb.sh /var/backups/pmb-stikes/2026-12-30_020001 --with-env
```

### Restore Langsung dari Google Drive (misal jika VPS ganti baru)
```bash
sudo ./scripts/backup/restore-pmb.sh --from-gdrive 2026-12-30_020001
```

Script restore otomatis memverifikasi `SHA256SUMS.txt`, meminta konfirmasi ketik `RESTORE`, mencadangkan `storage/app/public` lama ke `public.pre-restore.<timestamp>`, menjaga permission `www-data`, dan menjalankan `php artisan optimize:clear`.

---

## Opsional: Rotasi File Log (`logrotate`)

Agar `/var/log/pmb-stikes-backup.log` tidak membengkak bertahun-tahun:

```bash
sudo tee /etc/logrotate.d/pmb-stikes-backup >/dev/null <<'EOF'
/var/log/pmb-stikes-backup.log {
    monthly
    rotate 6
    compress
    missingok
    notifempty
}
EOF
```

---

## Variabel Konfigurasi (Opsional)

Default dapat diubah lewat environment variable tanpa mengedit script:
- `APP_DIR` : lokasi root Laravel CMS (default otomatis 2 level di atas folder `scripts/backup/`).
- `BACKUP_ROOT` : default `/var/backups/pmb-stikes`.
- `RETENTION_DAYS` : default `14`.
- `ENABLE_GDRIVE` : `1` (aktif) atau `0` (lokal saja).
- `RCLONE_REMOTE` : default `gdrive:Backups/PMB-STIKes`.
- `LOG_FILE` : default `/var/log/pmb-stikes-backup.log`.
