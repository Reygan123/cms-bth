#!/usr/bin/env bash
# ==============================================================================
# Script Restore - CMS PMB STIKes Budi Luhur Cimahi (cms-pmb-stikes)
# Mendukung restore dari folder lokal VPS maupun unduh langsung dari Google Drive.
# ==============================================================================

set -Eeuo pipefail
umask 077

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_DIR="${APP_DIR:-$(cd "${SCRIPT_DIR}/../.." && pwd)}"
BACKUP_ROOT="${BACKUP_ROOT:-/var/backups/pmb-stikes}"
RCLONE_REMOTE="${RCLONE_REMOTE:-gdrive:Backups/PMB-STIKes}"

MYSQL_CNF=""

cleanup() {
    if [[ -n "${MYSQL_CNF}" && -f "${MYSQL_CNF}" ]]; then
        rm -f "${MYSQL_CNF}"
    fi
}
trap cleanup EXIT

usage() {
    cat <<'EOF'
Penggunaan:
  ./restore-pmb.sh --list
  ./restore-pmb.sh /var/backups/pmb-stikes/YYYY-MM-DD_HHMMSS [opsi]
  ./restore-pmb.sh --from-gdrive YYYY-MM-DD_HHMMSS [opsi]

Opsi:
  --db-only       Hanya restore database MySQL
  --storage-only  Hanya restore folder storage/app/public (gambar & PDF)
  --with-env      Ikut restore file .env (membuat cadangan .env lama terlebih dahulu)
  --yes           Lewati konfirmasi interaktif
  --list          Tampilkan daftar backup yang tersedia (lokal & Google Drive)
  -h, --help      Tampilkan bantuan ini
EOF
}

get_env_val() {
    local key="$1"
    local env_path="${APP_DIR}/.env"
    local line=""

    line="$(grep -E "^[[:space:]]*${key}=" "${env_path}" | tail -n 1 || true)"
    if [[ -z "${line}" ]]; then
        echo ""
        return 0
    fi

    local val="${line#*=}"
    val="${val%$'\r'}"
    val="${val#"${val%%[![:space:]]*}"}"
    val="${val%"${val##*[![:space:]]}"}"

    if [[ "${val}" == \"*\" && "${val}" == *\" ]]; then
        val="${val:1:${#val}-2}"
    elif [[ "${val}" == \'*\' && "${val}" == *\' ]]; then
        val="${val:1:${#val}-2}"
    fi

    printf '%s' "${val}"
}

list_backups() {
    echo "=== Backup Lokal (${BACKUP_ROOT}) ==="
    if [[ -d "${BACKUP_ROOT}" ]]; then
        find "${BACKUP_ROOT}" -mindepth 1 -maxdepth 1 -type d -name "20*" -printf "%f\n" | sort -r || echo "(kosong)"
    else
        echo "(folder belum ada)"
    fi

    echo ""
    echo "=== Backup Google Drive (${RCLONE_REMOTE}) ==="
    if command -v rclone >/dev/null 2>&1; then
        local remote_prefix="${RCLONE_REMOTE%%:*}:"
        if rclone listremotes | grep -qxF "${remote_prefix}"; then
            rclone lsf "${RCLONE_REMOTE}" --dirs-only | sed 's:/*$::' | sort -r || echo "(kosong)"
        else
            echo "(remote ${remote_prefix} belum dikonfigurasi)"
        fi
    else
        echo "(rclone belum terinstal)"
    fi
}

if [[ $# -eq 0 ]]; then
    usage
    exit 1
fi

FROM_GDRIVE=0
GDRIVE_SNAP=""
BACKUP_DIR=""
DO_DB=1
DO_STORAGE=1
DO_ENV=0
AUTO_YES=0

while [[ $# -gt 0 ]]; do
    case "$1" in
        --list)
            list_backups
            exit 0
            ;;
        --from-gdrive)
            FROM_GDRIVE=1
            GDRIVE_SNAP="${2:-}"
            if [[ -z "${GDRIVE_SNAP}" ]]; then
                echo "ERROR: Harap isi nama snapshot setelah --from-gdrive (contoh: 2026-12-30_020001)."
                exit 1
            fi
            shift 2
            ;;
        --db-only)
            DO_DB=1
            DO_STORAGE=0
            shift
            ;;
        --storage-only)
            DO_DB=0
            DO_STORAGE=1
            shift
            ;;
        --with-env)
            DO_ENV=1
            shift
            ;;
        --yes)
            AUTO_YES=1
            shift
            ;;
        -h|--help)
            usage
            exit 0
            ;;
        -*)
            echo "ERROR: Opsi tidak dikenal: $1"
            usage
            exit 1
            ;;
        *)
            if [[ -z "${BACKUP_DIR}" ]]; then
                BACKUP_DIR="$1"
            else
                echo "ERROR: Argumen berlebih: $1"
                usage
                exit 1
            fi
            shift
            ;;
    esac
