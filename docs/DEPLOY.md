# 发卡网源码 (faka-source) — Deployment Guide

**Author: 眠梦** · **Repo: [Gloria56613/faka-source](https://github.com/Gloria56613/faka-source)** · **Current release: 1.0.3 (2026-12-15; requires deployment testing)** · Previous open-source baseline: 1.0.2.

> **1.0.3 changes the database structure, payment routing and withdrawal/balance flows.** Read [`CHANGELOG.md`](../CHANGELOG.md) and [`docs/PLATFORM_COLLECTION.md`](PLATFORM_COLLECTION.md), run the 1.0.3 deployment test checklist, and do not enable real transactions until the test-merchant/sandbox checks pass. The author has not completed real-money integration testing for 1.0.3.

This guide covers the server side: PHP-FPM, PHP settings, Nginx, cron and the security/caching choices in the example configs. For the application's own first-run/admin behavior see [`README.md`](../README.md); for the 1.0.3 platform-collection and balance-withdrawal flows see [`docs/PLATFORM_COLLECTION.md`](PLATFORM_COLLECTION.md); for version history see [`CHANGELOG.md`](../CHANGELOG.md); for backup and restore see [`docs/BACKUP.md`](BACKUP.md). Applies to the clean, open-source tree (no production data, dumps, uploads, caches or secrets are shipped).

The examples use these placeholders — replace all of them:

| Placeholder | Meaning |
|---|---|
| `example.com` | your site domain |
| `/var/www/faka` | application directory |
| `/var/www/faka/public` | Nginx document root (must stay `public/`) |
| `/etc/nginx/ssl/faka` | certificate directory |
| `php8.1-fpm.sock` | PHP-FPM socket; adjust to the PHP version you install |

---

## 0. Release 1.0.3 — upgrade from 1.0.2 and deployment testing

**Project name: 发卡网源码** · **Repo: [Gloria56613/faka-source](https://github.com/Gloria56613/faka-source)** · **Current release: 1.0.3** (`FK_VERSION = '1.0.3'` in `app/bootstrap.php`; 2026-12-15). 1.0.2 is the previous open-source baseline, kept as tag/release `v1.0.2` on GitHub.

### Fresh install vs upgrade

- **Fresh 1.0.3 install:** `schema.sql` already contains the new 1.0.3 columns/indexes. Follow README §安装 (`cp app/config.example.php app/config.local.php`, then `php bin/install.php`, then create the first admin via `/register` or `php bin/admin.php create-admin ...`). Do **not** run `migrations/1.0.3.sql` on a fresh install.
- **Upgrade from 1.0.2:** back up, update the code, run `migrations/1.0.3.sql` once, reload PHP-FPM, verify, then test. Details below.

### Upgrade steps (1.0.2 → 1.0.3)

1. **Back up first:** full database dump + `app/config.local.php` (see [`docs/BACKUP.md`](BACKUP.md)). Keep a copy off the host. Confirm MySQL 8.0+.
2. **Update the code** to the 1.0.3 tree. Keep the 1.0.2 tag/code available for reference. There is **no down-migration**; keep the pre-upgrade database backup for a safe rollback. A code-only rollback to 1.0.2 is possible per README (its compatibility is not a data migration), but test it and do not expect 1.0.2 code to understand 1.0.3 platform-collection/withdrawal data.
3. **Run the migration** once against the existing database:
   ```bash
   mysql -u root -p faka < migrations/1.0.3.sql
   ```
   - The script is **not idempotent**; re-running it fails on already-added columns/indexes.
   - It uses `ALTER TABLE`, which commits implicitly in MySQL. If it fails partway, restore the pre-upgrade backup or complete the missing statements before continuing. Rehearse on a copy of production first.
4. **Verify the schema** (all items should exist):
   ```sql
   SHOW COLUMNS FROM merchants LIKE 'pay_mode';
   SHOW COLUMNS FROM orders LIKE 'collect_mode';
   SHOW COLUMNS FROM orders LIKE 'pay_owner_id';
   SHOW COLUMNS FROM orders LIKE 'platform_fee';
   SHOW COLUMNS FROM orders LIKE 'settle_amount';
   SHOW COLUMNS FROM orders LIKE 'paid_verified';
   SHOW INDEX FROM orders WHERE Key_name = 'idx_mid_collect_status';
   SHOW COLUMNS FROM withdraws LIKE 'mode';   -- enum now includes 'platform'
   SHOW INDEX FROM withdraws WHERE Key_name = 'idx_mid_mode_status';
   ```
   Expected additions: `merchants.pay_mode`; `orders.collect_mode`, `pay_owner_id`, `platform_fee`, `settle_amount`, `paid_verified` plus `idx_mid_collect_status`; `withdraws.mode` extended with `platform` plus `idx_mid_mode_status`. Old orders default to `collect_mode=0`, `pay_owner_id=0`; they are **not** converted to platform collection and are not credited to platform balances.
5. **Reload PHP-FPM** so OPcache serves the new code (`systemctl reload php8.1-fpm`; adjust the version). See §5 for PHP/OPcache setup.
6. **Check the UI:** the merchant list now has a 收款方式 column, and the platform admin sees 平台手续费 under 「支付与店铺」 (the current panel heading is “平台手续费（仅平台管理员可配置）”; older notes may call it “平台统一收款设置”). Platform-collected merchants see the balance and application entry on the 余额与提现 page; their payment configuration is locked. The platform admin sees a super-only 「平台代收订单」 entry in the nav and `/admin/orders?scope=platform`, where platform-collected orders, platform fees/settlement, and offline-payment confirmation are available.
7. **Complete deployment testing** using the **「1.0.3 部署实测清单」 in [`CHANGELOG.md`](../CHANGELOG.md)** and the checks in [`docs/PLATFORM_COLLECTION.md`](PLATFORM_COLLECTION.md) §6. Minimum deployment-side checks:
   - platform-collected and merchant-self-collected test storefronts with low-value/sandbox payments; both platform-fee sides (buyer/shop) and both product fee modes;
   - buyer amount, gateway callback, order snapshot (`collect_mode`, `pay_owner_id`, `platform_fee`, `settle_amount`, `paid_verified`) and merchant balance agree;
   - platform-collected orders route to the platform admin's channel; merchant-self-collected orders route to the merchant's channel;
   - a platform-collected merchant cannot save/test payment channels (server rejects), while the platform admin can edit platform channels and fees;
   - a non-super merchant cannot mark a platform-collected order as paid/delivered (including direct POST to `admin/orders?act=deliver`); balance only counts `paid_verified=1` orders;
   - the platform admin can open 「平台代收订单」, confirm an offline payment with 「确认收款并发货」, and see the order enter merchant balance;
   - balance/withdrawal: over-balance and concurrent applications cannot overdraw; the admin can auto-pay (only if the platform 易支付 代付 API is enabled), mark offline-paid, reject (releases the amount), refresh processing status, and (after checking the receiving account) confirm an ambiguous transfer as received; ambiguous gateway responses must keep the amount reserved;
   - platform admin accounts cannot be disabled/deleted in 商户管理; the platform owner's payment configuration drives platform-collected orders;
   - self-collected merchants keep the manual ledger; historical platform-collected balances remain claimable; old 1.0.2 orders still query/redeliver correctly.
8. **Only then** enable platform collection for real merchants. Once verified, take a fresh post-migration backup.

### 1.0.3 notes for operators

- **No new Nginx, PHP-FPM or cron settings are required for 1.0.3**; existing deployment configs and cron remain valid. There is one optional config key, `feedback_email` (default `gloriastudio@163.com`, env `FK_FEEDBACK_EMAIL`), which controls the merchant admin sidebar's 「帮助与反馈 → 建议反馈」 mailto link. Set it to your own address when redeploying a fork, or leave it blank to hide the entry. Platform-fee and withdrawal settings are stored in the database and managed in the admin UI, not in `config.local.php`.
- Platform fee is currently a **single global rate**; no per-merchant rate UI. Auto payout requires the platform admin's 易支付 account to have the transfer/代付 API enabled and configured. There is no automatic refund flow. Platform-collected merchants' payment settings are locked by design; the platform admin manages the platform channels.
- Platform admin accounts are protected from disable/delete in 商户管理 because platform-collected orders depend on the platform owner's payment configuration. Do not remove the low-id platform admin account from the database while platform collection is in use.
- If an auto-payout response is ambiguous (`-97` / `-98`), the withdrawal stays in status 1 and the amount remains reserved; use 刷新状态 to query or 确认已到账 after checking the receiving account. Do not mark it failed manually without verifying no transfer occurred.
- See [`docs/PLATFORM_COLLECTION.md`](PLATFORM_COLLECTION.md) for formulas, states and operator behavior, and [`CHANGELOG.md`](../CHANGELOG.md) for the complete change/test list.

---

## 1. Prerequisites

- **Nginx** (tested config syntax targets Ubuntu 22.04/24.04, nginx 1.18/1.24).
- **PHP 8.1+**. The original production host ran 8.1; **8.1 is end-of-life** and 8.2/8.3/8.4 are recommended. The example socket and systemd command use 8.1 — change them to your version.
- PHP extensions: `pdo_mysql`, `curl`, `openssl`, `mbstring`, `opcache`. The application does **not** require Redis or GD (older notes may have listed them).
- **MySQL 8.0+** (the schema uses MySQL 8 collations such as `utf8mb4_0900_ai_ci`).
- `flock`, `gzip`, `tar`, `mysqldump`, `mktemp` (standard on Ubuntu/Debian; `flock` comes from util-linux).
- The application creates the schema and first admin account through its own flow — see README §安装:
  - `cp app/config.example.php app/config.local.php`
  - `php bin/install.php` (schema only; CLI-only)
  - first platform admin via `/register` or `php bin/admin.php create-admin ...`
  This repository ships **no web installer** and no production SQL dumps.

---

## 2. Files, ownership and permissions

Put the repository at `/var/www/faka`. **Only `public/` is the web root.**

The Nginx config refuses `/app/` and `/install.php` as defence in depth, but never expose the repository root or `deploy/`/`docs/`/`bin/`/`data/`.

Recommended ownership (source code root-owned; only runtime data writable by PHP-FPM):

```bash
# Example: assume PHP-FPM runs as www-data
sudo chown -R root:www-data /var/www/faka
sudo find /var/www/faka -type d -exec chmod 0755 {} +
sudo find /var/www/faka -type f -exec chmod 0644 {} +

# Runtime data (uploads, cache, music) must be writable by PHP-FPM.
# The empty directories ship with .gitkeep; their contents are git-ignored.
sudo chown -R www-data:www-data /var/www/faka/data
sudo find /var/www/faka/data -type d -exec chmod 0775 {} +

# Config with secrets: readable by the FPM user, not by others.
sudo chown root:www-data /var/www/faka/app/config.local.php
sudo chmod 0640 /var/www/faka/app/config.local.php

# Backup script (root runs it via cron)
sudo chmod 0750 /var/www/faka/deploy/backup/backup.sh
```

Do **not** `chown -R www-data` the source tree: a file-write bug would then become code execution. Only `data/` (and possibly a log directory) needs to be writable by the FPM user.

- `data/uploads/` — buyer-facing images uploaded in admin (served directly by Nginx at `/uploads/`).
- `data/music/` — merchant audio (served at `/music/`). Empty by default; do not commit files.
- `data/cache/` — regenerable runtime cache (IP-geo, music metadata); safe to clear.

---

## 3. Configuration and secrets

```bash
cd /var/www/faka
cp app/config.example.php app/config.local.php
# Edit: db_host, db_port, db_name, db_user, db_pass, app_url, app_timezone, debug
# Optional: feedback_email (merchant admin 「建议反馈」 recipient; blank hides the entry)
```

- **Never commit `app/config.local.php` or `.env`.** `.gitignore` covers both; check `git status` before committing.
- `app/config.local.php` is read first. If a key is absent there, the matching `FK_*` environment variable is used as a fallback (see `app/config.example.php`); values in `config.local.php` take precedence. With the shipped PHP-FPM pool (`clear_env = yes`) environment variables from the process environment do not reach workers unless added to the pool, so `config.local.php` is the reliable option for most deployments. Do not put secrets in the Nginx config, PHP-FPM pool file, cron files, or the repository.
- `app_url` should be the HTTPS origin (used for callbacks/mail links); `debug` must be `false` in production (the app's debug stack-trace path is disabled when false). `app_timezone` should match the MySQL session timezone; see §4.
- Rotate any credentials that ever appeared in an old private copy of this package. Start with a new, strong DB password and new payment/SMTP credentials.

---

## 4. Database

Create the database and a dedicated application user (README §安装 has the full copy-paste block). Typical shape:

```sql
CREATE DATABASE faka DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'faka'@'127.0.0.1' IDENTIFIED BY '<strong-random-password>';
GRANT ALL PRIVILEGES ON faka.* TO 'faka'@'127.0.0.1';
FLUSH PRIVILEGES;
```

Then run the application's installer and create the first administrator **as described in README**:

```bash
cd /var/www/faka
php bin/install.php            # creates missing tables from schema.sql; no demo data/admin
```

- First admin: open `/register` on a fresh database (the first registration becomes the platform admin), or preseed with `php bin/admin.php create-admin admin you@example.com` and then use the normal registration flow. See README §安装 step 4.
- The initial `/register` admin entry is visible on the public internet until the first account exists. Create the admin immediately after deployment, restrict `/register` by IP at the Nginx/firewall layer during bring-up, or use the CLI.
- `php bin/install.php` is command-line only; `public/install.php` is intentionally absent and Nginx returns 404 for `/install.php`.
- Fresh 1.0.3 installs use the shipped `schema.sql` (already includes the 1.0.3 platform-collection/withdrawal fields and indexes). Existing 1.0.2 databases must run `migrations/1.0.3.sql` once — see §0. Never import legacy `database/*.sql.gz` or `server_scripts/*.sql` snapshot files.

**Timezone:** the app sets PHP's timezone from `app_timezone` (default `Asia/Shanghai`). `deploy/php/99-hardening.ini` also sets `date.timezone`; keep them consistent and make MySQL use the same zone (for example, set both PHP's and MySQL's timezone to the same region). Mismatched zones show up in order/turnaround displays and payment timestamp fields.

---

## 5. PHP-FPM and PHP settings

Install the example files (adjust PHP version paths):

```bash
PHPVER=8.1   # use the installed version, e.g. 8.3
sudo cp deploy/php/99-faka-upload.ini  /etc/php/$PHPVER/fpm/conf.d/
sudo cp deploy/php/99-opcache-faka.ini /etc/php/$PHPVER/fpm/conf.d/
sudo cp deploy/php/99-hardening.ini    /etc/php/$PHPVER/fpm/conf.d/   # optional but recommended
```

What they do:

- `99-faka-upload.ini`: `upload_max_filesize=20M`, `post_max_size=24M`, matching the app's 20 MB audio limit. Nginx's `client_max_body_size` is 25m. If you change one limit, keep the chain **app limit ≤ PHP upload ≤ PHP post ≤ Nginx body limit**.
- `99-opcache-faka.ini`: OPcache with 128 MB / 10k files, timestamps validated every 60 s for simple deploys. For atomic releases set `validate_timestamps=0` and reload PHP-FPM on each deploy.
- `99-hardening.ini` (optional): `expose_php=Off`, error logging, explicit `date.timezone`, strict session mode. It is loaded after `php.ini`; review/adjust before use. If you uncomment `error_log`, create a writable log directory for the FPM user. Alternatively set these in `php.ini` directly.

PHP-FPM pool:

```bash
sudo cp /etc/php/$PHPVER/fpm/pool.d/www.conf /etc/php/$PHPVER/fpm/pool.d/www.conf.dist
sudo cp deploy/php/www.conf /etc/php/$PHPVER/fpm/pool.d/www.conf
```

- `deploy/php/www.conf` is a **replacement** for the default pool, not an extra pool: it keeps `[www]` and `/run/php/php8.1-fpm.sock`, which would collide with the default file. Update the socket path in both the pool and Nginx if you use another PHP version.
- It sets `user/group = www-data`, `security.limit_extensions = .php`, a conservative `pm.max_children = 10` (size this to available RAM and concurrency; the app makes blocking outbound calls), `request_terminate_timeout = 120s`, and FPM-level `display_errors=off`/`log_errors=on`.
- It contains **no** application credentials and no unrelated environment variables. Do not add app secrets here; put them in `app/config.local.php` or `FK_*` environment variables.

Apply and verify:

```bash
sudo php-fpm$PHPVER -t
sudo systemctl restart php$PHPVER-fpm
php -m | grep -Ei 'pdo_mysql|curl|openssl|mbstring|Zend OPcache'
```

---

## 6. Nginx

```bash
sudo cp deploy/nginx/faka.conf /etc/nginx/sites-available/faka
sudo ln -sf /etc/nginx/sites-available/faka /etc/nginx/sites-enabled/faka
# Edit the file: replace example.com, /var/www/faka, certificate paths and the
# php8.1-fpm.sock name for your PHP version.
sudo nginx -t && sudo systemctl reload nginx
```

Key points about `deploy/nginx/faka.conf`:

- **Only port 443 is served for the site plus port 80 for ACME/redirect.** The example has no extra listeners and no production hostname; configure only the ports you actually expose.
- `root /var/www/faka/public;` — the app is the front controller. Do not change this to the repository root.
- **Security headers at server level**: HSTS, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, and a CSP. The locations deliberately have **no `add_header`** directives: in Nginx, a location-level `add_header` suppresses inheritance of all server-level headers. If you add a custom response header in a location, you must repeat the security headers there (or use an `include` snippet).
- `server_tokens off`; dotfiles are denied; `/app/` is denied as defence in depth; `/install.php` returns 404; `/uploads/` and `/music/` are served directly by Nginx with immutable-safe names and 7-day cache; `/static/` is a general static cache (the app may still serve its own shop assets via PHP; see below).
- **CSP caveat**: the application currently contains inline `<script>`, inline `<style>` and inline event handlers, so `script-src`/`style-src` include `'unsafe-inline'`. This CSP still constrains object embedding, base/form targets, framing, and remote image/media sources. It can be tightened only after the app removes inline JS/CSS/handlers (track that as an app refactor). Test after any template change; do not tighten blindly.
- **HSTS** is enabled with `includeSubDomains`. Enable/keep it only when every hostname under the domain is HTTPS-only; remove `includeSubDomains` otherwise.
- **OCSP stapling** is present only as commented directives: it needs a `resolver` and `ssl_trusted_certificate` (chain) to work. Configure both before enabling; do not enable stapling without a resolver.
- `client_max_body_size 25m` is aligned with the PHP upload settings. `fastcgi_hide_header X-Powered-By` hides any PHP signature that survives `expose_php=Off`.
- The example uses `listen 443 ssl http2;` for Ubuntu 22.04/24.04 (nginx 1.18/1.24). On nginx ≥ 1.25.1 prefer `listen 443 ssl; listen [::]:443 ssl; http2 on;` — the old parameter still works but warns.
- **Caching:** the config no longer forces `Cache-Control: no-cache` on every PHP response. The admin app sends `no-store` itself; any PHP-served assets carry the app's own `Cache-Control`. If you move assets to a real static path, Nginx's `expires` applies and the long-cache block will work. Do not add a location-level `add_header` just to add `immutable` — it would drop the security headers; use `expires` or an include.

Certificates (Let's Encrypt example; adapt to your ACME client):

```bash
sudo certbot certonly --webroot -w /var/www/faka/public -d example.com
# Install/copy fullchain.pem and privkey.pem to the paths in faka.conf, or point the
# ssl_certificate / ssl_certificate_key directives at certbot's live/ paths.
```

The HTTP server keeps `/.well-known/acme-challenge/` before the HTTPS redirect, so HTTP-01 renewal works without disabling the redirect.

---

## 7. Cron

Two `/etc/cron.d` snippets are provided. Install the log directory first:

```bash
sudo install -d -o www-data -g www-data -m 0750 /var/log/faka
sudo install -o root -g root -m 0644 deploy/cron/faka        /etc/cron.d/faka
sudo install -o root -g root -m 0644 deploy/cron/faka-backup /etc/cron.d/faka-backup
sudo install -d -o root -g root -m 0700 /var/backups/faka
```

- `deploy/cron/faka` runs `app/cron.php` **every 5 minutes** as `www-data`:
  payment reconciliation, closing unpaid orders, redelivery, rate-limit cleanup. It uses `flock -n -E 0` on `/var/www/faka/data/.cron.lock` so a run that takes longer than 5 minutes (e.g. polling slow gateways) does not overlap the next one; the skipped invocation exits 0. Output goes to `/var/log/faka/cron.log`.
  - Run it as the PHP-FPM user (the cron snippet includes `www-data` in the user field). Ensure `/var/www/faka/data` is writable by that user; the lock file is covered by `.gitignore` (`data/.*.lock`).
  - Adjust `/usr/bin/php` and `/var/www/faka` if your paths/version differ; cron uses the CLI PHP, so the CLI must be able to read `app/config.local.php`.
  - Do not let the app cron and a backup run conflict; they are independent, but if you use external tooling make sure it does not load the app.
- `deploy/cron/faka-backup` runs `deploy/backup/backup.sh` daily at 03:15 as root; see [`docs/BACKUP.md`](BACKUP.md). The script takes its own lock — do not wrap it in another `flock`.
- If you prefer systemd timers, translate the two commands above and set `RuntimeDirectory=faka`/an equivalent for the lock file; keep the same non-overlap and logging behavior.

Log rotation (example, `/etc/logrotate.d/faka`):

```
/var/log/faka/cron.log {
    weekly
    rotate 12
    compress
    missingok
    notifempty
    create 0640 www-data adm
}
/var/log/faka/backup.log {
    weekly
    rotate 12
    compress
    missingok
    notifempty
    create 0640 root adm
}
```

Verify manually:

```bash
# runs the job once with the same lock path; harmless to run during testing
sudo -u www-data /usr/bin/flock -n -E 0 /var/www/faka/data/.cron.lock \
    /usr/bin/php /var/www/faka/app/cron.php
tail -n 20 /var/log/faka/cron.log
```

---

## 8. Backups

Follow [`docs/BACKUP.md`](BACKUP.md). In short: create `/etc/faka/mysql-backup.cnf` (mode 0600, root-only) with a least-privilege MySQL backup account, install the backup cron, and copy backups off-host/encrypted. The backup script dumps the database and archives `data/uploads` + `data/music`; it does **not** back up secrets (`config.local.php`, `.env`) or caches.

Take a fresh backup immediately **before** running `migrations/1.0.3.sql`, and follow the 1.0.3 version-compatibility note in [`docs/BACKUP.md`](BACKUP.md) when restoring a dump made on an older version.

---

## 9. Post-deploy verification

**Release-specific (1.0.3):** before the generic checks below, confirm the §0 upgrade/schema steps and complete the 「1.0.3 部署实测清单」 in [`CHANGELOG.md`](../CHANGELOG.md) plus [`docs/PLATFORM_COLLECTION.md`](PLATFORM_COLLECTION.md) §6. Fresh 1.0.3 installs must **not** run `migrations/1.0.3.sql`; upgrades from 1.0.2 **must** run it once.

1. **Config/DB/bootstrap**
   ```bash
   php -l app/bootstrap.php        # optional syntax smoke check
   php bin/install.php              # fresh install: creates missing tables; does NOT apply 1.0.3 migrations
   curl -sS -o /dev/null -w '%{http_code}\n' https://example.com/
   ```
   First admin exists (via `/register` or `bin/admin.php create-admin`) before exposing the site widely.
2. **Web exposure** — these must not be served:
   ```bash
   for p in /app/bootstrap.php /README.md /deploy/nginx/faka.conf /docs/DEPLOY.md /install.php /data/cache/; do
     printf '%-28s ' "$p"; curl -sS -o /dev/null -w '%{http_code}\n' "https://example.com$p"
   done
   # expected: 403/404 for all (never 200)
   ```
3. **Headers/caching**
   ```bash
   curl -sI https://example.com/ | grep -Ei 'strict-transport|x-content-type|x-frame|referrer-policy|permissions-policy|content-security|server'
   curl -sI https://example.com/shop/assets/shop.css   # app-served; check Cache-Control is not conflicting
   ```
   Expected: the security headers are present and `server` does not reveal a version. If the app later serves assets through Nginx static locations, expect `Expires`/`Cache-Control` there as well.
4. **Uploads** — upload an image near the 8 MB app limit and an audio file near 20 MB; confirm success and no 413. `upload_max_filesize`/`post_max_size`/`client_max_body_size` must agree.
5. **Cron** — after 5–10 minutes, check `/var/log/faka/cron.log` for a summary line; confirm no overlapping runs during a slow period.
6. **Backup** — run `sudo /var/www/faka/deploy/backup/backup.sh` once, verify `gzip -t` on the new dump and extract the files archive; then test restoring into a scratch database (see BACKUP.md).
7. **Logs** — tail PHP-FPM/Nginx/PHP error logs and the app's own error log; confirm no PHP warnings are leaking to users and `debug` is off.

---

## 10. Operational notes and common pitfalls

- **Assets:** the storefront currently serves `shop.css`/`qrcode.js` through the PHP router (`/shop/assets/...`), which means each request hits PHP-FPM and headers come from the app. The Nginx `/static/` cache block is ready for static assets if/when they are moved out of the router. Do not enable PHP execution under `/uploads/` or `/music/`; the provided configs don't.
- **Header duplication:** the app may still send some headers of its own (e.g. `X-Content-Type-Options`, `X-Frame-Options`). The Nginx-level values here match/strengthen them; duplicate identical headers are harmless, but ideally the app-side duplicates are removed (application owner's call) so Nginx is the single source of truth.
- **CSP:** keep the `'unsafe-inline'` allowance until the frontend is refactored; adding nonces/hashes without moving inline code would break the UI. Test with the browser console open after template changes.
- **HSTS:** once a browser has seen HSTS for a domain, reverting to HTTP for that host will fail until the max-age expires. Make sure the domain and all included subdomains are HTTPS-ready before enabling; consider a shorter max-age during rollout.
- **PHP 8.1 is EOL.** Upgrading PHP changes the socket name and package names; test the app on the new version and update `deploy/php/*`/README references accordingly.
- **Timezone:** application `app_timezone` (config.local.php) and PHP `date.timezone` / MySQL session timezone should agree. The application's setting wins for its own `date()` calls; the database uses its own `NOW()`. Set both.
- **1.0.3 platform collection & balance withdrawals:** platform-collected merchants' payments go through the platform admin's channels and their payment settings are locked; the platform fee is global; auto payout needs the platform 易支付 代付 API; there is no automatic refund. These flows were **not** validated with real money by the author — use the CHANGELOG test checklist and low-value/sandbox amounts first. Platform fee/withdrawal settings live in the DB/admin UI (not `config.local.php`); 1.0.3 needs no new Nginx/PHP/cron configuration. See [`docs/PLATFORM_COLLECTION.md`](PLATFORM_COLLECTION.md).
- **Do not re-introduce** `server_scripts/*.sql`, `database/*.sql.gz`, old `data/uploads`/`data/cache`, real credentials, author-specific hostnames/IPs, or a `public/install.php` into this repository. If you find any, treat the old secrets as compromised and rotate them.
- **Logs** may contain user identifiers (e.g. e-mail addresses in operational messages). Keep log file permissions tight and rotate them.

---

*Maintainer / author attribution: 眠梦. Licensed under MIT — see [`LICENSE`](../LICENSE). Third-party notices: [`THIRD_PARTY_NOTICES.md`](../THIRD_PARTY_NOTICES.md).*
