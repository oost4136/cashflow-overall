# CashFlow Circle — shared web + API deployment

One Laravel install, one database, two hostnames:

```
cashflow.oyinoost.com.ng    ─┐
                             ├──→ public_html/cashflow-app ──→ one MySQL database
app.cashflow.oyinoost.com.ng ┘
```

- `cashflow.oyinoost.com.ng` — existing web/PWA URL (kept)
- `app.cashflow.oyinoost.com.ng` — Android API base URL
- Both document roots: `public_html/cashflow-app/public`
- Existing `public_html/cashflow` + its database are kept as a rollback until launch is verified.

Deploy bundle: `cashflow-app-deploy.zip` (≈60 MB, current repo)
App root: `public_html/cashflow-app`

---

## 0. Back up the old site (rollback safety)

Before changing anything:

1. cPanel → **Backup Wizard** → **MySQL Databases** → download the current DB dump.
2. File Manager → right-click `public_html/cashflow` → **Compress** → download the zip.
3. Keep both off-server until the new site is verified.

The old site can be removed after launch; until then it is the rollback.

## 1. Create the MySQL database

cPanel → **MySQL® Databases**

1. Create a database, e.g. `oyinoost_cashflow_app`
2. Create a user with a strong password
3. Add the user to the database with **ALL PRIVILEGES**
4. Note the **full** names, e.g. `oyinoost_cashflow_app` / `oyinoost_cashflowapp`

## 2. Upload and extract

cPanel → **File Manager** → `public_html`

1. Upload `cashflow-app-deploy.zip`
2. Right-click → **Extract** — creates `public_html/cashflow-app`
3. **Delete the zip** after extraction (it contains secrets in `.env.production`)

## 3. Upload the Firebase service-account key

Upload your local `storage/firebase-service-account.json` to:

```
public_html/cashflow-app/storage/firebase-service-account.json
```

Never under `public/`. Permissions `600` (or `644`).

## 4. Configure `.env`

Edit `public_html/cashflow-app/.env.production` and replace:

| Placeholder | Replace with |
|---|---|
| `CHANGE_ME_DB_NAME` | full DB name from step 1 |
| `CHANGE_ME_DB_USER` | full DB user from step 1 |
| `CHANGE_ME_DB_PASSWORD` | DB password |
| `CHANGE_ME_ADMIN_EMAIL` | your admin login email |
| `CHANGE_ME_ADMIN_PASSWORD` | strong admin password (**12+ chars**) |
| `<CPANEL_USER>` | cPanel username (top-right of cPanel) |
| `CHANGE_ME_WEBHOOK_SECRET` | only when Kuda goes live |

Then rename `.env.production` → `.env`.

`APP_KEY` is already generated — do not change it.
`APP_URL` stays `https://cashflow.oyinoost.com.ng` so web links, password-reset emails
and redirects keep using the main domain. The API works on both hosts.

## 5. Permissions

Set `storage/` and `bootstrap/` to **755**. Make these writable (775 or 777):

```
storage/logs
storage/framework/cache
storage/framework/sessions
storage/framework/views
bootstrap/cache
```

## 6. PHP and SSL

1. cPanel → **MultiPHP Manager** → set both domains to PHP **8.2+** (8.3/8.4 recommended)
2. cPanel → **SSL/TLS Status** → run **AutoSSL** for:
   - `cashflow.oyinoost.com.ng` (already has one)
   - `app.cashflow.oyinoost.com.ng`
3. Enable **Force HTTPS** for both

## 7. Migrate and seed (new, empty database)

### With cPanel Terminal

```bash
cd ~/public_html/cashflow-app
php artisan storage:link
php artisan migrate --force
php artisan db:seed --class=ProductionSeeder --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Without Terminal (temporary web script)

1. Create `public_html/cashflow-app/public/setup-temp.php`:

```php
<?php
// TEMPORARY — DELETE IMMEDIATELY AFTER USE
if (($_GET['token'] ?? '') !== 'CHANGE_THIS_RANDOM_TOKEN') { http_response_code(404); exit; }
define('LARAVEL_START', microtime(true));
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
Illuminate\Support\Facades\Artisan::call('storage:link');
Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true, '--class' => 'ProductionSeeder']);
Illuminate\Support\Facades\Artisan::call('config:cache');
Illuminate\Support\Facades\Artisan::call('route:cache');
Illuminate\Support\Facades\Artisan::call('view:cache');
echo 'SETUP DONE';
```

2. Visit `https://app.cashflow.oyinoost.com.ng/setup-temp.php?token=CHANGE_THIS_RANDOM_TOKEN`
3. **Delete `setup-temp.php` immediately** after `SETUP DONE`.

## 8. Create the API subdomain

cPanel → **Domains** → **Create**

- Domain: `app.cashflow.oyinoost.com.ng`
- Document root: `public_html/cashflow-app/public`