done

# Unduh dari Google Drive jika diminta
if [[ "${FROM_GDRIVE}" -eq 1 ]]; then
    if ! command -v rclone >/dev/null 2>&1; then
        echo "ERROR: rclone belum terinstal."
        exit 1
    fi
    BACKUP_DIR="${BACKUP_ROOT}/${GDRIVE_SNAP}"
    mkdir -p "${BACKUP_DIR}"
    echo "Mengunduh snapshot '${GDRIVE_SNAP}' dari Google Drive..."
    rclone copy "${RCLONE_REMOTE}/${GDRIVE_SNAP}" "${BACKUP_DIR}" --progress
fi

if [[ -z "${BACKUP_DIR}" || ! -d "${BACKUP_DIR}" ]]; then
    echo "ERROR: Folder backup tidak ditemukan: ${BACKUP_DIR}"
    exit 1
fi

# Verifikasi checksum SHA-256 jika tersedia
if [[ -f "${BACKUP_DIR}/SHA256SUMS.txt" ]]; then
    echo "Memverifikasi integritas checksum SHA256SUMS.txt..."
    (
        cd "${BACKUP_DIR}"
        sha256sum -c SHA256SUMS.txt
    )
    echo "OK: Checksum valid."
else
    echo "PERINGATAN: SHA256SUMS.txt tidak ditemukan di ${BACKUP_DIR}."
fi

DB_FILE="$(find "${BACKUP_DIR}" -maxdepth 1 -type f -name "db_*.sql.gz" | head -n 1 || true)"
STORAGE_FILE="$(find "${BACKUP_DIR}" -maxdepth 1 -type f -name "storage_public_*.tar.gz" | head -n 1 || true)"
ENV_FILE="$(find "${BACKUP_DIR}" -maxdepth 1 -type f -name "env_*.bak" | head -n 1 || true)"

if [[ "${DO_DB}" -eq 1 && -z "${DB_FILE}" ]]; then
    echo "ERROR: File backup database (db_*.sql.gz) tidak ditemukan di ${BACKUP_DIR}."
    exit 1
fi
if [[ "${DO_STORAGE}" -eq 1 && -z "${STORAGE_FILE}" ]]; then
    echo "ERROR: File backup storage (storage_public_*.tar.gz) tidak ditemukan di ${BACKUP_DIR}."
    exit 1
fi
if [[ "${DO_ENV}" -eq 1 && -z "${ENV_FILE}" ]]; then
    echo "ERROR: File backup .env (env_*.bak) tidak ditemukan di ${BACKUP_DIR}."
    exit 1
fi

echo ""
echo "Ringkasan Restore:"
echo "  Target APP_DIR : ${APP_DIR}"
echo "  Sumber Backup  : ${BACKUP_DIR}"
echo "  Restore DB     : $([[ "${DO_DB}" -eq 1 ]] && echo "YA ($(basename "${DB_FILE}"))" || echo "TIDAK")"
echo "  Restore Storage: $([[ "${DO_STORAGE}" -eq 1 ]] && echo "YA ($(basename "${STORAGE_FILE}"))" || echo "TIDAK")"
echo "  Restore .env   : $([[ "${DO_ENV}" -eq 1 ]] && echo "YA ($(basename "${ENV_FILE}"))" || echo "TIDAK")"
echo ""

