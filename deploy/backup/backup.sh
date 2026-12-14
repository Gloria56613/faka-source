#!/usr/bin/env bash
# faka — database + uploaded-files backup
# Author: 眠梦
#
# Usage:
#   backup.sh                 # database + data/uploads + data/music
#   backup.sh --db-only       # database only
#
# Environment (all optional):
#   BACKUP_DIR            destination directory        (default /var/backups/faka)
#   DB_NAME               MySQL database name          (default faka)
#   DB_USER               MySQL user (optional; prefer a defaults file)
#   DB_HOST / DB_PORT     MySQL host / port            (default: MySQL client defaults)
#   MYSQL_DEFAULTS_FILE   [client] credentials file    (default /etc/faka/mysql-backup.cnf)
#   DATA_DIR              application data directory   (default /var/www/faka/data)
#   BACKUP_FILES          1 = archive uploads+music, 0 = database only (default 1)
#   RETENTION_DAYS        delete backups older than N days (default 14; 0 = keep forever)
#   MYSQLDUMP_EXTRA_OPTS  extra mysqldump options, e.g. "--routines --events"
#
# The script:
#   * takes an exclusive flock so concurrent runs are skipped;
#   * writes to hidden temp files, checks gzip/tar integrity and only then
#     atomically renames them into place (a failed dump never counts as a
#     backup and never causes the retention step to run);
#   * never puts DB passwords on the command line;
#   * stores everything with mode 0700/0600 (umask 077);
#   * is intended to run as root from cron (see deploy/cron/faka-backup) or as
#     a dedicated backup user with the same privileges.
#
# It does NOT copy config.local.php/.env, because those contain secrets. Store
# them in a secret manager or a separately encrypted backup.

set -euo pipefail
umask 077

if [ "${1:-}" = "--db-only" ]; then
    BACKUP_FILES=0
elif [ -n "${1:-}" ]; then
    echo "Unknown argument: $1" >&2
    exit 2
fi

BACKUP_DIR="${BACKUP_DIR:-/var/backups/faka}"
DB_NAME="${DB_NAME:-faka}"
DB_USER="${DB_USER:-}"
DB_HOST="${DB_HOST:-}"
DB_PORT="${DB_PORT:-}"
MYSQL_DEFAULTS_FILE="${MYSQL_DEFAULTS_FILE:-/etc/faka/mysql-backup.cnf}"
DATA_DIR="${DATA_DIR:-/var/www/faka/data}"
BACKUP_FILES="${BACKUP_FILES:-1}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
MYSQLDUMP_EXTRA_OPTS="${MYSQLDUMP_EXTRA_OPTS:-}"
TS="$(date +%Y%m%d-%H%M%S)"

log() {
    printf '[%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*"
}

die() {
    log "ERROR: $*" >&2
    exit 1
}

[ -n "$DB_NAME" ] || die "DB_NAME is empty"
case "$DB_NAME" in
    *[!A-Za-z0-9_]*) die "DB_NAME must contain only letters, digits and underscore" ;;
esac
case "$RETENTION_DAYS" in
    ''|*[!0-9]*) die "RETENTION_DAYS must be a non-negative integer" ;;
esac
case "$BACKUP_FILES" in
    0|1) ;;
    *) die "BACKUP_FILES must be 0 or 1" ;;
esac

for cmd in mysqldump gzip tar flock mktemp date; do
    command -v "$cmd" >/dev/null 2>&1 || die "required command not found: $cmd"
done

# Dedicated, private backup directory. 0700 keeps dumps away from other users.
install -d -m 0700 -- "$BACKUP_DIR"

# One backup at a time. The lock file lives in BACKUP_DIR so no extra /run
# permissions are required; cron entries call this script directly.
exec 9>"$BACKUP_DIR/.backup.lock"
if ! flock -n 9; then
    log "another backup is already running; skipping"
    exit 0
fi

tmp_db=""
tmp_files=""
cleanup() {
    local rc=$?
    rm -f -- "${tmp_db:-}" "${tmp_files:-}" 2>/dev/null || true
    exit "$rc"
}
trap cleanup EXIT

# ---- database -------------------------------------------------------------
mysql_opts=()
if [ -r "$MYSQL_DEFAULTS_FILE" ]; then
    # --defaults-extra-file must be the first MySQL client option.
    mysql_opts+=(--defaults-extra-file="$MYSQL_DEFAULTS_FILE")
