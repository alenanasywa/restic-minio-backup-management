#!/bin/bash

set -Eeuo pipefail
umask 077

# Konfigurasi server dan koneksi SSH
CUSTOMER_IP="103.41.204.216"
SSH_PORT="2412"
SSH_KEY="/root/.ssh/id_ed25519"

# Direktori backup dan konfigurasi Restic
STAGING_DIR="/var/backups/restic-staging"
RESTIC_CONFIG="/etc/restic/restic.conf"

# Pencatatan hasil backup
RECORD_SCRIPT="/usr/local/bin/record-backup-result.py"
RESULT_FILE="/var/lib/backup-dashboard/backup-results.jsonl"

# Direktori log dan file lock
LOG_DIR="/var/log/restic"
LOG_FILE="${LOG_DIR}/backup-customers.log"
LOCK_FILE="/run/lock/backup-customers.lock"

# Pastikan skrip dijalankan sebagai root
if [[ "$EUID" -ne 0 ]]; then
    echo "Script harus dijalankan sebagai root."
    exit 1
fi

install -d -o root -g root -m 700 "$LOG_DIR"
exec >> "$LOG_FILE" 2>&1

log() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $*"
}

error_handler() {
    local exit_code=$?
    log "ERROR: Proses gagal pada baris ${BASH_LINENO[0]}, kode: ${exit_code}"
    exit "$exit_code"
}

trap error_handler ERR

log "=========================================="
log "Memulai proses backup."

# Mencegah proses backup berjalan bersamaan
exec 9>"$LOCK_FILE"
if ! flock -n 9; then
    log "Backup lain sedang berjalan. Proses dibatalkan."
    exit 1
fi

# Memuat konfigurasi Restic dan MinIO
if [[ ! -f "$RESTIC_CONFIG" ]]; then
    log "File konfigurasi Restic tidak ditemukan."
    exit 1
fi

set -a
source "$RESTIC_CONFIG"
set +a

# Memeriksa variabel konfigurasi wajib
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

# Memeriksa program yang dibutuhkan pada server management
for program in ssh rsync restic flock python3; do
    if ! command -v "$program" >/dev/null 2>&1; then
        log "Program ${program} tidak ditemukan pada server."
        exit 1
    fi
done

if [[ ! -x "$RECORD_SCRIPT" ]]; then
    log "Program pencatatan hasil backup tidak ditemukan."
    exit 1
fi

if [[ ! -w "$RESULT_FILE" ]]; then
    log "File pencatatan hasil backup tidak dapat ditulis."
    exit 1
fi

if [[ ! -r "$SSH_KEY" ]]; then
    log "SSH private key tidak ditemukan."
    exit 1
fi

SSH_OPTS=(
    -i "$SSH_KEY"
    -p "$SSH_PORT"
    -o BatchMode=yes
    -o IdentitiesOnly=yes
    -o StrictHostKeyChecking=yes
)

RSYNC_RSH="ssh -i ${SSH_KEY} -p ${SSH_PORT} -o BatchMode=yes -o IdentitiesOnly=yes -o StrictHostKeyChecking=yes"

# Memeriksa koneksi SSH dan utilitas pada server sumber
if ! ssh "${SSH_OPTS[@]}" "root@${CUSTOMER_IP}" \
    "command -v rsync >/dev/null && command -v mariadb-dump >/dev/null"; then
    log "Koneksi SSH atau program pada server sumber bermasalah."
    exit 1
fi

# Memeriksa akses repository Restic
if ! restic snapshots >/dev/null; then
    log "Repository Restic tidak dapat diakses."
    exit 1
fi

log "Pemeriksaan konfigurasi dan koneksi berhasil."

record_customer_result() {
    local customer="$1"
    local status="$2"
    local restic_output="$3"

    python3 "$RECORD_SCRIPT" \
        "$customer" \
        "$status" \
        "$restic_output" \
        "$RESULT_FILE"
}

fail_customer_backup() {
    local customer="$1"
    local message="$2"
    local restic_output="$3"
    local temp_file="${4:-}"

    [[ -n "$temp_file" ]] && rm -f "$temp_file"
    log "$message"
    record_customer_result "$customer" failed "$restic_output" || true
    rm -f "$restic_output"
    return 1
}

