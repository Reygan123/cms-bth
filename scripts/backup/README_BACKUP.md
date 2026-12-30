# Panduan Setup Backup Harian Otomatis — PMB STIKes Budi Luhur Cimahi

Script ini mengamankan seluruh data **CMS PMB STIKes Budi Luhur Cimahi (`cms-pmb-stikes`)** secara otomatis setiap hari pukul **02:00 WIB** dengan retensi **14 hari** di lokal VPS (`/var/backups/pmb-stikes/`).

### Isi Setiap Snapshot Backup
- `db_<nama_db>_<timestamp>.sql.gz` : Dump penuh database MySQL (`--single-transaction --no-tablespaces`, aman untuk user non-root & tidak mengunci tabel).
- `storage_public_<timestamp>.tar.gz` : Seluruh isi `storage/app/public/` (gambar prodi, fasilitas, berita, testimoni, poster popup, PDF biaya & akreditasi).
- `env_<timestamp>.bak` : Salinan file `.env` (permission `600`).
- `SHA256SUMS.txt` : Checksum untuk memvalidasi integritas file saat restore.

> Kredensial database dibaca otomatis dari `/var/www/cms-pmb-stikes/.env` dan ditulis ke file sementara dengan `chmod 600` (tidak disimpan di dalam script/Git).

---

## Langkah 1: Beri Izin Eksekusi & Uji Backup Manual

Jalankan di SSH server:

```bash
cd /var/www/cms-pmb-stikes
chmod +x scripts/backup/backup-pmb.sh scripts/backup/restore-pmb.sh

# Jalankan uji backup pertama
sudo ./scripts/backup/backup-pmb.sh
```

Periksa hasilnya:
```bash
# Lihat folder snapshot lokal
ls -lh /var/backups/pmb-stikes/

# Lihat log proses
tail -n 30 /var/log/pmb-stikes-backup.log
```

---

## Langkah 2: Atur Timezone & Cron Harian Jam 02:00 WIB

Pastikan timezone VPS memakai **Asia/Jakarta (WIB)**:

```bash
sudo timedatectl set-timezone Asia/Jakarta
timedatectl
```

Buka crontab:

```bash
sudo crontab -e
```

Tambahkan baris ini di paling bawah:

```cron
0 2 * * * /bin/bash /var/www/cms-pmb-stikes/scripts/backup/backup-pmb.sh
```

Cek bahwa cron sudah tersimpan:
```bash
sudo crontab -l
```

---

## Langkah 3: Cek Log & Cara Restore

### Cek Log Harian
```bash
tail -n 50 /var/log/pmb-stikes-backup.log
```

### Lihat Daftar Snapshot Backup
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

# Ikut restore file .env
sudo ./scripts/backup/restore-pmb.sh /var/backups/pmb-stikes/2026-12-30_020001 --with-env
```

Script restore otomatis memverifikasi `SHA256SUMS.txt`, meminta konfirmasi ketik `RESTORE`, mencadangkan `storage/app/public` lama ke `public.pre-restore.<timestamp>`, menjaga ownership `www-data`, dan menjalankan `php artisan optimize:clear`.

---

## Opsional: Rotasi File Log (`logrotate`)

Agar `/var/log/pmb-stikes-backup.log` tidak membengkak:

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

## Opsional: Aktifkan Sync Cloud Off-site (Nanti Jika Dibutuhkan)

Secara default `ENABLE_GDRIVE=0` (backup lokal VPS saja). Jika suatu saat ingin sekalian kirim ke cloud (**Backblaze B2**, **MEGA**, atau **Google Drive** via `rclone`), cukup ubah baris cron menjadi:

```cron
0 2 * * * ENABLE_GDRIVE=1 RCLONE_REMOTE=nama_remote:Backups/PMB-STIKes /bin/bash /var/www/cms-pmb-stikes/scripts/backup/backup-pmb.sh
```

Untuk restore langsung dari cloud:
```bash
sudo RCLONE_REMOTE=nama_remote:Backups/PMB-STIKes ./scripts/backup/restore-pmb.sh --from-gdrive 2026-12-30_020001
```
