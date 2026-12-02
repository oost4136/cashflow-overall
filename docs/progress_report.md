# CashFlow Circle — Progress Report
**Last Updated:** August 22, 2026

## What's Done (Complete)

### Phase 1-6: Foundation
- Laravel 12 project setup, migrations, models
- Kuda API integration (virtual accounts, webhooks)
- Wallet system (balance, transactions, specialized wallets)
- Auth system (register, login, roles, profile, avatar)
- SafeLock (30-day minimum, deposit/withdraw)

### Phase 7: Notifications & Admin
- 4 notification types (due, overdue, payout, penalty)
- Bell icon with unread count
- Admin user management (create/delete users)
- Admin circle management (CRUD, members, emergency payout)
- Leave circle feature

### Phase 8: Security & Production Hardening
- Rate limiting on login (5/min), register (3/min), password reset (5/min), payment (10/min), webhook (30/min)
- Kuda webhook HMAC SHA-512 signature verification
- Email verification with full block (MustVerifyEmail enforced)
- Production mail configuration (SMTP/SendGrid ready)
- Database queue system with jobs table migration
- Queue worker note added to deployment docs

### Phase 9: Testing
- 64 tests, 144 assertions — all passing
- Unit tests: CircleService (11), DeductionEngine (4), LedgerService (7), PayoutService (6)
- Feature tests: Auth (8), Circle (9), Wallet (11), Admin (6), FullCircleFlow (2)
- PHPUnit configured with in-memory SQLite, array cache, sync queue
- Model factories: User, Wallet, Circle, CircleMember, Ledger, Transaction

### Phase 10: Configurable Fees + Critical Fixes (Aug 22, 2026)
- Per-circle Penalty & Commission: each can be **None / Flat ₦ / Rate %** (`penalty_type/amount`, `commission_type/amount` columns; central helpers `Circle::penaltyAmountFor()` / `commissionAmountFor()`)
- Admin circle forms: fee dropdowns with conditional inputs; member rules page reflects flat/none
- Registration username field restored (missing input was blocking ALL signups)
- Mobile bottom-nav overlap fixed (CSS specificity bug between `.main-content` and `.mobile-safe-bottom`)
- Incremental live deployment via `cashflow-update-2026-08-22.zip` + one-shot `setup-update.php` (migrate + cache rebuild)
- Test suite grown to **125 tests / 340 assertions** — see `docs/07-session-update-2026-08-22.md` for details

### Phase 11: Market Trader Simplification — "Digital Ajo Card" (Sep 8, 2026)
- Replaced financial jargon across the app: Slots → Hands, Cycle → Round, Contribution → Drop / Payment, Payout → Collection.
- Replaced member dashboard with tactile "Digital Ajo Card" (visual stamp grid, quick balance header, "Pay Today" action card).
- Streamlined member navigation down to 3 destinations + mobile bottom navigation bar + floating WhatsApp support button.
- Simplified wallet, 1-tap quick withdrawal buttons, virtual account copy buttons, manual bank transfer with WhatsApp verification.
- Admin settings for official support WhatsApp number with dynamic view composer.

### Phase 12: Public Frontend Website Overhaul (Sep 9–15, 2026)
- **Public Layout (`layouts/public.blade.php`)**: Google Font Outfit, sticky glass navbar, full mobile hamburger drawer, desktop nav CTAs.
- **Home / Landing (`pages/home.blade.php`)**: Dark hero with CSS phone card mockup, live stats strip, market ticker marquee, 4-step How It Works, feature cards, market trader testimonials, CTA banner.
- **About Page (`pages/about.blade.php`)**: Nigerian fintech mission hero, origin story card ("We grew up watching our mothers run ajo notebooks. We digitised it."), 3 core value cards, stats banner, leadership team profiles.
- **Pricing Page (`pages/pricing.blade.php`)**: 3-column breakdown (Free membership, 0% platform cut, minimal withdrawal fee), fee transparency guarantee, interactive 5-question pricing FAQ accordion.
- **Contact Page (`pages/contact.blade.php`)**: Primary WhatsApp CTA card, response time badges (< 15 mins), direct office channels, embedded support message form.
- **Support / FAQ Page (`pages/support.blade.php`)**: Top WhatsApp quick banner, 10+ plain Pidgin-friendly accordion FAQs, secondary ticket submission form, guest-safe controller handling.
- **Public Footer (`partials/public-footer.blade.php`)**: 4-column navy footer, green WhatsApp button, trust badges (SSL Secured, Nigerian-Owned, Funds Protected).
- **Authentication Pages (`auth/login.blade.php`, `auth/register.blade.php`)**: Modern split-screen layout with dark social proof panel on left and clean white form with validation cues on right.
- **Asset Compilation**: Rebuilt with Vite (`npm run build`) cleanly in 1.6s.

