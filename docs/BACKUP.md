# 发卡网源码 (faka-source) — Backup and Restore Guide

**Author: 眠梦** · **Repo: [Gloria56613/faka-source](https://github.com/Gloria56613/faka-source)** · **Current release: 1.0.3** (requires deployment testing; see [`CHANGELOG.md`](../CHANGELOG.md) and [`docs/PLATFORM_COLLECTION.md`](PLATFORM_COLLECTION.md)) · Companion to [`docs/DEPLOY.md`](DEPLOY.md).

A safe default is: **daily** backup of the database plus `data/uploads` and `data/music`, kept for **14 days**, with a weekly copy copied off-host and encrypted. Test a restore regularly — a backup you have never restored is only a hope.

---

## 1. What the script does

`deploy/backup/backup.sh`:

- dumps the MySQL database with `mysqldump --single-transaction --quick --hex-blob --default-character-set=utf8mb4 --no-tablespaces` into `db-faka-YYYYMMDD-HHMMSS.sql.gz`;
- optionally archives `data/uploads` and `data/music` into `files-faka-YYYYMMDD-HHMMSS.tar.gz` (never `data/cache`, which is regenerable);
- takes an exclusive `flock` (`$BACKUP_DIR/.backup.lock`), so overlapping runs are skipped;
- writes to a hidden temp file, verifies gzip/tar integrity and non-empty data, and only then atomically renames it into place;
- runs retention (default: delete `db-faka-*.sql.gz` and `files-faka-*.tar.gz` older than 14 days) **only after all backups succeed** — a failed dump never causes old good backups to be pruned;
- uses `umask 077` and creates `$BACKUP_DIR` as mode `0700`; files end up mode `0600`;
- never puts DB passwords on the command line;
- does **not** back up secrets or caches.

What is **not** backed up: `app/config.local.php` / `.env`, SMTP/payment credentials, `data/cache/`, logs, and the code itself. Keep secrets in a password manager/secret manager (or a separately encrypted backup) and the code in Git. Losing `config.local.php` is recoverable by re-entering the settings; losing the database is not.

The script does not encrypt or upload anything. Copying off-host and encrypting are deliberate separate steps (§6) so you can choose the right tool for your environment.

---

## 2. Requirements and installation

Requirements: `bash`, `mysqldump`, `gzip`, `tar`, `flock` (util-linux), `mktemp`, `find`. Tested with MySQL 8.

```bash
# From the repository root (default /var/www/faka):
sudo chmod 0750 deploy/backup/backup.sh
sudo install -d -o root -g root -m 0700 /var/backups/faka
# Owned by the PHP-FPM user (www-data) so the app cron can write cron.log; root
# can still write backup.log into this directory.
sudo install -d -o www-data -g www-data -m 0750 /var/log/faka
```

The cron file `deploy/cron/faka-backup` runs it daily at 03:15 as root. Install it per `docs/DEPLOY.md` §7:

```bash
sudo install -o root -g root -m 0644 deploy/cron/faka-backup /etc/cron.d/faka-backup
```

The cron command assumes the repository is at `/var/www/faka`; edit the path if not. It does **not** wrap the script in another `flock` — the script locks itself.

### Database credentials

Create a dedicated, least-privilege backup account and a root-readable defaults file:

```sql
-- Run as a MySQL administrator; use a strong, unique password.
CREATE USER 'faka_backup'@'127.0.0.1' IDENTIFIED BY '<strong-random-password>';
GRANT SELECT, SHOW VIEW, TRIGGER, LOCK TABLES ON faka.* TO 'faka_backup'@'127.0.0.1';
FLUSH PRIVILEGES;
```

`/etc/faka/mysql-backup.cnf` (root-only):

```ini
[client]
user=faka_backup
password=<strong-random-password>
host=127.0.0.1
# port=3306
# socket=/run/mysqld/mysqld.sock
```

```bash
sudo install -d -o root -g root -m 0700 /etc/faka
sudo install -o root -g root -m 0600 /dev/null /etc/faka/mysql-backup.cnf
# then edit /etc/faka/mysql-backup.cnf with a root editor
```

- `--single-transaction` needs InnoDB tables (the shipped schema uses InnoDB); do not add MyISAM tables to the shop database if you rely on online, consistent dumps.
- `--no-tablespaces` avoids requiring the `PROCESS` privilege on MySQL 8.
- The default `mysqldump` extras may be insufficient if you later add stored routines/events. In that case set `MYSQLDUMP_EXTRA_OPTS="--routines --events"` (and grant the matching privileges, e.g. `SHOW_ROUTINE`/`EVENT` as appropriate).
- If `/etc/faka/mysql-backup.cnf` is not readable, the script falls back to ambient credentials (`~/.my.cnf` for the calling user, or socket authentication) and logs a note. For unattended cron, configure the defaults file.

The script does not need the application user's credentials and should not be given them.

---

## 3. Configuration

All settings are environment variables (defaults in parentheses):

| Variable | Default | Meaning |
|---|---|---|
| `BACKUP_DIR` | `/var/backups/faka` | Destination directory (private, 0700). A dedicated local directory; never a webroot or the repo. |
| `DB_NAME` | `faka` | MySQL database to dump (letters/digits/underscore only). |
| `DB_USER` | *(empty)* | MySQL user; optional if the defaults file/host credentials already supply it. |
| `DB_HOST` / `DB_PORT` | *(empty)* | MySQL host/port; optional. |
| `MYSQL_DEFAULTS_FILE` | `/etc/faka/mysql-backup.cnf` | MySQL `[client]` credentials file. |
| `DATA_DIR` | `/var/www/faka/data` | Application data directory containing `uploads/` and `music/`. |
| `BACKUP_FILES` | `1` | `1` = also archive uploads + music; `0` = database only. |
| `RETENTION_DAYS` | `14` | Delete backups older than N days after a successful run; `0` = keep forever. |
| `MYSQLDUMP_EXTRA_OPTS` | *(empty)* | Extra `mysqldump` options (space-separated), e.g. `--routines --events`. |

Usage:

```bash
sudo /var/www/faka/deploy/backup/backup.sh              # DB + files
sudo /var/www/faka/deploy/backup/backup.sh --db-only    # DB only
```

To override defaults for cron, prefix the command in `/etc/cron.d/faka-backup`, for example:

```
15 3 * * * root BACKUP_DIR=/mnt/faka-backups RETENTION_DAYS=30 /var/www/faka/deploy/backup/backup.sh >> /var/log/faka/backup.log 2>&1
```

or change the variable defaults at the top of the script. Do not put passwords in the cron file; keep them in `/etc/faka/mysql-backup.cnf` (mode 0600).

---

## 4. Expected result and checks

A successful run ends with `backup complete` and creates files like:

```
/var/backups/faka/
├── db-faka-20261215-031501.sql.gz
├── files-faka-20261215-031501.tar.gz
└── .backup.lock
```

Check exit status and log:

```bash
sudo /var/www/faka/deploy/backup/backup.sh; echo "exit=$?"
sudo tail -n 30 /var/log/faka/backup.log
gzip -t /var/backups/faka/db-faka-*.sql.gz
tar -tzf /var/backups/faka/files-faka-*.tar.gz | head
```

Failure behavior: `set -euo pipefail` plus the temp-file/trap logic means a failed `mysqldump`, empty dump, bad gzip, tar failure or interrupted run exits non-zero, removes temp files and leaves existing backups untouched; retention does not run. MySQL/gzip errors go to stderr (and the cron log). **Set up monitoring**: alert if no `backup complete` in the last 26 hours, or if the newest `db-faka-*.sql.gz` is older than ~26 hours. Cron itself does not page you on a failed command.

Directory/file permissions should be `drwx------` on `BACKUP_DIR` and `-rw-------` on the generated files.

---

## 5. Restore

Restores overwrite data. Do it on staging first; for production, plan a short maintenance window and stop writes (at minimum stop the app cron and ask users not to order; ideally put the site in maintenance / stop PHP-FPM writes). The database dump contains `DROP TABLE` + `CREATE TABLE` + `INSERT` for the tables it includes.

**Version compatibility (1.0.3):** back up immediately before running `migrations/1.0.3.sql` — it adds columns/indexes and changes `withdraws.mode`, and there is no down-migration. A dump created on 1.0.2 lacks the 1.0.3 columns/indexes: if you restore it while running 1.0.3 code, run `migrations/1.0.3.sql` once afterwards. A dump created on 1.0.3 already has them — do not run the migration again after restoring it. Keep code and database versions matched when rolling back. Platform-collection balances, fees and withdrawal requests are stored in `merchants`, `orders`, `withdraws` and `settings` and are included in the DB dump; no separate files are needed. See [`docs/DEPLOY.md`](DEPLOY.md) §0.

1. **Choose the files** (newest is not always best — pick the last known-good pair):
   ```bash
   ls -lt /var/backups/faka/db-faka-*.sql.gz | head
   ls -lt /var/backups/faka/files-faka-*.tar.gz | head
   ```
   The DB and files archives from the **same timestamp** belong together.
2. **Take a safety copy of the current state** (or at least confirm the current backup is good) before overwriting.
3. **Restore the database** into the existing `faka` database (create the DB first if restoring to a new host):
   ```bash
   # Stop writes: app cron, ideally the web app too.
   sudo systemctl stop cron || true        # or disable the faka cron entry
   gunzip -c /var/backups/faka/db-faka-20261215-031501.sql.gz \
     | mysql --defaults-extra-file=/etc/faka/mysql-restore.cnf faka
   ```
   `/etc/faka/mysql-restore.cnf` should be a root-only `[client]` file for a user allowed to create/drop tables in `faka`; alternatively use `mysql -u root -p faka`.
4. **Restore uploads/music** (same timestamp):
   ```bash
   sudo tar -C /var/www/faka/data -xzf /var/backups/faka/files-faka-20261215-031501.tar.gz
   sudo chown -R www-data:www-data /var/www/faka/data/uploads /var/www/faka/data/music
   ```
   Clear the regenerable cache so nothing stale survives: `sudo rm -rf /var/www/faka/data/cache/*` (keep the directory).
5. **Restore configuration** from your secret manager/encrypted backup if needed (`app/config.local.php`), then permissions: root-owned, group PHP-FPM, mode 0640.
6. **Bring services back** and verify:
   ```bash
   sudo systemctl start php8.1-fpm nginx
   # then in the app: log in, product list shows images, order lookup works,
   # card stock counts look right, create/complete a test order if appropriate
   ```
   Check a few DB counts against the backup/known state and fetch an uploaded image from the storefront.
7. **Verify the files' owner/group and that the web root is still `public/`.** Do not leave a dump or extracted files inside `public/`.

Troubleshooting: if `mysql` reports a missing database, create it first; if permissions fail after extracting, re-run the `chown`; if the site shows stale assets/cache after restore, clear `data/cache` and your browser/OPcache cache.

---

## 6. Off-host copies, encryption and retention

Local backups protect against accidental deletion, but not disk loss, ransomware or a compromised host. Recommended minimum:

1. Keep the local daily backups (script's defaults).
2. Copy the newest successful pair off-host (another server/bucket) **encrypted**, for example with `restic`/`rclone crypt`, or `age`/`gpg` before upload. Do not store DB credentials or unencrypted dumps in object storage.
3. Keep at least one older copy (e.g., weekly) longer than the local retention so a slow-propagating corruption doesn't wipe all good copies.
4. Restrict access: backups contain buyer e-mail addresses, order data and any unsold card keys. Prefer a dedicated backup user/machine; never put them in the Git repo, `public/`, or the app directory.
5. Test restores at least quarterly (and after any schema/app change) on a scratch host.

An example wrapper for an encrypted off-host copy (adapt to your tools; the backup script itself stays simple):

```bash
# /usr/local/sbin/faka-backup-offsite.sh  (run after backup.sh as root)
set -euo pipefail
SRC=/var/backups/faka
DEST=backup-host.example.com:/srv/backups/faka
latest_db=$(ls -1t "$SRC"/db-faka-*.sql.gz | head -1)
latest_files=$(ls -1t "$SRC"/files-faka-*.tar.gz | head -1)
age -r age1... -o "$latest_db.age" "$latest_db"
age -r age1... -o "$latest_files.age" "$latest_files"
rsync -a --delete "$latest_db.age" "$latest_files.age" "$DEST"/
```

Use long-lived, tightly scoped credentials for the offsite destination; monitor its success too. Never encrypt with a key stored only on the same host and no recovery copy.

Retention: `RETENTION_DAYS=14` deletes files whose mtime is older than 14 days (via `find -mtime +14`) after a successful run, matching only `db-faka-*.sql.gz` and `files-faka-*.tar.gz`. Increase it if your backup size allows; `0` disables pruning (monitor disk space). Backups are pruned separately from any off-host copies.

---

## 7. Security checklist for backups

- [ ] `BACKUP_DIR` is outside the web root and the repo; mode 0700; files 0600.
- [ ] `/etc/faka/mysql-backup.cnf` is mode 0600, root-only, and uses a least-privilege account.
- [ ] `app/config.local.php`/`.env` are **not** in the backup directory or Git.
- [ ] Backup cron runs as root and is not wrapped in a second `flock`.
- [ ] Log rotation is configured for `/var/log/faka/backup.log`.
- [ ] A recent restore has been tested, including an uploaded image and an order lookup.
- [ ] Monitoring alerts on missing/failed backups (newest dump age, missing `backup complete` log line).
- [ ] Off-host copies are encrypted and access-controlled; retention on both sides is understood.
- [ ] Any backup from the old private package is treated as leaked (it contained real credentials/customer/card data): rotate credentials, void old card keys, and never put those files in the repository.

---

*Maintainer / author attribution: 眠梦 · MIT License — see [`LICENSE`](../LICENSE).*