DNS is on the same Truehost/Cloudoon nameservers, so the `app` A record is added
automatically. If not: **Zone Editor** → `app` → `A` → `102.212.246.83`.

Test before cutover:

- `https://app.cashflow.oyinoost.com.ng/api/v1/health` → JSON `status: ok`
- `https://app.cashflow.oyinoost.com.ng/` → login page

## 9. Cut the web domain over

Only after the app subdomain works:

1. cPanel → **Domains** → `cashflow.oyinoost.com.ng` → **Manage** / edit
2. Change **Document Root** from `public_html/cashflow/public` to
   `public_html/cashflow-app/public`
3. Open `https://cashflow.oyinoost.com.ng/` and confirm the new login page loads

Rollback: change the document root back to `public_html/cashflow/public`.

## 10. Cron jobs (CRITICAL)

Do **not** use `artisan schedule:run` on Truehost — `proc_open` is blocked and
the scheduler exits 254. Call the commands directly.

**Remove any old cron entries** that point at `public_html/cashflow/artisan`, then add:

Every minute:

```
* * * * * /opt/cpanel/ea-php84/root/usr/bin/php /home/<CPANEL_USER>/public_html/cashflow-app/artisan process:circles >> /home/<CPANEL_USER>/public_html/cashflow-app/storage/logs/cron.log 2>&1
* * * * * /opt/cpanel/ea-php84/root/usr/bin/php /home/<CPANEL_USER>/public_html/cashflow-app/artisan circles:check-pending >> /home/<CPANEL_USER>/public_html/cashflow-app/storage/logs/cron.log 2>&1
```

Daily at 01:00:

```
0 1 * * * /opt/cpanel/ea-php84/root/usr/bin/php /home/<CPANEL_USER>/public_html/cashflow-app/artisan notifications:reminders >> /home/<CPANEL_USER>/public_html/cashflow-app/storage/logs/cron.log 2>&1
0 1 * * * /opt/cpanel/ea-php84/root/usr/bin/php /home/<CPANEL_USER>/public_html/cashflow-app/artisan circles:complete-expired >> /home/<CPANEL_USER>/public_html/cashflow-app/storage/logs/cron.log 2>&1
```

Adjust `ea-php84` to the PHP version selected in MultiPHP.
After ~2 minutes check `storage/logs/cron.log`.

## 11. Verify launch

1. `https://app.cashflow.oyinoost.com.ng/api/v1/health` → JSON `status: ok`
2. `https://cashflow.oyinoost.com.ng/` → new login page, CSS/JS working
3. Log in with `ADMIN_EMAIL` / `ADMIN_PASSWORD`, then change the password
4. Admin → Settings → **Send Test Email** (confirms Brevo)
5. Install the APK built against `https://app.cashflow.oyinoost.com.ng/api/v1/`
6. Log in on the phone with the same account created on the web — this proves the shared database
7. Check `push_subscriptions` has a fresh Android token
8. Background the app and send a test push

Server-side push check:

```php
$row = DB::table('push_subscriptions')->where('platform', 'android')->orderByDesc('id')->first();
echo app(App\Services\FcmService::class)->send($row->token, 'CashFlow test', 'Production push works');
```

## 12. After launch

- Remove the old `public_html/cashflow` folder and old database once satisfied
  (keep the downloaded backups)
- Build a signed release APK/AAB (the current release build is unsigned)
- Change the admin password immediately

## Troubleshooting

| Symptom | Fix |
|---|---|
| `app.cashflow...` does not resolve | Create the subdomain in cPanel; add `app` A record `102.212.246.83` |
| 500 error | Set `APP_DEBUG=true` temporarily, read `storage/logs/laravel.log` |
| White page / 404 on `/` | Document root must be `.../cashflow-app/public` |
| CSS/JS missing | `public/build` must exist (it is in the bundle); `public/hot` must not exist |
| `could not find driver` | Enable `pdo_mysql` / select PHP 8.2+ in MultiPHP |
| Database does not exist | Fix `DB_*` in `.env`, run `php artisan config:clear` |
| Admin not created | `ADMIN_PASSWORD` must be 12+ chars; re-run `php artisan db:seed --class=ProductionSeeder --force` |
| Web still shows old data | Main domain docroot still points at `public_html/cashflow/public` (step 9) |
| Mail not delivered | `MAIL_MAILER=brevo-api` + valid `BREVO_API_KEY`; run `php artisan optimize:clear` |
| FCM send returns false | `FCM_CREDENTIALS_PATH` wrong/unreadable; check `storage/logs/laravel.log` |
| Cron log shows `proc_open` | You used `schedule:run`; use the direct commands in step 10 |
| Login redirects to wrong host | `APP_URL` must be `https://cashflow.oyinoost.com.ng`; rebuild config cache |
