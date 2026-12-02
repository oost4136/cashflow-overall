# CashFlow Circle — Project Overview
**Last Updated:** August 22, 2026

## What is CashFlow Circle?
A rotating savings and credit association (ROSCA) platform — "ajo" or "circle" in West Africa.
Members contribute a fixed amount per cycle; one member receives the full pool each cycle.

## Tech Stack
- **Backend:** Laravel 12.63 (PHP 8.2+)
- **Frontend:** Blade templates + Bootstrap 5 + Font Awesome 6
- **Database:** SQLite (dev), MySQL (production on Truehost cPanel)
- **Auth:** Custom auth controllers (no Breeze/Fortify); login by email *or* username
- **Payments:** Kuda Microfinance Bank OpenAPI — virtual accounts, signed webhook
- **Mail:** Custom **Brevo API transport** (`brevo-api` mailer, `app/Mail/Transports/BrevoApiTransport.php`) — no SMTP
- **Web Push:** `minishlink/web-push` with VAPID keys (PWA notifications)
- **PWA:** manifest.webmanifest, service worker `cashflow-v4`, offline page at `/offline`
- **Queue:** `sync` (no workers needed); scheduler in `routes/console.php`
- **Scheduler:** `process:circles` everyMinute + 3 daily commands (see doc 08)

## Core Features

### Authentication & Authorization
- Registration (username required), login by email or username, password reset
- Admin vs Member role separation; `AdminMiddleware` (403) on all admin routes
- Rate limiting: login 5/min, register 3/min, payment actions 10/min per user
- Profile management with avatar upload + notification email preferences

### Dashboard
- Wallet balances (available / locked / savings buckets), active circles count, total contributed ₦
- My Circles table with Pay Now button + live countdown timers
- Recent activity feed; mobile-responsive card layout

### Circle Management
- Browse available circles · My Circles · circle detail with members & ledger
- Payout calendar list **and** visual calendar grid view
- Circle rules review page (shows penalty/commission as Flat ₦ / % / None)
- Join, manual pay from wallet, leave circle
- **Per-circle fees:** Penalty & Commission each configurable as None / Flat ₦ / Rate % (Aug 2026)

### Cycle Frequencies (Flexible)
- Daily · Weekly · Biweekly · Monthly · Custom (1–365 days) · accumulate N cycles into one payout (`payout_every_n_cycles`)

### Contributions & Escrow
- Manual contribution from wallet (locks funds in escrow) or bank-transfer guidance
- Automated deduction engine every minute: debits wallets, locks funds, flags defaults
- Penalty system per circle config (flat/rate/none) — 3 consecutive defaults removes member
- Payouts: pool minus commission (clamped to pool), escrow released on completion

### Wallet System
- Available/locked balance tracking + pagatable transaction history
- Kuda virtual account for bank transfers (mock fallback if API unreachable)
- **Funding requests** — member requests credit, admin approves/rejects
- **Withdrawal requests** — pending → approve → mark-paid workflow (reject refunds wallet)
- **Bank accounts CRUD** with default selection for payouts/withdrawals
- Target Savings, SafeLock (30-day minimum), Asset Savings — each deposit/withdraw + goal metadata

### Notifications (9 types)
Database channel always; email opt-in for the four lifecycle alerts:
- PaymentDueReminder · PaymentOverdueAlert · PayoutReady · PenaltyApplied
- FundingApproved · FundingRejected · WithdrawalApproved · WithdrawalPaid · WithdrawalRejected
- Bell icon with unread badge polling; mark read/all-read; preferences endpoint
- Web-push delivery via VAPID for supported devices

### Support Ticketing
- Members submit tickets from `/support`, track threads under `/support/tickets`
- Admin queue with status/reply workflow

### Admin Panel
- Dashboard stats · audit log (`/admin/activities`)
- Full circle CRUD incl. edit after creation, CSV member import, member add/remove,
  payout-position assignment, emergency payout, mark-payout-paid, record offline payments
- User management: create/edit/delete, JSON search, manual wallet funding
- Funding & withdrawal approval queues; payment account management
- Settings editor (+ connection tests, test email via Brevo) · site content editor (FAQs/copy)

### PWA & Frontend Extras
- Installable PWA: manifest, service worker (network-first navigations, cache fallback, `/offline`)
- Web-push subscribe/unsubscribe endpoints + sw.js push/notificationclick handlers
- Feature tour pages (`/tour`) and static pages (about/contact/pricing/privacy/terms)

## Routes (~125 total)
Full reference: **docs/03-api-routes.md**
13 public · 12 auth · 46 authenticated user · 54 admin · `/up` health check
Money-movement POSTs rate-limited 10/min per user.

## Database (18 tables)
users, wallets, circles, circle_members, ledgers, transactions, notifications,
bank_accounts, circle_payouts, withdrawal_requests, funding_requests, payment_accounts,
support_tickets, settings, activities, push_subscriptions, jobs, failed_jobs
Full schema: **docs/02-database-schema.md**

## Demo Data (seeded, dev only)
- Admin: admin@cashflow.com
- 5 Members: member1-5@cashflow.com (password: password)
- 5 Circles: Monthly, Biweekly, Weekly (pending), Daily, Custom (3 days)

## Test Suite
125 tests / 340 assertions — Unit: services ×4 · Feature: Auth, Admin, Circle, Wallet,
Notification, PublicPages, FundingRequest, WithdrawalRequest, FullCircleFlow
