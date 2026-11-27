#!/bin/bash
# ==============================================================================
# SCRIPT SINKRONISASI TESTIMONI BARU STIKES BUDI LUHUR CIMAHI
# Dijalankan langsung di terminal server SSH: bash update_testimoni_server.sh
# ==============================================================================

set -e

echo "=========================================================="
echo "  MEMULAI UPDATE DATA TESTIMONI BARU (15 ALUMNI)"
echo "=========================================================="

# 1. Update CMS STIKES (Univ)
if [ -d "/var/www/cms-stikes" ]; then
    echo ""
    echo ">> [1/2] Memproses CMS STIKES (/var/www/cms-stikes)..."
    cd /var/www/cms-stikes
    if [ -f "sync_testimoni.php" ]; then
        php sync_testimoni.php
    else
        php artisan db:seed --class=Database\\Seeders\\TestimonialSeeder --force
        php artisan optimize:clear
    fi
elif [ -f "sync_testimoni.php" ]; then
    echo ""
    echo ">> Menjalankan sync_testimoni.php di direktori saat ini..."
    php sync_testimoni.php
fi

# 2. Update CMS PMB
if [ -d "/var/www/cms-pmb-stikes" ]; then
    echo ""
    echo ">> [2/2] Memproses CMS PMB (/var/www/cms-pmb-stikes)..."
    cd /var/www/cms-pmb-stikes
    if [ -f "sync_testimoni.php" ]; then
        php sync_testimoni.php
    else
        php artisan db:seed --class=Database\\Seeders\\TestimonySeeder --force
        php artisan optimize:clear
    fi
fi

echo ""
echo "=========================================================="
echo "  SELESAI! SEMUA 15 TESTIMONI BARU BERHASIL DIUPDATE!"
echo "=========================================================="
