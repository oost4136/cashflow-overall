# CashFlow Circle — Route Reference
**Last Updated:** August 22, 2026
**Total:** ~125 HTTP endpoints (+ `/up` health check). No `routes/api.php` exists — the app is Blade-only; any `/api/v1/*` routes mentioned in older docs were never built.

## Middleware & Rate Limiting

| Alias / Limiter | Behaviour | Applied to |
|-----------------|-----------|------------|
| `auth` | Laravel session auth | All user + admin routes |
| `admin` (`AdminMiddleware`) | Aborts **403 "Unauthorized. Admin access required."** unless `user->isAdmin()` | All `/admin/*` routes |
| `signed` | Signed URL validation | `GET /email/verify/{id}/{hash}` |
| throttle `login` | 5/min per IP | `POST /login` |
| throttle `register` | 3/min per IP | `POST /register` |
| throttle `password` | 5/min per IP | Password reset POSTs |
| throttle `payment` | 10/min per user (fallback IP) | All 16 money-movement POSTs (marked 💰 below) |
| throttle `webhook` | 30/min per IP | Kuda webhook |

- **CSRF exemption:** `kuda/webhook` (registered in `bootstrap/app.php`) so Kuda's server can POST.
- Limiter `general` (60/min) is defined in `AppServiceProvider` but currently unused by any route.
- `guest` and `verified` middleware are not used anywhere.

---

## Public Routes (no auth) — 13

| Method | URI | Action | Notes |
|--------|-----|--------|-------|
| GET | `/` | HomeController@index | Landing page (`home`) |
| GET | `/offline` | HomeController@offline | PWA offline fallback page |
| GET | `/rules` | HomeController@rules | Platform rules page |
| GET | `/support` | HomeController@support | Support form |
| POST | `/support` | HomeController@submitSupport | Submit ticket (creates SupportTicket) |
| GET | `/tour` | TourController@index | Feature tour listing |
| GET | `/tour/{slug}` | TourController@show | Single tour page |
| GET | `/about` | PageController@show | Static page |
| GET | `/contact` | PageController@show | Static page |
| GET | `/pricing` | PageController@show | Static page |
| GET | `/privacy` | PageController@show | Static page |
| GET | `/terms` | PageController@show | Static page |
| POST | `/kuda/webhook` | WebhookController@kudaWebhook | `throttle:webhook`, CSRF-exempt, payload signature check |

## Auth Routes (`routes/auth.php`) — 12

| Method | URI | Notes |
|--------|-----|-------|
| GET | `/login` | Login form (email *or* username) |
| POST | `/login` | `throttle:login` |
| GET | `/register` | Registration form (username required since Aug 2026) |
| POST | `/register` | `throttle:register` |
| POST | `/logout` | |
| GET | `/password/reset` | Forgot password form |
| POST | `/password/email` | Send reset link, `throttle:password` |
| GET | `/password/reset/{token}` | Reset form |
| POST | `/password/reset` | `throttle:password` |
| GET | `/email/verify` | Verification notice (auto-verified at registration) |
| GET | `/email/verify/{id}/{hash}` | Signed verification link |
| POST | `/email/resend` | Resend verification email |

---

## Authenticated User Routes — 46

### Dashboard & Profile (4)

| Method | URI | Notes |
|--------|-----|-------|
| GET | `/dashboard` | Balances, active circles, countdowns, activity feed |
| GET | `/profile` | Profile page |
| PUT | `/profile` | Update profile (name, phone, avatar upload) |
| PUT | `/profile/password` | Change password |

### Wallet, Funding & Withdrawals (8)

| Method | URI | Notes |
|--------|-----|-------|
| GET | `/wallet` | Balance cards + recent transactions |
| GET | `/wallet/fund` | Funding options (virtual account, payment accounts) |
| POST | `/wallet/fund` 💰 | Creates FundingRequest for admin approval |
| GET | `/wallet/transactions` | Paginated history |
| GET | `/wallet/withdraw` | Withdrawal request form |
| POST | `/wallet/withdraw` 💰 | Creates WithdrawalRequest (pending → admin approve → paid) |

