#!/usr/bin/env bash
# ==============================================================================
# Script Backup Harian Otomatis - CMS PMB STIKes Budi Luhur Cimahi (cms-pmb-stikes)
# Backup: MySQL DB + storage/app/public (gambar & PDF) + .env + SHA256SUMS
# Tujuan: Lokal VPS (/var/backups/pmb-stikes) [opsional sync cloud via rclone]
# Retensi: 14 hari (lokal & Google Drive)
# ==============================================================================

set -Eeuo pipefail
umask 077

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
APP_DIR="${APP_DIR:-$(cd "${SCRIPT_DIR}/../.." && pwd)}"
BACKUP_ROOT="${BACKUP_ROOT:-/var/backups/pmb-stikes}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
ENABLE_GDRIVE="${ENABLE_GDRIVE:-0}"
RCLONE_REMOTE="${RCLONE_REMOTE:-gdrive:Backups/PMB-STIKes}"
LOCK_FILE="${LOCK_FILE:-/tmp/pmb-stikes-backup.lock}"
LOG_FILE="${LOG_FILE:-/var/log/pmb-stikes-backup.log}"

mkdir -p "${BACKUP_ROOT}"

# Fallback log jika user tidak punya izin tulis ke /var/log
if ! { touch "${LOG_FILE}" 2>/dev/null; }; then
    LOG_FILE="${BACKUP_ROOT}/backup.log"
    touch "${LOG_FILE}"
fi

log() {
    local msg="[$(date '+%Y-%m-%d %H:%M:%S')] $*"
    echo "${msg}" | tee -a "${LOG_FILE}"
}

MYSQL_CNF=""
BACKUP_DIR=""
START_EPOCH="$(date +%s)"

cleanup() {
    if [[ -n "${MYSQL_CNF}" && -f "${MYSQL_CNF}" ]]; then
        rm -f "${MYSQL_CNF}"
    fi
}

on_error() {
    local exit_code=$?
    local line_no="${1:-unknown}"
    log "ERROR: Backup gagal pada baris ${line_no} (exit code: ${exit_code}). Backup lama TIDAK dihapus."
    if [[ -n "${BACKUP_DIR}" && -d "${BACKUP_DIR}" ]]; then
        log "ERROR: Folder backup parsial tetap disimpan sementara untuk inspeksi: ${BACKUP_DIR}"
    fi
    exit "${exit_code}"
}

trap cleanup EXIT
trap 'on_error $LINENO' ERR

# Cegah eksekusi ganda bersamaan
exec 200>"${LOCK_FILE}"
if ! flock -n 200; then
    log "SKIP: Proses backup lain masih berjalan (lock: ${LOCK_FILE})."
    exit 0
fi

