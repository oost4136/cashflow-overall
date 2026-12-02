# CashFlow Circle — Truehost cPanel Deploy Runbook

Deploy zip: `cashflow-truehost-deploy.zip` (upload this to Truehost)
Live URL: `https://cashflow.oyinoost.com.ng`
Docroot (subdomain): `public_html/cashflow/public`

---

## Step 1 — Create the MySQL database (cPanel)

1. cPanel → **MySQL® Databases**
2. Create database, e.g. `oyinoost_cashflow` (cPanel auto-prefixes your account name)
3. Create a user, e.g. `oyinoost_cashflow` with a strong password
4. Add the user to the database with **ALL PRIVILEGES**
5. Write down the **full** DB name, user, and password — you need them in Step 4

## Step 2 — Upload and extract

1. cPanel → **File Manager** → go to `public_html`
2. Upload `cashflow-truehost-deploy.zip` (32 MB)
3. Right-click the zip → **Extract**. It creates a `cashflow/` folder
4. Optional cleanup: delete the zip after extraction

## Step 3 — Folder permissions (File Manager)

1. In `public_html/cashflow`, select **storage** and **bootstrap**
2. Click **Permissions** → set **755** (writable by owner, readable/executable by others)
3. Open `storage` → `logs` → set **777**
4. Make sure these are writable: `storage/framework/cache`, `storage/framework/sessions`, `storage/framework/views`

## Step 4 — Configure `.env` (File Manager → Edit)

Open `public_html/cashflow/.env` and fill in real values:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://cashflow.oyinoost.com.ng

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=oyinoost_cashflow      # ← real DB name from Step 1
DB_USERNAME=oyinoost_cashflow      # ← real DB user
DB_PASSWORD=YOUR_REAL_PASSWORD     # ← real DB password

SESSION_LIFETIME=43200             # 30 days — keeps PWA users logged in

# Kuda webhook auth — REQUIRED since the Aug 2026 security update:
# deposits are REJECTED (fail-closed) unless these three values are set
KUDA_WEBHOOK_USERNAME=set_real_values
KUDA_WEBHOOK_PASSWORD=set_real_values
KUDA_WEBHOOK_SECRET=set_real_values

# Used by ProductionSeeder to create the admin account (min 12 chars password)
ADMIN_EMAIL=you@yourdomain.com
ADMIN_PASSWORD=YOUR_STRONG_ADMIN_PASSWORD
```

Mail uses the **Brevo SMTP relay** (free, 300 emails/day) — see Post-launch TODO #1 below for full setup. Do **not** use the Truehost mailbox SMTP: Truehost's shared server has a broken HELO/PTR (`das119b.truehost.cloud` has no A record), so Gmail drops mail sent from it.

The `APP_KEY` is already generated — do not change it.

## Step 5 — Subdomain (cPanel)

1. cPanel → **Domains** (or **Subdomains**)
2. Create `cashflow.oyinoost.com.ng`
3. Set **document root** to: `public_html/cashflow/public`
   - If the subdomain already exists, **edit** it and change the document root
4. Your site must load from `public` so the `.htaccess` + `index.php` handle routing

## Step 6 — PHP version (cPanel)

1. cPanel → **MultiPHP Manager**
2. Select the `cashflow.oyinoost.com.ng` domain
3. Set PHP to **8.2 or newer** (recommended 8.3/8.4; the app needs 8.2+)

## Step 7 — SSL (cPanel)

1. cPanel → **SSL/TLS Status** or **Let's Encrypt SSL**
2. Issue/install a certificate for `cashflow.oyinoost.com.ng` (include www if used)
3. Enable **Force HTTPS** so all traffic redirects to `https://`

## Step 8 — Migrations, seed, caches

### If your plan has **Terminal** (cPanel → Terminal):

```bash
cd ~/public_html/cashflow

# create uploads symlink (public/storage)
php artisan storage:link

# tables only (clean DB — NO demo members/circles)
php artisan migrate --force

# admin account + site content (reads ADMIN_EMAIL / ADMIN_PASSWORD from .env)
php artisan db:seed --class=ProductionSeeder --force

# production caches
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### No Terminal? One-time web setup script (temporary):

1. Create `public_html/cashflow/public/setup-temp.php` with:

```php
<?php
// TEMPORARY setup script — DELETE IMMEDIATELY AFTER USE
if (($_GET['token'] ?? '') !== 'CHANGE_THIS_TOKEN') { http_response_code(404); exit; }
define('LARAVEL_START', microtime(true));
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
Illuminate\Support\Facades\Artisan::call('storage:link');
Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true, '--class' => 'ProductionSeeder']);
echo 'SETUP DONE';
```

2. Visit `https://cashflow.oyinoost.com.ng/setup-temp.php?token=CHANGE_THIS_TOKEN`
3. **Delete the file immediately** after it says `SETUP DONE`