### Bank Accounts (4)

| Method | URI | Notes |
|--------|-----|-------|
| GET | `/wallet/bank-accounts` | List saved accounts |
| POST | `/wallet/bank-accounts` | Add account |
| DELETE | `/wallet/bank-accounts/{bankAccount}` | Delete account |
| POST | `/wallet/bank-accounts/{bankAccount}/default` | Set default |

### Savings Products (11)

| Method | URI | Notes |
|--------|-----|-------|
| GET | `/wallet/target-savings` | Target Savings page |
| POST | `/wallet/target-savings/deposit` 💰 | Deposit from available balance |
| POST | `/wallet/target-savings/withdraw` 💰 | Withdraw back to available |
| POST | `/wallet/target-savings/goal` | Save goal name + amount metadata |
| GET | `/wallet/safelock` | SafeLock page (30-day minimum lock) |
| POST | `/wallet/safelock/deposit` 💰 | Lock funds until `safelock_locked_until` |
| POST | `/wallet/safelock/withdraw` 💰 | Unlock after maturity date |
| GET | `/wallet/asset-savings` | Asset Savings page |
| POST | `/wallet/asset-savings/deposit` 💰 | Deposit toward asset goal |
| POST | `/wallet/asset-savings/withdraw` 💰 | Withdraw |
| POST | `/wallet/asset-savings/goal` | Save asset goal name + amount |

### Circles & Contributions (12)

| Method | URI | Notes |
|--------|-----|-------|
| GET | `/circles` | Browse open circles |
| GET | `/my-circles` | Member circles with countdowns |
| GET | `/circles/{circle}` | Detail: members, ledger summary, pay buttons |
| GET | `/circles/{circle}/contributions` | Contribution history for this circle |
| GET | `/circles/{circle}/calendar` | Payout calendar list |
| GET | `/circles/{circle}/calendar-grid` | Visual calendar grid |
| GET | `/circles/{circle}/rules` | Rules review (fees shown flat/%/none) |
| POST | `/circles/{circle}/join` 💰 | Join (locks first contribution) |
| POST | `/circles/{circle}/pay` 💰 | Manual contribution from wallet |
| POST | `/circles/{circle}/leave` | Leave circle |
| GET | `/contributions` | All contributions timeline |
| GET | `/contributions/upcoming` | Next due dates across circles |

### Notifications (5)

| Method | URI | Notes |
|--------|-----|-------|
| GET | `/notifications` | Notification list |
| GET | `/notifications/unread` | JSON unread count (bell badge polling) |
| POST | `/notifications/{id}/read` | Mark one read |
| POST | `/notifications/read-all` | Mark all read |
| POST | `/notifications/preferences` | Save email opt-ins per type |

### Support Tickets (2) & Web Push (2)

| Method | URI | Notes |
|--------|-----|-------|
| GET | `/support/tickets` | My tickets |
| GET | `/support/tickets/{ticket}` | Ticket thread |
| POST | `/push/subscribe` | Store web-push subscription (endpoint + keys) |
| POST | `/push/unsubscribe` | Remove subscription |

---

## Admin Routes (`auth` + `admin`) — 54

💰 = also rate-limited `throttle:payment`

### Circles Management (21) — `Admin\CircleController`

