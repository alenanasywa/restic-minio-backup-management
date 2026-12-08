#!/bin/bash

set -Eeuo pipefail
umask 077

# Konfigurasi Restic, direktori restore, dan log
RESTIC_CONFIG="/etc/restic/restic.conf"
RESTORE_DIR="/var/backups/restic-restore"
LOG_DIR="/var/log/restic"
LOG_FILE="${LOG_DIR}/restore-customers.log"
LOCK_FILE="/run/lock/restore-customer.lock"

# Daftar customer yang diizinkan beserta tag snapshot-nya
declare -A CUSTOMER_TAGS=(
    ["customer-a"]="customer-a"
    ["customer-b"]="customer-b"
    ["customer-c"]="customer-c"
)

# Pastikan skrip dijalankan sebagai root
if [[ "$EUID" -ne 0 ]]; then
    echo "Script harus dijalankan sebagai root."
    exit 1
fi

# Validasi argumen baris perintah
if [[ "$#" -ne 2 ]]; then
    echo "Penggunaan: $0 <customer> <snapshot-id>"
    echo "Contoh: $0 customer-a abcdef12"
    exit 1
fi

CUSTOMER="$1"
SNAPSHOT_ID="$2"

if [[ ! -v CUSTOMER_TAGS["$CUSTOMER"] ]]; then
    echo "Customer tidak dikenal."
    exit 1
fi

if [[ ! "$SNAPSHOT_ID" =~ ^[a-fA-F0-9]{8,64}$ ]]; then
    echo "Format ID snapshot tidak valid."
    exit 1
fi

# Persiapan direktori log dan hasil pemulihan
install -d -o root -g root -m 700 "$LOG_DIR"
install -d -o root -g root -m 700 "$RESTORE_DIR"

exec >> "$LOG_FILE" 2>&1

log() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $*"
}

error_handler() {
    local exit_code=$?
    log "ERROR: Proses restore gagal, kode: ${exit_code}"
    exit "$exit_code"
}

trap error_handler ERR

# Mencegah proses restore berjalan bersamaan
exec 9>"$LOCK_FILE"
if ! flock -n 9; then
    log "Proses restore lain sedang berjalan."
    exit 1
fi

log "Memulai proses restore."
log "Customer: ${CUSTOMER}"
log "Snapshot: ${SNAPSHOT_ID}"

# Memuat konfigurasi Restic dan variabel lingkungan
if [[ ! -f "$RESTIC_CONFIG" ]]; then
    log "File konfigurasi Restic tidak ditemukan."
    exit 1
fi

set -a
source "$RESTIC_CONFIG"
set +a

for variable in RESTIC_REPOSITORY RESTIC_PASSWORD_FILE AWS_ACCESS_KEY_ID AWS_SECRET_ACCESS_KEY; do
    if [[ -z "${!variable:-}" ]]; then
        log "Konfigurasi ${variable} belum tersedia."
        exit 1
    fi
done

if [[ ! -r "$RESTIC_PASSWORD_FILE" ]]; then
    log "File password Restic tidak dapat dibaca."
    exit 1
fi

for program in restic python3 flock; do
    if ! command -v "$program" >/dev/null 2>&1; then
        log "Program ${program} tidak ditemukan."
        exit 1
    fi
done

# Memeriksa akses repository Restic
if ! restic snapshots >/dev/null; then
    log "Repository Restic tidak dapat diakses."
    exit 1
fi

# Memastikan snapshot tersedia dan sesuai dengan tag customer
if ! restic snapshots \
    --tag "${CUSTOMER_TAGS[$CUSTOMER]}" \
    --json | python3 -c '
import json
import sys

snapshots = json.load(sys.stdin)
target_prefix = sys.argv[1].lower()
matched = any(
    str(item.get("id", "")).lower().startswith(target_prefix)
    for item in snapshots
)
sys.exit(0 if matched else 1)
' "$SNAPSHOT_ID"; then
    log "Snapshot tidak ditemukan atau bukan milik customer tersebut."
    exit 1
fi

# Menyiapkan direktori tujuan unik berdasarkan waktu eksekusi
TIMESTAMP="$(date '+%Y%m%d-%H%M%S')"
TARGET_DIR="${RESTORE_DIR}/${CUSTOMER}/${TIMESTAMP}"

install -d -o root -g root -m 700 "$TARGET_DIR"
log "Direktori pemulihan: ${TARGET_DIR}"

# Menjalankan proses restore dari repository Restic
restic restore "$SNAPSHOT_ID" --target "$TARGET_DIR"

if [[ ! -d "${TARGET_DIR}/var/backups/restic-staging/${CUSTOMER}" ]]; then
    log "Struktur direktori hasil restore tidak ditemukan."
    exit 1
fi

log "Restore ${CUSTOMER} berhasil diselesaikan."
log "Hasil pemulihan tersimpan di ${TARGET_DIR}"
log "Data belum diterapkan ke Customer Server."
log "=========================================="
