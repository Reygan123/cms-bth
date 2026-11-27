#!/usr/bin/env bash
set -euo pipefail

# Script untuk mengganti seluruh data testimoni di server tanpa upload SQL manual.
#
# Cara 1 (langsung di dalam folder cms-bth di server):
#   bash update-testimonies.sh
#
# Cara 2 (dari laptop/lokal via SSH ke server):
#   bash update-testimonies.sh user@server /path/ke/cms-bth

if [ "$#" -ge 2 ]; then
  SSH_TARGET="$1"
  REMOTE_DIR="$2"
  echo ">>> Menghubungi server ${SSH_TARGET} (${REMOTE_DIR})..."
  ssh "${SSH_TARGET}" "cd '${REMOTE_DIR}' && git pull && php artisan testimoni:sync && php artisan optimize:clear"
  echo ">>> Selesai update testimoni di server!"
  exit 0
fi

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "${SCRIPT_DIR}"

if [ -d ".git" ]; then
  echo ">>> Menarik update kode terbaru (git pull)..."
  git pull || true
fi

echo ">>> Menjalankan sinkronisasi data testimoni..."
php artisan testimoni:sync

echo ">>> Membersihkan cache Laravel..."
php artisan optimize:clear

echo ">>> Selesai! Semua data testimoni di database sudah diperbarui."