| Method | URI | Notes |
|--------|-----|-------|
| GET | `/admin/circles` | All circles table |
| GET | `/admin/circles/create` | Create form (fee dropdowns None/Flat/Rate) |
| POST | `/admin/circles` | Store circle |
| GET | `/admin/circles/{circle}` | Circle detail |
| GET | `/admin/circles/{circle}/edit` | Edit form (prefilled fees) |
| PUT | `/admin/circles/{circle}` | Update circle |
| DELETE | `/admin/circles/{circle}` | Delete circle |
| PUT | `/admin/circles/{circle}/activate` | pending → active |
| PUT | `/admin/circles/{circle}/pause` | Pause deductions |
| PUT | `/admin/circles/{circle}/resume` | Resume circle |
| PUT | `/admin/circles/{circle}/replace` | Replace a member |
| POST | `/admin/circles/{circle}/add-member` | Add member (respects slots) |
| POST | `/admin/circles/{circle}/remove-member/{member}` | Remove member |
| POST | `/admin/circles/{circle}/members/{member}/position` | Assign payout position |
| GET | `/admin/circles/{circle}/import` | CSV member import form |
| POST | `/admin/circles/{circle}/import` | Process CSV import |
| GET | `/admin/circles/{circle}/export` | Export circle data CSV |
| POST | `/admin/circles/{circle}/emergency-payout` 💰 | Force payout now |
| POST | `/admin/circles/{circle}/payouts/{payout}/paid` | Mark payout as paid |
| POST | `/admin/circles/{circle}/pay-member/{member}` 💰 | Pay member their payout |
| POST | `/admin/circles/{circle}/members/{member}/record-payment` 💰 | Record manual/offline contribution |

### Users (8) — `Admin\UserController`

| Method | URI | Notes |
|--------|-----|-------|
| GET | `/admin/users` | User list |
| POST | `/admin/users` | Create user |
| GET | `/admin/users/search/json` | JSON search (member pickers) |
| GET | `/admin/users/{user}` | User detail |
| GET | `/admin/users/{user}/edit` | Edit user |
| PUT | `/admin/users/{user}` | Update user |
| DELETE | `/admin/users/{user}` | Delete user |
| POST | `/admin/users/{user}/fund` 💰 | Credit wallet manually |

### Funding Requests (4) · Withdrawal Requests (5) · Payment Accounts (5)

| Method | URI | Notes |
|--------|-----|-------|
| GET | `/admin/funding-requests` | Pending/history funding requests |
| GET | `/admin/funding-requests/{fundingRequest}` | Request detail |
| POST | `/admin/funding-requests/{fundingRequest}/approve` | Credit wallet |
| POST | `/admin/funding-requests/{fundingRequest}/reject` | Reject |
| GET | `/admin/withdrawal-requests` | Withdrawal queue |
| GET | `/admin/withdrawal-requests/{withdrawalRequest}` | Request detail |
| POST | `/admin/withdrawal-requests/{withdrawalRequest}/approve` | Approve |
| POST | `/admin/withdrawal-requests/{withdrawalRequest}/reject` | Refund to wallet |
| POST | `/admin/withdrawal-requests/{withdrawalRequest}/mark-paid` | Mark paid out |
| GET | `/admin/payment-accounts` | Manage displayed payment channels |
| POST | `/admin/payment-accounts` | Add account |
| PUT | `/admin/payment-accounts/{paymentAccount}` | Edit account |
| POST | `/admin/payment-accounts/{paymentAccount}/toggle` | Enable/disable |
| DELETE | `/admin/payment-accounts/{paymentAccount}` | Delete |

### Ops Pages (15)

| Method | URI | Notes |
|--------|-----|-------|
| GET | `/admin` | Dashboard stats |
| GET | `/admin/activities` | Audit log feed |
| GET | `/admin/tickets` | Support ticket queue |
| GET | `/admin/tickets/{ticket}` | Ticket thread + reply |
| PUT | `/admin/tickets/{ticket}` | Update status/reply |
| GET | `/admin/settings` | Settings editor |
| PUT | `/admin/settings` | Save settings |
| POST | `/admin/settings/test` | Test external connections |
| POST | `/admin/settings/test-email` | Send test email via Brevo |
| GET | `/admin/content` | Site content editor (FAQs, copy) |
| PUT | `/admin/content` | Save content |

---

## Framework Route

| Method | URI | Purpose |
|--------|-----|---------|
| GET | `/up` | Health check (Laravel default) |