if [[ "${AUTO_YES}" -ne 1 ]]; then
    read -r -p "PERINGATAN! Data saat ini akan ditimpa. Ketik 'RESTORE' untuk melanjutkan: " confirm
    if [[ "${confirm}" != "RESTORE" ]]; then
        echo "Restore dibatalkan."
        exit 0
    fi
fi

NOW="$(date '+%Y%m%d_%H%M%S')"

# 1. Restore .env jika diminta (dijalankan lebih dulu agar kredensial DB ikut sesuai jika diperlukan)
if [[ "${DO_ENV}" -eq 1 ]]; then
    if [[ -f "${APP_DIR}/.env" ]]; then
        cp "${APP_DIR}/.env" "${APP_DIR}/.env.pre-restore.${NOW}"
        chmod 600 "${APP_DIR}/.env.pre-restore.${NOW}"
        echo "Cadangan .env lama disimpan: ${APP_DIR}/.env.pre-restore.${NOW}"
    fi
    cp "${ENV_FILE}" "${APP_DIR}/.env"
    chmod 600 "${APP_DIR}/.env"
    echo "OK: File .env berhasil direstore."
fi

# 2. Restore Database MySQL
if [[ "${DO_DB}" -eq 1 ]]; then
    if [[ ! -f "${APP_DIR}/.env" ]]; then
        echo "ERROR: File ${APP_DIR}/.env tidak ditemukan untuk membaca kredensial DB."
        exit 1
    fi

    DB_HOST="$(get_env_val "DB_HOST")"
    DB_PORT="$(get_env_val "DB_PORT")"
    DB_DATABASE="$(get_env_val "DB_DATABASE")"
    DB_USERNAME="$(get_env_val "DB_USERNAME")"
    DB_PASSWORD="$(get_env_val "DB_PASSWORD")"
    DB_HOST="${DB_HOST:-127.0.0.1}"
    DB_PORT="${DB_PORT:-3306}"

    MYSQL_CNF="$(mktemp)"
    chmod 600 "${MYSQL_CNF}"
    cat >"${MYSQL_CNF}" <<EOF
[client]
host=${DB_HOST}
port=${DB_PORT}
user=${DB_USERNAME}
password=${DB_PASSWORD}
EOF

    echo "Merestore database '${DB_DATABASE}' dari $(basename "${DB_FILE}")..."
    gunzip -c "${DB_FILE}" | mysql --defaults-extra-file="${MYSQL_CNF}" "${DB_DATABASE}"
    echo "OK: Database '${DB_DATABASE}' berhasil direstore."
fi

# 3. Restore Storage (gambar & dokumen PDF)
if [[ "${DO_STORAGE}" -eq 1 ]]; then
    mkdir -p "${APP_DIR}/storage/app"
    if [[ -d "${APP_DIR}/storage/app/public" ]]; then
        mv "${APP_DIR}/storage/app/public" "${APP_DIR}/storage/app/public.pre-restore.${NOW}"
        echo "Cadangan storage lama disimpan: ${APP_DIR}/storage/app/public.pre-restore.${NOW}"
    fi

    echo "Mengekstrak $(basename "${STORAGE_FILE}") ke ${APP_DIR}/storage/app/..."
    tar -xzf "${STORAGE_FILE}" -C "${APP_DIR}/storage/app"

    if [[ "$(id -u)" -eq 0 ]] && id "www-data" >/dev/null 2>&1; then
        chown -R www-data:www-data "${APP_DIR}/storage/app/public"
    fi

    if [[ ! -e "${APP_DIR}/public/storage" && -f "${APP_DIR}/artisan" ]] && command -v php >/dev/null 2>&1; then
        (cd "${APP_DIR}" && php artisan storage:link || true)
    fi

    echo "OK: Storage (gambar & PDF) berhasil direstore."
fi

# 4. Bersihkan cache Laravel
if [[ -f "${APP_DIR}/artisan" ]] && command -v php >/dev/null 2>&1; then
    echo "Membersihkan cache Laravel..."
    (cd "${APP_DIR}" && php artisan optimize:clear || true)
fi

echo ""
echo "=== RESTORE SELESAI ==="
echo "Catatan: Jika hasil sudah dipastikan aman, Anda dapat menghapus folder cadangan *.pre-restore.${NOW} secara manual."
