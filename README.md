# CashFlow Circle

A **Rotating Savings and Credit Association (ROSCA)** platform — automated circle/ajo system built with Laravel.

## Features

- **Wallet System** — Available + locked balance management
- **Auto-Deduction Engine** — Automatic contribution collection
- **Circle Management** — Create, join, pause, resume circles
- **Payout Rotation** — Automated payout scheduling
- **Multiple Hands** — Hold 1-3 slots for larger payouts
- **Penalty System** — Auto-penalty for defaults
- **Transparent Ledger** — Complete transaction history
- **Admin Panel** — Full control over circles and members
- **Payout Calendar** — Visual schedule of payouts
- **BVN Trust** — Bank verification for trust building

## Tech Stack

| Component | Technology |
|-----------|------------|
| Backend | Laravel 10+ |
| Frontend | Blade + Bootstrap 5 |
| Database | MySQL 8 |
| Auth | Laravel Breeze |
| Hosting | Truehost (PHP shared hosting) |

## Quick Start

### Local Development

```bash
# Clone the repository
git clone <your-repo-url>
cd cashflow

# Install PHP dependencies
composer install

# Install JS dependencies
npm install && npm run build

# Set up environment
cp .env.example .env
php artisan key:generate

# Configure database in .env
# Then run migrations
php artisan migrate --seed

# Start development server
php artisan serve
```

### Default Credentials

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@cashflow.com | password |
| Member | member1@cashflow.com | password |

## Project Structure

```
cashflow/
├── app/
│   ├── Http/Controllers/     # Web controllers
│   ├── Models/               # Eloquent models
│   ├── Services/             # Business logic
│   └── Providers/            # Service providers
├── config/                   # Configuration
├── database/
│   ├── migrations/           # Database migrations
│   └── seeders/              # Seed data
├── docs/                     # Documentation
│   ├── 01-project-overview.md
│   ├── 02-database-schema.md
│   ├── 03-api-routes.md
│   ├── 04-new-spec-analysis.md
│   └── 05-deployment-guide.md
├── resources/views/          # Blade templates
│   ├── layouts/              # Master layout
│   ├── auth/                 # Login/Register
│   ├── pages/                # Dashboard, Home, Rules
│   ├── wallet/               # Wallet views
│   ├── circle/               # Circle views
│   └── admin/                # Admin panel
└── routes/                   # Route definitions
```

## Deployment (Truehost)

1. Run `composer install --no-dev`
2. Run `npm run build`
3. Upload to Truehost via cPanel/FTP
4. Set document root to `/public`
5. Configure `.env` with production credentials (including `APP_URL=https://app.cashflow.oyinoost.com.ng`, `KUDA_*`, `BVN_ALLOW_MOCK=false`, and the FCM settings below)
6. Run `php artisan migrate`
7. Start the queue worker: `php artisan queue:work --sleep=3 --tries=3`
8. Add the scheduler cron: `* * * * * cd /path/to/cashflow && php artisan schedule:run >> /dev/null 2>&1`

> **Notes:** Notifications and emails are queued. Without a running queue worker, they will not be sent. Without the scheduler cron, pending circles will not auto-activate or expire and automated reminders will stop.

### Android notifications (FCM)

1. In Firebase, create an Android app with package `com.cashflow.circle`.
2. Download `google-services.json` to `mobile-android/app/google-services.json`.
3. In Firebase project settings, create a service account key and place the JSON outside `public/`.
4. Set `FCM_CREDENTIALS_PATH=/absolute/path/to/firebase-service-account.json` in `.env`.
   Alternatively set `FCM_PROJECT_ID`, `FCM_CLIENT_EMAIL`, and `FCM_PRIVATE_KEY`.
5. Clear config and rebuild the app:

```bash
php artisan config:clear
cd mobile-android
./gradlew assembleDebug
```

Without FCM credentials, Android alerts are not delivered. The app still builds and signs in normally.

See [docs/05-deployment-guide.md](docs/05-deployment-guide.md) for detailed instructions.

## Android App

The native Android client lives in `mobile-android/` (Kotlin, Jetpack Compose). It keeps the application ID
`com.cashflow.circle` and targets the production API at
`https://app.cashflow.oyinoost.com.ng/api/v1/`.

```bash
cd mobile-android
./gradlew assembleDebug
```

The release build uses the production API host; the debug build points at
`http://127.0.0.1:8000/api/v1/` for local development (use
`adb reverse tcp:8000 tcp:8000` on a USB device). FCM requires
`mobile-android/app/google-services.json` plus the server-side `FCM_*` settings above.

## Documentation

- [Project Overview](docs/01-project-overview.md)
- [Database Schema](docs/02-database-schema.md)
- [API Routes](docs/03-api-routes.md)
- [Spec Analysis](docs/04-new-spec-analysis.md)
- [Deployment Guide](docs/05-deployment-guide.md)
- [Truehost cPanel Runbook](docs/06-truehost-cpanel-runbook.md)
- [API Subdomain Deployment](docs/09-api-subdomain-deployment.md)
- [Android Setup Status](ANDROID-SETUP-STATUS.md)

## License

MIT License
