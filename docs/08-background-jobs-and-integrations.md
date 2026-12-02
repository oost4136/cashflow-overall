# CashFlow Circle — Background Jobs & Integrations
**Last Updated:** August 22, 2026

## 1. Scheduled Commands (`routes/console.php`)

| Schedule | Command | Purpose |
|----------|---------|---------|
| everyMinute | `process:circles` | `ProcessCircleCycle` — advances due cycles: DeductionEngine debits wallets → PayoutService pays the rotation member → CircleService moves to next cycle/payout position. Also auto-activates circles whose start date arrived and completes expired ones |
| daily | `notifications:reminders` | `SendReminders` — PaymentDueReminder before due date, PaymentOverdueAlert after |
| daily | `circles:check-pending` | `CheckPendingCircles` — activates pending circles that reached start date, expires stale ones |
| daily | `circles:complete-expired` | `CompleteExpiredCircles` — releases remaining locked funds, marks members completed |

**Manual commands**

| Command | Purpose |
|---------|---------|
| `demo:contribution-flow` | Walkthrough of a full contribution lifecycle printing wallet balances (dev/demo) |

> **⚠️ Production:** the scheduler only runs if a cron job hits `artisan schedule:run` every minute — required on Truehost cPanel (see docs/06 runbook).

Queue connection is **`sync`** (`QUEUE_CONNECTION=sync`) — everything runs inline; no worker process needed.

## 2. Notification Catalog (`app/Notifications/`, 9 classes)

All deliver to the **database** channel (bell icon). The four lifecycle alerts additionally send email when the user's preference for that key is on.

| Class | Trigger | Email opt-in key |
|-------|---------|------------------|
| PaymentDueReminder | Reminder command, N days before contribution due | `payment_reminder` |
| PaymentOverdueAlert | After due date passes unpaid | `payment_overdue` |
| PayoutReady | PayoutService credits a payout | `payout_ready` |
| PenaltyApplied | DeductionEngine charges a penalty (flat or rate) | `penalty_applied` |
| FundingApproved / FundingRejected | Admin decision on wallet funding request | database only |
| WithdrawalApproved / WithdrawalPaid / WithdrawalRejected | Admin withdrawal workflow transitions | database only |

Preferences stored in `users.notification_preferences` (JSON), edited via `POST /notifications/preferences`.

## 3. Kuda Integration (`app/Services/KudaService.php`)

- **Auth:** `POST {base}/Account/GetToken` with `KUDA_EMAIL` + `KUDA_API_KEY` → bearer token.
- **Generic call:** `callApi(serviceType, requestRef, data)` posts `{serviceType, requestRef, data}` to the single OpenAPI endpoint.
- **Virtual accounts:** serviceType `ADMIN_CREATE_VIRTUAL_ACCOUNT` per user; account number/bank stored on `wallets`.
- **Mock fallback:** if Kuda is unreachable/unconfigured, a fake account number + name is generated so dev/demo flows keep working. ⚠️ Check `virtual_bank_name` in production to confirm real accounts were created.
- **Webhook inbound:** `POST /kuda/webhook` (CSRF-exempt, `throttle:webhook`) → `WebhookController`; **fails closed** since Aug 2026 — requests are rejected unless `KUDA_WEBHOOK_USERNAME/PASSWORD/SECRET` are all configured AND the HMAC-SHA512 signature (`x-kuda-signature` over raw body) plus basic-auth headers match. Wallet credit runs inside a transaction with a row lock (idempotent by reference).
- Config keys (`config/services.php` → `services.kuda.*`): `url` (default `https://kuda-openapi.kuda.com/v2.1`), `email`, `api_key`, `webhook_username`, `webhook_password`, `webhook_secret`.

## 4. Email via Brevo (`app/Mail/Transports/BrevoApiTransport.php`)

- Custom Symfony Mailer transport registered in `AppServiceProvider` as mailer name **`brevo-api`** (`MAIL_MAILER=brevo-api`). No SMTP involved.
- POSTs JSON to `https://api.brevo.com/v3/smtp/email` with `api-key` header from `BREVO_API_KEY`.
- Maps sender/to/cc/bcc/replyTo/html/text/attachments; throws on non-201 responses.
- Test anytime from admin: `POST /admin/settings/test-email`.
- From address default: `noreply@cashflow.oyinoost.com.ng`.

## 5. Web Push / VAPID (`app/Services/PushNotificationService.php`)

- Package: `minishlink/web-push`. Keys from `services.vapid.*`: `public_key`, `private_key`, `email` (VAPID subject).
- Endpoints stored in `push_subscriptions` (endpoint, p256dh, auth) via `POST /push/subscribe` (service worker handles the browser side); removed via `/push/unsubscribe`.
- Public API: `sendToUser(user)`, `sendToUsers(iterable)`, `sendToAll()` — returns delivered counts; **dead subscriptions are pruned automatically** when the push endpoint rejects.
- Browser side handled by `public/sw.js` (`push` + `notificationclick` events, deep-link payload `url`).

## 6. PWA Assets

| Asset | Behaviour |
|-------|-----------|
| `public/sw.js` (`cashflow-v5`) | Pre-caches app shell (`/`, `/login`, `/register`, manifest, icons, `/offline`). Navigations: network-first, falling back to **`/offline`** (never stale authenticated pages). Other GETs: cache-first. Versioned cache cleanup + `SKIP_WAITING` support |
| `public/manifest.webmanifest` | Name "CashFlow Circle", standalone, start_url `/dashboard`, theme `#2563eb`, icons 192/512/maskable-512 |
| `GET /offline` | Offline fallback page served when network fails |

> **Fixed (Aug 2026):** v4 served *stale* cached authenticated pages when offline — a contributor to "419 Page Expired" reports. v5 falls back to `/offline` instead, and sessions were extended to 30 days (`config/session.php`). Users may need one hard refresh for the new service worker to take over.
