# CashFlow Circle — Deployment Guide (Truehost)

## Prerequisites

- Truehost PHP hosting plan (with MySQL support)
- SSH access (if available) or FTP/cPanel access
- PHP 8.1+
- MySQL 5.7+ or 8.0+
- Composer installed locally
- Node.js installed locally (for building assets)

## Step 1: Local Setup

```bash
# Clone/create the project
composer create-project laravel/laravel cashflow
cd cashflow

# Install dependencies
composer install
npm install && npm run build

# Set up environment
cp .env.example .env
php artisan key:generate

# Configure local database in .env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cashflow
DB_USERNAME=root
DB_PASSWORD=

# Run migrations and seed
php artisan migrate --seed
```

## Step 2: Prepare for Production

```bash
# Generate app key (if not done)
php artisan key:generate

# Set production env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

# Build assets for production
npm run build
```

## Step 3: Upload to Truehost

### Via cPanel File Manager:
1. Zip the entire project (excluding `node_modules`, `.git`, `vendor`)
2. Upload zip to `public_html/cashflow/`
3. Upload `vendor/` separately (too large for zip)
4. Extract on server

### Via SSH (if available):
```bash
# From local machine
scp -r . user@server:/home/user/public_html/cashflow/

# On server
cd /home/user/public_html/cashflow
composer install --no-dev --optimize-autoloader
```

### Via Git:
```bash
# On Truehost (if git available)
git clone https://github.com/yourrepo/cashflow.git
cd cashflow
composer install --no-dev
npm run build
```

## Step 4: Server Configuration

### .env on server:
```env
APP_NAME="CashFlow Circle"
APP_ENV=production
APP_KEY=base64:your-generated-key
APP_DEBUG=false
APP_URL=https://app.cashflow.oyinoost.com.ng

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=your_truehost_db
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password

SESSION_DRIVER=file
CACHE_DRIVER=file
QUEUE_CONNECTION=sync

KUDA_API_URL=https://kuda-openapi.kuda.com/v2.1
KUDA_EMAIL=
KUDA_API_KEY=
KUDA_WEBHOOK_USERNAME=
KUDA_WEBHOOK_PASSWORD=
KUDA_WEBHOOK_SECRET=

BVN_ALLOW_MOCK=false

VAPID_PUBLIC_KEY=
VAPID_PRIVATE_KEY=
VAPID_EMAIL="mailto:admin@cashflow.oyinoost.com.ng"

FCM_CREDENTIALS_PATH=/home/USER/firebase-service-account.json
# Or set these three instead of FCM_CREDENTIALS_PATH:
FCM_PROJECT_ID=
FCM_CLIENT_EMAIL=
FCM_PRIVATE_KEY=
```

Kuda credentials can also be set in **Admin → Settings**; those values take precedence over `.env`. If Kuda is unavailable in production, virtual-account creation fails explicitly instead of generating a fake account number.

`BVN_ALLOW_MOCK=true` deliberately accepts any 11-digit BVN and is intended only for local/staging. Leave it `false` in production until a real BVN provider is integrated; verification will then return a friendly error.

### folder permissions:
```bash
chmod -R 755 storage
chmod -R 755 bootstrap/cache
chmod -R 777 storage/logs
```

## Step 5: Domain Setup

The marketing site can stay on `cashflow.oyinoost.com.ng`. The Laravel API and Android app use
`app.cashflow.oyinoost.com.ng`.

1. Point the domain to Truehost nameservers
2. In cPanel, create the subdomain `app.cashflow.oyinoost.com.ng`
3. Set its document root to `public_html/cashflow/public`
4. Enable SSL (Let's Encrypt via Truehost)
5. Confirm the API is reachable:

```bash
curl https://app.cashflow.oyinoost.com.ng/api/v1/health
# {"status":"ok"}
```

## Step 6: Database Setup

1. Create MySQL database in cPanel
2. Create database user with full privileges
3. Update `.env` with credentials
4. Run migrations:
```bash
php artisan migrate --force
php artisan db:seed --force
```

## Step 7: Post-Deployment

```bash
# Clear caches
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Test
# Visit https://app.cashflow.oyinoost.com.ng/api/v1/health
# Web login: admin@cashflow.com / password
```

## Step 8: Scheduler (Required)

Pending circle activation/expiry, deductions, and reminders are registered in `routes/console.php`. The scheduler must run once every minute.

### SSH / system cron

```cron
* * * * * cd /path/to/cashflow && php artisan schedule:run >> /dev/null 2>&1
```

### Truehost cPanel

Go to **Cron Jobs** and add a job with:

- Minute: `*`
- Hour: `*`
- Day: `*`
- Month: `*`
- Weekday: `*`
- Command: `cd /home/USER/public_html/cashflow && /usr/bin/php artisan schedule:run >> /dev/null 2>&1`

Replace `USER` and the PHP path with the values for your hosting account.

### Verify

```bash
php artisan schedule:list
php artisan circles:check-pending
```

Without this cron, circles with a past `start_date` will not auto-activate or expire, and automated reminders will stop.

## Step 9: Android Push Notifications (FCM)

1. Create or open the Firebase project for CashFlow Circle.
2. Add an Android app with package name `com.cashflow.circle`.
3. Download `google-services.json` and place it at `mobile-android/app/google-services.json`.
4. In Firebase project settings, generate a service account private key JSON.
5. Upload that file outside the web root, for example `/home/USER/firebase-service-account.json`, and
   set `FCM_CREDENTIALS_PATH` in `.env`. It must be readable by PHP.
6. If you cannot use a file path, set `FCM_PROJECT_ID`, `FCM_CLIENT_EMAIL`, and `FCM_PRIVATE_KEY`
   instead. Keep the private key quoted and preserve its newlines.
7. Apply the settings and build:

```bash
php artisan config:clear
cd mobile-android
./gradlew assembleDebug
```

The Android app registers its FCM token on sign-in through `/api/v1/push/subscribe`. Invalid or
unregistered tokens are removed automatically. Without Firebase credentials, web push can still work
when the `VAPID_*` keys are configured, but Android alerts will not be delivered.

## Troubleshooting

| Issue | Solution |
|-------|----------|
| 500 Error | Check `storage/logs/laravel.log`, set `APP_DEBUG=true` temporarily |
| CSS/JS not loading | Run `npm run build`, check `public/build/` exists |
| Database connection | Verify `.env` credentials, check MySQL is running |
| Permission denied | `chmod -R 755 storage bootstrap/cache` |
| White page | Check PHP version (needs 8.1+), check `vendor/` exists |

## Backup Strategy

```bash
# Database backup
mysqldump -u user -p cashflow > backup_$(date +%Y%m%d).sql

# Full backup
tar -czf cashflow_backup_$(date +%Y%m%d).tar.gz /path/to/cashflow
```
