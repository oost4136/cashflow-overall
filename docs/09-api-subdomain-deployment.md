# CashFlow Circle — API subdomain deployment (`app.cashflow.oyinoost.com.ng`)

This is the runbook for deploying the Laravel backend that the Android app calls.
It is separate from the marketing site (`cashflow.oyinoost.com.ng`, docroot
`public_html/cashflow/public`).

Deploy bundle: `cashflow-app-deploy.zip` (≈60 MB, built from the current repo)
Live target: `https://app.cashflow.oyinoost.com.ng`
Server IP: `102.212.246.83` (same Truehost server as the main site)
App root: `public_html/cashflow-app`
Document root: `public_html/cashflow-app/public`

---

## 0. What is already prepared in the bundle

- Full Laravel app + `vendor/` (no Composer run needed on the server)
- Compiled frontend assets in `public/build` (no npm on the server)
- `.env.production` pre-filled with:
  - fresh `APP_KEY`
  - Brevo API key (transactional email)
  - VAPID keys (PWA web push)
  - `APP_URL=https://app.cashflow.oyinoost.com.ng`
- `DEPLOY-README.md` (short version of this file)

**Not** in the bundle (must be added on the server):

- `.env` (you rename/edit `.env.production`)
- `storage/firebase-service-account.json` (FCM secret — upload separately)
- The MySQL database

---

## 1. Create the MySQL database

cPanel → **MySQL® Databases**

1. Create a database, e.g. `oyinoost_cashflow_app`
2. Create a user with a strong password
3. Add the user to the database with **ALL PRIVILEGES**
4. Note the **full** names — cPanel prefixes them with your account name, e.g.
   `oyinoost_cashflow_app` / `oyinoost_cashflowapp`

## 2. Create the subdomain

cPanel → **Domains** (or **Subdomains**) → **Create**

- Domain: `app.cashflow.oyinoost.com.ng`
- Document root: `public_html/cashflow-app/public`
- Do **not** point it at `public_html/cashflow` — that is the marketing site.

Because DNS is hosted on the same Truehost/Cloudoon nameservers, cPanel adds the
`app` A record automatically. If it does not, add it manually in
**Zone Editor**: `app` → `A` → `102.212.246.83`.

## 3. Upload and extract

cPanel → **File Manager** → `public_html`

1. Upload `cashflow-app-deploy.zip`
2. Right-click → **Extract** (creates `public_html/cashflow-app`)
3. Delete the zip after extraction (it contains `.env.production` with secrets)

## 4. Upload the Firebase service-account key

In File Manager, upload your local
`storage/firebase-service-account.json` to:

```
public_html/cashflow-app/storage/firebase-service-account.json
```

Never place this file under `public/`. Set permissions to `600` (or `644` if 600
is not allowed).

## 5. Configure `.env`

In `public_html/cashflow-app`, edit `.env.production` and replace:

| Placeholder | Replace with |
|---|---|
| `CHANGE_ME_DB_NAME` | full DB name from step 1 |
| `CHANGE_ME_DB_USER` | full DB user from step 1 |
| `CHANGE_ME_DB_PASSWORD` | DB password |
| `CHANGE_ME_ADMIN_EMAIL` | your admin login email |
| `CHANGE_ME_ADMIN_PASSWORD` | strong admin password (**12+ characters**) |
| `<CPANEL_USER>` | your cPanel username (top-right of cPanel) |
| `CHANGE_ME_WEBHOOK_SECRET` | only when Kuda goes live (see below) |

Then rename `.env.production` → `.env`.

`APP_KEY` is already generated — do not change it.

### Kuda webhook

`KUDA_API_KEY`, `KUDA_WEBHOOK_USERNAME` and `KUDA_WEBHOOK_PASSWORD` are empty
because Kuda is not live yet. The webhook fails closed until all three are set;
configure matching values on the Kuda dashboard at the same time.

## 6. Permissions

Set `storage/` and `bootstrap/` to **755**. Make these writable (775 or 777):

```
storage/logs
storage/framework/cache
storage/framework/sessions
storage/framework/views
bootstrap/cache
```

## 7. PHP version

cPanel → **MultiPHP Manager** → select `app.cashflow.oyinoost.com.ng` →
PHP **8.2 or newer** (8.3/8.4 recommended).

## 8. SSL

cPanel → **SSL/TLS Status** → run **AutoSSL** for
`app.cashflow.oyinoost.com.ng`. Enable **Force HTTPS**.

Do this before testing the Android app — release builds call `https://`.

## 9. Migrate and seed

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

## 10. Cron jobs (CRITICAL)

Do **not** use `artisan schedule:run` on Truehost — `proc_open` is blocked and
the scheduler exits 254. Call the commands directly.

Replace `<CPANEL_USER>` and adjust `ea-php84` to the PHP version from step 7.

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

After ~2 minutes check `storage/logs/cron.log`.

## 11. Verify

1. `https://app.cashflow.oyinoost.com.ng/api/v1/health` → JSON with status `ok`
2. `https://app.cashflow.oyinoost.com.ng/` → login page with working CSS/JS
3. Log in with `ADMIN_EMAIL` / `ADMIN_PASSWORD`, then change the password
4. Admin → Settings → **Send Test Email** (confirms Brevo)
5. Install the release/debug APK built against the production URL
6. Log in on the phone; check `push_subscriptions` has a fresh Android token
7. Send a test push with the app backgrounded

## 12. Post-deploy Android push check (server side)

```php
$row = DB::table('push_subscriptions')->where('platform', 'android')->orderByDesc('id')->first();
echo app(App\Services\FcmService::class)->send($row->token, 'CashFlow test', 'Production push works');
```

## Troubleshooting

| Symptom | Fix |
|---|---|
| `app.cashflow...` does not resolve | Create the subdomain in cPanel; add the `app` A record `102.212.246.83` in Zone Editor |
| 500 error | Set `APP_DEBUG=true` temporarily, read `storage/logs/laravel.log` |
| White page / 404 on `/` | Document root must be `.../cashflow-app/public` |
| CSS/JS missing | `public/build` must exist (it is in the bundle); check `public/hot` is absent |
| `could not find driver` | Enable `pdo_mysql` / select PHP 8.2+ in MultiPHP |
| Database does not exist | Fix `DB_*` in `.env`, run `php artisan config:clear` |
| Admin not created | `ADMIN_PASSWORD` must be 12+ chars; re-run `php artisan db:seed --class=ProductionSeeder --force` |
| Mail not delivered | `MAIL_MAILER=brevo-api` + valid `BREVO_API_KEY`; run `php artisan optimize:clear` |
| FCM send returns false | `FCM_CREDENTIALS_PATH` wrong/unreadable or service account invalid; check `storage/logs/laravel.log` |
| Cron log shows `proc_open` | You used `schedule:run`; use the direct commands in step 10 |
| Login redirects to wrong host | `APP_URL` must be exactly `https://app.cashflow.oyinoost.com.ng`; rebuild config cache |