# Parser nilai .env Laravel yang aman (menghapus CR dan kutip pembungkus)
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
    # Trim leading/trailing whitespace
    val="${val#"${val%%[![:space:]]*}"}"
    val="${val%"${val##*[![:space:]]}"}"

    if [[ "${val}" == \"*\" && "${val}" == *\" ]]; then
        val="${val:1:${#val}-2}"
    elif [[ "${val}" == \'*\' && "${val}" == *\' ]]; then
        val="${val:1:${#val}-2}"
    fi

    printf '%s' "${val}"
}

# Validasi path & dependency
if [[ ! -f "${APP_DIR}/.env" ]]; then
    log "ERROR: File .env tidak ditemukan di ${APP_DIR}/.env"
    exit 1
fi

for cmd in mysqldump gzip tar sha256sum find; do
    if ! command -v "${cmd}" >/dev/null 2>&1; then
        log "ERROR: Perintah '${cmd}' tidak ditemukan di server."
        exit 1
    fi
done

DB_HOST="$(get_env_val "DB_HOST")"
DB_PORT="$(get_env_val "DB_PORT")"
DB_DATABASE="$(get_env_val "DB_DATABASE")"
DB_USERNAME="$(get_env_val "DB_USERNAME")"
DB_PASSWORD="$(get_env_val "DB_PASSWORD")"

DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"

if [[ -z "${DB_DATABASE}" || -z "${DB_USERNAME}" ]]; then
    log "ERROR: DB_DATABASE atau DB_USERNAME kosong di ${APP_DIR}/.env"
    exit 1
fi

# Tulis kredensial MySQL ke file sementara (tidak terlihat di ps aux)
MYSQL_CNF="$(mktemp)"
chmod 600 "${MYSQL_CNF}"
cat >"${MYSQL_CNF}" <<EOF
[client]
host=${DB_HOST}
port=${DB_PORT}
user=${DB_USERNAME}
password=${DB_PASSWORD}
EOF

TIMESTAMP="$(date '+%Y-%m-%d_%H%M%S')"
BACKUP_DIR="${BACKUP_ROOT}/${TIMESTAMP}"
mkdir -p "${BACKUP_DIR}"
chmod 700 "${BACKUP_DIR}"

DB_FILE="${BACKUP_DIR}/db_${DB_DATABASE}_${TIMESTAMP}.sql.gz"
STORAGE_FILE="${BACKUP_DIR}/storage_public_${TIMESTAMP}.tar.gz"
ENV_FILE="${BACKUP_DIR}/env_${TIMESTAMP}.bak"
CHECKSUM_FILE="${BACKUP_DIR}/SHA256SUMS.txt"

log "=== MULAI BACKUP PMB STIKes (${TIMESTAMP}) ==="
log "APP_DIR=${APP_DIR} | BACKUP_DIR=${BACKUP_DIR} | RETENTION_DAYS=${RETENTION_DAYS}"

# 1. Backup Database MySQL (--no-tablespaces aman untuk user non-root)
log "1/4 Dumping database '${DB_DATABASE}'..."
mysqldump \
    --defaults-extra-file="${MYSQL_CNF}" \
    --single-transaction \
    --quick \
    --routines \
    --triggers \
    --hex-blob \
    --no-tablespaces \
    "${DB_DATABASE}" | gzip -9 >"${DB_FILE}"

if [[ ! -s "${DB_FILE}" ]]; then
    log "ERROR: File backup database kosong: ${DB_FILE}"
    exit 1
fi
gzip -t "${DB_FILE}"
log "    OK database: $(basename "${DB_FILE}") ($(du -sh "${DB_FILE}" | cut -f1))"

# 2. Backup seluruh gambar & dokumen upload CMS (storage/app/public)
STORAGE_PUBLIC_DIR="${APP_DIR}/storage/app/public"
if [[ ! -d "${STORAGE_PUBLIC_DIR}" ]]; then
    log "ERROR: Folder storage tidak ditemukan: ${STORAGE_PUBLIC_DIR}"
    exit 1
fi

log "2/4 Mengarsipkan storage/app/public..."
tar -czf "${STORAGE_FILE}" -C "${APP_DIR}/storage/app" public

if [[ ! -s "${STORAGE_FILE}" ]]; then
    log "ERROR: File backup storage kosong: ${STORAGE_FILE}"
    exit 1
fi
tar -tzf "${STORAGE_FILE}" >/dev/null
log "    OK storage: $(basename "${STORAGE_FILE}") ($(du -sh "${STORAGE_FILE}" | cut -f1))"

# 3. Backup file .env
log "3/4 Menyalin file .env..."
cp "${APP_DIR}/.env" "${ENV_FILE}"
chmod 600 "${ENV_FILE}"
log "    OK env: $(basename "${ENV_FILE}") ($(du -sh "${ENV_FILE}" | cut -f1))"

# 4. Buat checksum SHA-256
log "4/4 Membuat checksum SHA256SUMS.txt..."
(
    cd "${BACKUP_DIR}"
    sha256sum "$(basename "${DB_FILE}")" "$(basename "${STORAGE_FILE}")" "$(basename "${ENV_FILE}")" >"$(basename "${CHECKSUM_FILE}")"
)
log "    OK checksum dibuat."

TOTAL_SIZE="$(du -sh "${BACKUP_DIR}" | cut -f1)"
log "Total ukuran backup lokal: ${TOTAL_SIZE}"

# 5. Upload ke Google Drive via rclone
if [[ "${ENABLE_GDRIVE}" == "1" ]]; then
    if ! command -v rclone >/dev/null 2>&1; then
        log "ERROR: rclone belum terinstal, upload Google Drive gagal. Set ENABLE_GDRIVE=0 jika ingin backup lokal saja."
        exit 1
    fi

    REMOTE_PREFIX="${RCLONE_REMOTE%%:*}:"
    if ! rclone listremotes | grep -qxF "${REMOTE_PREFIX}"; then
        log "ERROR: Remote rclone '${REMOTE_PREFIX}' belum dikonfigurasi. Jalankan 'rclone config' terlebih dahulu."
        exit 1
    fi

    log "Uploading ke Google Drive: ${RCLONE_REMOTE}/${TIMESTAMP} ..."
    rclone copy "${BACKUP_DIR}" "${RCLONE_REMOTE}/${TIMESTAMP}" \
        --transfers 4 \
        --retries 3 \
        --low-level-retries 10 \
        --stats-one-line 2>&1 | tee -a "${LOG_FILE}"
    log "    OK upload Google Drive selesai."

    log "Membersihkan backup Google Drive yang lebih lama dari ${RETENTION_DAYS} hari..."
    rclone delete "${RCLONE_REMOTE}" --min-age "${RETENTION_DAYS}d" 2>&1 | tee -a "${LOG_FILE}"
    rclone rmdirs "${RCLONE_REMOTE}" --leave-root 2>&1 | tee -a "${LOG_FILE}" || true
    log "    OK pembersihan Google Drive selesai."
else
    log "INFO: Backup lokal VPS aktif (cloud sync nonaktif, set ENABLE_GDRIVE=1 untuk aktifkan rclone)."
fi

# 6. Hapus backup lokal lebih lama dari RETENTION_DAYS (hanya setelah semua langkah sukses)
log "Membersihkan backup lokal yang lebih lama dari ${RETENTION_DAYS} hari..."
PRUNED_COUNT=0
while IFS= read -r -d '' old_dir; do
    rm -rf "${old_dir}"
    log "    Hapus backup lama: ${old_dir}"
    PRUNED_COUNT=$((PRUNED_COUNT + 1))
done < <(find "${BACKUP_ROOT}" -mindepth 1 -maxdepth 1 -type d -name "20*" -mtime +"${RETENTION_DAYS}" -print0)
log "    OK ${PRUNED_COUNT} folder backup lama dihapus."

ELAPSED=$(( $(date +%s) - START_EPOCH ))
log "=== BACKUP SELESAI SUKSES (${ELAPSED} detik) ==="