## Step 9 — Cron job (CRITICAL)

The app's automation (auto-deductions, payouts, reminders) **must** run or circles won't process.

> **Important (Truehost):** do **NOT** use `artisan schedule:run`. Truehost shared hosting blocks `proc_open`, so the scheduler fails every minute with `Operation not permitted` (exit 254) and the jobs never run. Call the commands **directly** instead.

Replace `<CPANEL_USERNAME>` with your account username (shown top-left in cPanel; path is `/home/<username>/`). PHP path is `/opt/cpanel/ea-php84/root/usr/bin/php` — adjust to your MultiPHP version (e.g. `ea-php83`) if needed.

1. cPanel → **Cron Jobs** → add, every minute:

```
* * * * * /opt/cpanel/ea-php84/root/usr/bin/php /home/<CPANEL_USERNAME>/public_html/cashflow/artisan process:circles >> /home/<CPANEL_USERNAME>/public_html/cashflow/storage/logs/cron.log 2>&1
```

2. Add, daily at 01:00:

```
0 1 * * * /opt/cpanel/ea-php84/root/usr/bin/php /home/<CPANEL_USERNAME>/public_html/cashflow/artisan notifications:reminders >> /home/<CPANEL_USERNAME>/public_html/cashflow/storage/logs/cron.log 2>&1
0 1 * * * /opt/cpanel/ea-php84/root/usr/bin/php /home/<CPANEL_USERNAME>/public_html/cashflow/artisan circles:check-pending >> /home/<CPANEL_USERNAME>/public_html/cashflow/storage/logs/cron.log 2>&1
0 1 * * * /opt/cpanel/ea-php84/root/usr/bin/php /home/<CPANEL_USERNAME>/public_html/cashflow/artisan circles:complete-expired >> /home/<CPANEL_USERNAME>/public_html/cashflow/storage/logs/cron.log 2>&1
```

3. Save. Check `storage/logs/cron.log` after ~2 minutes to confirm `process:circles` runs.

## Step 10 — Verify launch

- Visit `https://cashflow.oyinoost.com.ng`
- Login: `admin@cashflow.com` / `password`
- **Change the admin password immediately**
- Watch `storage/logs/laravel.log` (set `APP_DEBUG=true` temporarily to see errors)

Seeded demo logins (password = `password`): `member1@cashflow.com` … `member5@cashflow.com`

---

## Go-live update procedure (deploying over an existing install)

Use this when the site is already live and you're shipping a code update.