backup_customer() {
    local customer="$1"
    local database="$2"

    local source_dir="/data/customers/${customer}"
    local target_dir="${STAGING_DIR}/${customer}"

    local website_source="${source_dir}/website"
    local documents_source="${source_dir}/documents"

    local database_dir="${target_dir}/database"
    local database_file="${database_dir}/${database}.sql"

    local temp_file=""
    local restic_output=""

    restic_output=$(mktemp "/tmp/restic-${customer}.XXXXXX")
    log "Memulai backup ${customer}."

    # Memeriksa direktori staging
    for directory in \
        "$target_dir" \
        "${target_dir}/website" \
        "${target_dir}/documents" \
        "$database_dir"; do
        if [[ ! -d "$directory" ]]; then
            fail_customer_backup \
                "$customer" \
                "Direktori staging tidak ditemukan: ${directory}" \
                "$restic_output"
        fi
    done

    # Memeriksa direktori sumber pada server pelanggan
    if ! ssh "${SSH_OPTS[@]}" "root@${CUSTOMER_IP}" \
        "test -d '${website_source}' && test -d '${documents_source}'"; then
        fail_customer_backup \
            "$customer" \
            "Direktori sumber ${customer} tidak ditemukan." \
            "$restic_output"
    fi

    # Menyalin direktori website dan dokumen menggunakan rsync
    if ! rsync -a --delete \
        -e "$RSYNC_RSH" \
        "root@${CUSTOMER_IP}:${website_source}/" \
        "${target_dir}/website/"; then
        fail_customer_backup \
            "$customer" \
            "Penyalinan website ${customer} gagal." \
            "$restic_output"
    fi

    if ! rsync -a --delete \
        -e "$RSYNC_RSH" \
        "root@${CUSTOMER_IP}:${documents_source}/" \
        "${target_dir}/documents/"; then
        fail_customer_backup \
            "$customer" \
            "Penyalinan dokumen ${customer} gagal." \
            "$restic_output"
    fi

    log "File website dan dokumen ${customer} berhasil disalin."

    # Mengekspor database menggunakan mariadb-dump
    if ! temp_file=$(mktemp "${database_dir}/.${database}.XXXXXX"); then
        fail_customer_backup \
            "$customer" \
            "Gagal membuat file sementara database ${customer}." \
            "$restic_output"
    fi

    if ! ssh "${SSH_OPTS[@]}" "root@${CUSTOMER_IP}" \
        "mariadb-dump --single-transaction --quick --databases '${database}'" \
        > "$temp_file"; then
        fail_customer_backup \
            "$customer" \
            "Ekspor database ${database} gagal." \
            "$restic_output" \
            "$temp_file"
    fi

    if [[ ! -s "$temp_file" ]]; then
        fail_customer_backup \
            "$customer" \
            "File hasil ekspor database ${database} kosong." \
            "$restic_output" \
            "$temp_file"
    fi

    if ! mv -f "$temp_file" "$database_file"; then
        fail_customer_backup \
            "$customer" \
            "Penyimpanan hasil ekspor database ${database} gagal." \
            "$restic_output" \
            "$temp_file"
    fi

    if ! chmod 600 "$database_file"; then
        fail_customer_backup \
            "$customer" \
            "Pengaturan permission database ${database} gagal." \
            "$restic_output"
    fi

    log "Database ${database} berhasil diekspor."

    # Menjalankan backup Restic dengan keluaran JSON
    if ! restic backup \
        --json \
        --tag "$customer" \
        --tag automated \
        "$target_dir" > "$restic_output"; then
        fail_customer_backup \
            "$customer" \
            "Proses Restic backup ${customer} gagal." \
            "$restic_output"
    fi

    if ! record_customer_result "$customer" success "$restic_output"; then
        log "Pencatatan hasil backup ${customer} gagal."
        rm -f "$restic_output"
        return 1
    fi

    rm -f "$restic_output"
    log "Backup ${customer} berhasil disimpan dan dicatat."
}

selected_customer="${1:-all}"

if [[ "$#" -gt 1 ]]; then
    log "Parameter terlalu banyak."
    log "Penggunaan: $0 [customer-a|customer-b|customer-c]"
    exit 1
fi

overall_status=0

case "$selected_customer" in
    all)
        log "Memulai backup seluruh customer."
        for customer_pair in "customer-a:customer_a_db" "customer-b:customer_b_db" "customer-c:customer_c_db"; do
            customer_name="${customer_pair%%:*}"
            customer_db="${customer_pair##*:}"
            if ! backup_customer "$customer_name" "$customer_db"; then
                overall_status=1
            fi
        done
        ;;
    customer-a)
        log "Memulai backup individual customer-a."
        backup_customer "customer-a" "customer_a_db" || overall_status=1
        ;;
    customer-b)
        log "Memulai backup individual customer-b."
        backup_customer "customer-b" "customer_b_db" || overall_status=1
        ;;
    customer-c)
        log "Memulai backup individual customer-c."
        backup_customer "customer-c" "customer_c_db" || overall_status=1
        ;;
    *)
        log "Parameter customer tidak valid: ${selected_customer}"
        log "Pilihan: customer-a, customer-b, customer-c"
        exit 1
        ;;
esac

if [[ "$overall_status" -eq 0 ]]; then
    log "Proses backup berhasil diselesaikan."
else
    log "Proses backup selesai dengan beberapa kegagalan."
fi

log "=========================================="
exit "$overall_status"
