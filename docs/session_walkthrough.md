# CashFlow Circle — Session Walkthrough & Handoff Document
**Last Updated:** July 21, 2026
**Session Focus:** Wallet Funding via Kuda API (Virtual Accounts)

---

## 1. What We Did This Session

### 🐛 Bug Fixes

| Issue | Fix Applied | File |
|-------|-------------|------|
| Missing `storage/framework/` folders caused 500 crash | Created `sessions/`, `views/`, `cache/` directories | `storage/framework/` |
| Guest users had a 250px blank sidebar on the left | Wrapped `margin-left: 250px` in `@auth` so it only applies to logged-in users | `resources/views/layouts/app.blade.php` |
| `vite.config.js` was missing — `npm run build` failed | Created `vite.config.js` with `laravel-vite-plugin` and the correct entry points | `vite.config.js` |
| `composer` global not found in PATH on this machine | Used `php composer.phar` instead | `composer.phar` |

---

### 💳 Kuda API Integration (Wallet Funding)

**Goal:** Every user gets a permanent **Kuda virtual bank account**. To fund their wallet, they simply do a regular bank transfer to that account number. Kuda then fires a webhook to the app which credits the user's wallet automatically.

**Changes Made:**

#### A. Database Migration
- **File:** `database/migrations/2026_07_21_134839_add_virtual_account_to_wallets_table.php`
- **What it does:** Adds 4 new columns to the `wallets` table:

| Column | Purpose |
|--------|---------|
| `virtual_account_number` | The unique Kuda-issued account number |
| `virtual_account_name` | e.g. "CashFlow - John Doe" |
| `virtual_bank_name` | "Kuda Microfinance Bank" |
| `kuda_tracking_reference` | Reference ID used to track the user across Kuda |

> **⚠️ Run this to apply:** `php artisan migrate`

#### B. KudaService Class
- **File:** `app/Services/KudaService.php`
- **What it does:**
  - `getAccessToken()` — Calls Kuda's `/Account/GetToken` endpoint with your `email` + `apiKey` to get a Bearer token
  - `callApi()` — Generic wrapper that authenticates and sends requests to Kuda's OpenAPI
  - `createVirtualAccount($user)` — Creates a dedicated virtual account for a user. In `local` environment, it returns a **mock account number** so you can test without real Kuda credentials.

#### C. WalletController — Fund Page
- **File:** `app/Http/Controllers/WalletController.php`
- **What changed:** The `fund()` method now auto-generates a Kuda virtual account the **first time** a user visits the Fund Wallet page. Account details are saved permanently. Subsequent visits just show the saved account.

#### D. Fund Wallet View
- **File:** `resources/views/wallet/fund.blade.php`
- **What changed:** Replaced the old payment method form (radio buttons for Virtual/USSD/Card) with a clean display card showing the user's assigned virtual account number, account name, and bank name.

#### E. Webhook Handler
- **File:** `app/Http/Controllers/WebhookController.php`
- **What it does:** Listens for POST requests from Kuda at `/kuda/webhook`. When a deposit lands on a user's virtual account, Kuda sends this webhook. The controller:
  1. Validates the incoming payload
  2. Finds the wallet by `virtual_account_number`
  3. Prevents duplicate processing using `reference`
  4. Credits `available_balance`
  5. Records a `Transaction` entry

#### F. Routes
- **File:** `routes/web.php`
- Added: `POST /kuda/webhook` → `WebhookController@kudaWebhook`

#### G. CSRF Exemption
- **File:** `bootstrap/app.php`
- Added: `/kuda/webhook` is excluded from CSRF verification (webhooks come from external servers)

---

## 2. What Is Still Needed to Go Live

### 🔑 Step 1: Add Kuda Credentials to `.env`
You need a **Kuda Business Account** with API access. Add these to your `.env` file:

```env
KUDA_API_URL=https://kuda-openapi.kuda.com/v2.1
KUDA_EMAIL=your-registered-kuda-business-email@example.com
KUDA_API_KEY=your-kuda-api-key-from-dashboard
```

Then register them in `config/services.php`:
```php
'kuda' => [
    'url'     => env('KUDA_API_URL', 'https://kuda-openapi.kuda.com/v2.1'),
    'email'   => env('KUDA_EMAIL'),
    'api_key' => env('KUDA_API_KEY'),
],
```
> ⚠️ This step is **required** before real virtual accounts can be created. Without it, the app falls back to mock data locally.

---

### 🔗 Step 2: Register Webhook URL with Kuda
Once deployed, tell Kuda where to send payment notifications:
- **Webhook URL:** `https://yourdomain.com/kuda/webhook`
- Set this in your Kuda Business Dashboard under **API Settings → Webhook URL**

---

### 🛡️ Step 3: Add Webhook Signature Verification (Security)
Currently the webhook accepts any POST request. Before going to production, add Kuda's signature check:
```php
// In WebhookController@kudaWebhook
$signature = $request->header('x-kuda-signature');
// Validate the HMAC signature using your secret key
```
> This prevents fake webhook calls from malicious third parties.

---

### ⚙️ Step 4: Remaining Functional Gaps (Future Tasks)

| Feature | Status | Effort |
|---------|--------|--------|
| **Automated Deduction Engine** | ❌ Not built — no cron job wired up | High |
| **Specialized Wallets** (Target Savings / SafeLock / Asset) | ⚠️ UI visible, no backend logic | Medium |
| **BVN Verification** | ⏸️ Paused (per your instruction) | Medium |
| **Kuda Webhook Signature Verification** | ❌ Not built | Low |
| `config/services.php` — Kuda config block | ❌ Not added yet | Low (5 mins) |

---

## 3. Local Test Checklist

Before continuing, verify these work on your machine:

- [ ] `php artisan migrate` — runs without errors
- [ ] Visit `/wallet/fund` as a logged-in user — should show a mock Kuda account number
- [ ] Check `database.sqlite` — confirm `virtual_account_number` column is populated for that user
- [ ] Check `storage/logs/laravel.log` — confirm no errors from `KudaService`

---

## 4. Quick Reference — Key Files Modified This Session

| File | Change |
|------|--------|
| `vite.config.js` | Created — Vite + Laravel plugin config |
| `bootstrap/app.php` | Exempted `/kuda/webhook` from CSRF |
| `database/migrations/2026_07_21_..._add_virtual_account_to_wallets_table.php` | New migration — virtual account columns |
| `app/Services/KudaService.php` | New — Kuda API service class |
| `app/Http/Controllers/WalletController.php` | `fund()` now auto-creates virtual account |
| `app/Http/Controllers/WebhookController.php` | New — handles incoming Kuda deposit webhooks |
| `routes/web.php` | Added `/kuda/webhook` route |
| `resources/views/wallet/fund.blade.php` | Replaced form with virtual account display |
| `resources/views/wallet/index.blade.php` | Added Specialized Wallets section (UI only) |
| `resources/views/layouts/app.blade.php` | Fixed guest layout (no blank sidebar) |