1. **Upload** `cashflow-go-live.zip` to `public_html/` → **Extract** (overwrites app files; the zip contains NO `.env`, so your server config survives)
2. **Edit `.env`**: add/update the Brevo mail keys (see Post-launch TODO #1) and `ADMIN_EMAIL` / `ADMIN_PASSWORD`
3. **Reset DB + seed production data** (⚠️ deletes ALL existing users/circles — demo accounts included):
   ```bash
   php artisan migrate:fresh --force
   php artisan db:seed --class=ProductionSeeder --force
   ```
4. **Rebuild caches**: `php artisan config:cache && php artisan route:cache && php artisan view:cache`
5. Verify: login as admin, Admin → Settings → Send Test Email, check `storage/logs/laravel.log`

---

## Post-launch TODOs (required for real money/email)

1. **Email (Brevo HTTP API transport — required for Gmail delivery)**: Truehost's server HELO (`das119b.truehost.cloud`) has no A record, so Gmail drops mail sent from it. The app uses Brevo's **HTTP API transport** (custom `BrevoApiTransport`, sends over port 443 — immune to SMTP port blocks on shared hosting):
   - Create a Brevo account (free, 300 emails/day).
   - Brevo → **Senders & IPs → Domains** → add `cashflow.oyinoost.com.ng` → add the generated ownership TXT + DKIM records in **cPanel → Zone Editor** → **Authenticate** (up to 48h).
   - Brevo → **SMTP & API** → generate an **API key (v3)** (starts with `xkeysib-`). Note: an *SMTP key* will NOT work with this transport — it must be the API key.
   - In `.env` set:
     ```env
     MAIL_MAILER=brevo-api
     BREVO_API_KEY=xkeysib-...
     MAIL_FROM_ADDRESS=noreply@cashflow.oyinoost.com.ng
     ```
     (MAIL_HOST/PORT/USERNAME/PASSWORD are ignored by this transport and can be removed.)
   - Run `php artisan optimize:clear` (**required** — cached config ignores `.env` edits). Test via **Admin → Settings → Send Test Email**. New registrations are auto-verified; mail is used for reminders/payout alerts. Also add a DMARC TXT at `_dmarc.cashflow.oyinoost.com.ng`: `v=DMARC1; p=none; rua=mailto:noreply@cashflow.oyinoost.com.ng`.
2. **Kuda**: `KUDA_EMAIL` and `KUDA_API_KEY` in `.env` are empty — fill in production keys when the Kuda integration goes live. **Webhook auth (required since Aug 2026):** set `KUDA_WEBHOOK_USERNAME`, `KUDA_WEBHOOK_PASSWORD` and `KUDA_WEBHOOK_SECRET` in `.env` and configure matching values on Kuda's dashboard. The webhook endpoint now **fails closed** — if these are missing, all automatic deposits are rejected (with an error logged to `storage/logs/laravel.log`).
3. **Queue**: running on `sync` (notifications send inline). Upgrade path on shared hosting: keep `sync`, or set up a cron queue worker (`* * * * * php artisan queue:work --once`).

## Troubleshooting

| Symptom | Fix |
|---|---|
| 500 error | `APP_DEBUG=true`, check `storage/logs/laravel.log` |
| Migration fails dropping FK on `ledgers.user_id` (errno 1091) | Apply `migration-fix.zip` (extract in `public_html/cashflow`, overwrites one migration file), then `php artisan migrate:fresh --seed --force` |
| Cron logs `proc_open` / `Operation not permitted` (exit 254) | You used `schedule:run` — replace with direct commands per Step 9 |
| White page | PHP version < 8.2 in MultiPHP; check `vendor/` extracted |
| CSS/JS broken | `public/build/` must exist (it's in the zip); clear browser cache |
| "Database does not exist" | Fix `DB_*` in `.env`, run `config:clear`, re-run migrate |
| Circles not advancing | Cron job missing or wrong path in Step 9 |
| Can't upload files / broken /storage/ images | re-run `php artisan storage:link` (Terminal) |
| Login fails after deploy | run `php artisan migrate` + `db:seed`; check admin creds |
| Emails not sending / verification never arrives | Truehost SMTP HELO/PTR is broken (`das119b.truehost.cloud` has no A record) — use the Brevo API transport per Post-launch TODO #1, then `php artisan optimize:clear`. Verify with Admin → Settings → Send Test Email |
| Kuda deposits stop appearing after Aug 2026 update | Webhook auth env vars missing — set `KUDA_WEBHOOK_USERNAME/PASSWORD/SECRET` in `.env`, run `php artisan config:clear && php artisan config:cache`; rejected attempts are logged as errors |
| Users logged out / 419 after idle (pre-Aug-2026 installs) | Set `SESSION_LIFETIME=43200` in `.env` + rebuild caches; ensure latest `sw.js` (`cashflow-v5`) is served — hard-refresh the PWA |
| `migrate` fails: "Base table or view already exists" (errno 1050) | A table exists but its migration isn't recorded (partial earlier deploy). Make the migration idempotent (`if (Schema::hasTable(...)) return;`) and re-run `php artisan migrate --force` — never drop the table blindly, it may hold data |

## Backup (nightly, automated)

1. Upload `deploy/backup-cashflow.sh` to `/home/<CPANEL_USERNAME>/backups/backup-cashflow.sh`
2. Edit it: fill in `DB_NAME` / `DB_USER` / `DB_PASS` (same as the app's `.env`)
3. cPanel → **Cron Jobs** → add, daily at 02:00:

```
0 2 * * * /bin/sh /home/<CPANEL_USERNAME>/backups/backup-cashflow.sh >> /home/<CPANEL_USERNAME>/backups/backup.log 2>&1
```

4. Next day, check `/home/<CPANEL_USERNAME>/backups/backup.log` shows `OK:` and a `cashflow-YYYY-MM-DD_HHMM.sql.gz` file exists.

Backups older than 7 days are deleted automatically. For extra safety also do a monthly manual copy: cPanel → **Backup** (full home dir) + **Backup Wizard** → MySQL dump — download and store off-server.