elif [ -n "$DB_USER" ]; then
    mysql_opts+=(--user="$DB_USER")
else
    log "note: $MYSQL_DEFAULTS_FILE not readable; using ambient MySQL credentials (~/.my.cnf or socket auth)"
fi
if [ -n "$DB_HOST" ]; then
    mysql_opts+=(--host="$DB_HOST")
fi
if [ -n "$DB_PORT" ]; then
    mysql_opts+=(--port="$DB_PORT")
fi

extra_opts=()
if [ -n "$MYSQLDUMP_EXTRA_OPTS" ]; then
    # Word splitting is intentional here: the variable holds extra CLI options.
    read -r -a extra_opts <<< "$MYSQLDUMP_EXTRA_OPTS"
fi

# --single-transaction gives a consistent InnoDB snapshot without blocking
# writes; --quick streams rows; --hex-blob keeps binary-safe output;
# --no-tablespaces avoids requiring the PROCESS privilege on MySQL 8.
dump_opts=(
    --single-transaction
    --quick
    --default-character-set=utf8mb4
    --hex-blob
    --no-tablespaces
)

db_file="$BACKUP_DIR/db-faka-$TS.sql.gz"
tmp_db="$(mktemp "$BACKUP_DIR/.db-faka-$TS.XXXXXX")"
log "dumping database '$DB_NAME' to $db_file"
# The +"..." expansions make empty option arrays safe under `set -u` on older bash.
if ! mysqldump ${mysql_opts[@]+"${mysql_opts[@]}"} "${dump_opts[@]}" ${extra_opts[@]+"${extra_opts[@]}"} "$DB_NAME" | gzip -9 > "$tmp_db"; then
    die "mysqldump failed (no backup rotated)"
fi

# Decompress once to verify gzip integrity and reject an empty dump. A corrupt
# stream makes gzip exit non-zero (pipefail), so no partial file is promoted.
if ! dump_bytes="$(gzip -dc -- "$tmp_db" | wc -c | tr -d '[:space:]')"; then
    die "database dump failed the gzip integrity check"
fi
if [ "${dump_bytes:-0}" -le 0 ]; then
    die "database dump is empty"
fi
mv -- "$tmp_db" "$db_file"
tmp_db=""
log "database backup written: $db_file ($dump_bytes uncompressed bytes)"

# ---- uploaded files (optional) -------------------------------------------
if [ "$BACKUP_FILES" = "1" ]; then
    if [ -d "$DATA_DIR" ]; then
        dirs=()
        if [ -d "$DATA_DIR/uploads" ]; then dirs+=("uploads"); fi
        if [ -d "$DATA_DIR/music" ]; then dirs+=("music"); fi
        if [ "${#dirs[@]}" -gt 0 ]; then
            files_file="$BACKUP_DIR/files-faka-$TS.tar.gz"
            tmp_files="$(mktemp "$BACKUP_DIR/.files-faka-$TS.XXXXXX")"
            log "archiving ${dirs[*]} from $DATA_DIR to $files_file"
            if ! tar -C "$DATA_DIR" -czf "$tmp_files" -- "${dirs[@]}"; then
                die "tar failed for ${dirs[*]} (database backup remains valid)"
            fi
            tar -tzf "$tmp_files" >/dev/null || die "files archive failed the tar integrity check"
            mv -- "$tmp_files" "$files_file"
            tmp_files=""
            log "files backup written: $files_file"
        else
            log "no uploads/ or music/ directory under $DATA_DIR; skipping file archive"
        fi
    else
        log "DATA_DIR not found ($DATA_DIR); skipping file archive"
    fi
fi

# ---- retention ------------------------------------------------------------
# Only run after all backups succeeded. Only files with our exact prefixes are
# eligible; configs, locks and anything else in the directory are untouched.
if [ "$RETENTION_DAYS" -gt 0 ]; then
    find "$BACKUP_DIR" -maxdepth 1 -type f \
        \( -name 'db-faka-*.sql.gz' -o -name 'files-faka-*.tar.gz' \) \
        -mtime +"$RETENTION_DAYS" -print -delete
    log "retention: removed backups older than $RETENTION_DAYS days"
fi

log "backup complete"