### Bug Fixes (Critical)
- Password double-hashing removed
- Double-debit in DeductionEngine fixed
- `orWhere` query bug in getAvailableCircles fixed
- Missing balance_before in WebhookController fixed
- PayoutService constructor crash fixed
- Ambiguous SQL status column fixed
- Windows storage symlink created
- KudaService timeout fallback added

### Core Features
- Manual contribution payment (wallet + bank)
- Locked fund release after cycle completion
- Flexible cycle frequencies (daily, weekly, biweekly, monthly, custom)
- Live countdown timers on dashboard + circle pages
- Mobile-responsive UI (hamburger sidebar, card layout)

## What's Left (Not Yet Done)

### Medium Priority
1. **BVN Verification** — Schema exists (`bvn_hash` on users) but no KYC integration
2. **Two-Factor Auth** — Not implemented
3. ~~**419 "Page Expired" hardening**~~ ✅ **Done (Sep 16, 2026)** — Custom `errors/419.blade.php` with auto-refresh countdown; global fetch interceptor shows amber banner on AJAX 419s; `visibilitychange` silently refreshes CSRF token after 30 min idle via `/csrf-refresh`; SW updated to `cashflow-v6` and no longer caches 4xx/5xx navigations.
4. ~~**`circles.status` enum missing 'expired'**~~ ✅ **Already fixed** — migration `2026_08_22_000001_extend_circles_status_enum` was run; model, service, admin views all handle 'expired'.

### Low Priority / Nice to Have
5. **Push Notifications** — Web push built (sw.js, subscriptions); no native mobile push
6. **SMS Notifications** — No SMS integration
7. **Dark Mode** — No theme toggle
8. **Multi-language** — English only
9. **Excel Export** — Only CSV; Laravel Excel would be nicer
10. **Circle Chat** — No in-circle messaging
11. **Referral System** — No invite/referral mechanism
12. **Analytics Dashboard** — No charts/graphs on admin dashboard

### Known Issues
- `php artisan route:list` hangs on Windows (SQLite lock)
- View cache may cause stale rendering after edits (run `php artisan view:clear`)
- 419 "Page Expired" reported in production after long idle (see Medium Priority #3)
- Old bundle `public/build/assets/app-CR6G4uVG.css` left on live server after incremental update — harmless, delete anytime

## Architecture Notes

### Key Design Decisions
1. **Two tracking systems**: Ledger (circle-level) + Transaction (wallet-level)
2. **Lock-only contributions**: `wallet->lock()` moves funds from available to locked (single operation)
3. **PayoutService handles everything**: payout + escrow release + cycle advancement in one DB transaction
4. **Countdown JS in layout**: Single `initCountdowns()` + `tickCountdowns()` in layout, no duplication
5. **Custom cycle_days**: Stored in `custom_cycle_days` column, used by `getFrequencyInterval()`

### File Reference (Key Files)
| File | Purpose |
|------|---------|
| `app/Models/Circle.php` | Constants, getFrequencyInterval(), fee helpers `penaltyAmountFor()` / `commissionAmountFor()` |
| `app/Services/CircleService.php` | createCircle, joinCircle, activateCircle, advanceCycle |
| `app/Services/PayoutService.php` | processPayout, releaseLockedFunds, getPayoutCalendar |
| `app/Services/DeductionEngine.php` | processAllDeductions, applyPenalty (flat/rate aware), lock funds |
| `app/Services/KudaService.php` | Virtual accounts, webhooks |
| `app/Console/Commands/ProcessCircleCycle.php` | Automated cycle processing |
| `app/Console/Commands/SendReminders.php` | Payment reminders |
| `resources/views/layouts/app.blade.php` | Sidebar, topbar, countdown JS |
| `routes/web.php` | All ~125 routes (see docs/03-api-routes.md) |
| `routes/console.php` | Scheduler: process:circles everyMinute; daily reminders, check-pending, complete-expired |

### Seeded Demo Data
| Account | Email | Role | Notes |
|---------|-------|------|-------|
| Admin | admin@cashflow.com | admin | Password: password |
| Amina Bello | member1@cashflow.com | member | ₦50k wallet |
| Chukwu Emeka | member2@cashflow.com | member | ₦50k wallet |
| Fatima Abubakar | member3@cashflow.com | member | ₦50k wallet |
| Oluwaseun Adeyemi | member4@cashflow.com | member | ₦50k wallet |
| Ngozi Okonkwo | member5@cashflow.com | member | ₦100k (won payout) |

| Circle | Frequency | Status |
|--------|-----------|--------|
| Market Women Cooperative | Monthly ₦10k | Active, cycle 2 |
| Tech Friends Savings | Biweekly ₦5k | Active, cycle 1 |
| Family Support Group | Weekly ₦2k | Pending, 3/5 members |
| Daily Hustle Pool | Daily ₦1k | Active, 3 members |
| Quick Save Gang | Every 3 days ₦3k | Active, 4 members |
