# CashFlow Circle — Session Update & Handoff Document
**Last Updated:** August 22, 2026
**Session Focus:** Optional Flat/Rate Penalty & Commission · Registration Username Fix · Mobile Footer Fix · Live Update Deployment

---

## 1. What We Did This Session

### 🐛 Bug Fixes

| Issue | Fix Applied | File |
|-------|-------------|------|
| **Registration was completely broken** — controller required `username` but the form had no username input, so every signup failed validation | Added a Username field (required, 3–50 chars, letters/numbers/dots/underscores, `old()` preserved) | `resources/views/auth/register.blade.php` |
| **Mobile app: bottom nav bar covered page content** — `.main-content { padding: 1.25rem }` shorthand appeared later in the CSS than `.mobile-safe-bottom`, overriding its bottom padding (equal specificity → source order wins) | Scoped the rule to `.main-content.mobile-safe-bottom` (specificity 0,2,0 beats shorthand regardless of order); desktop resets to normal padding; assets rebuilt | `resources/css/app.css`, `public/build/*` |
| Penalty email always claimed *"This is a 10% penalty"* regardless of the circle's actual configuration | Hardcoded line removed; the message already shows the real charged amount | `app/Notifications/PenaltyApplied.php` |

---

### 💰 Penalty & Commission — Now Optional, Flat or Rate (per circle)

Previously every circle was forced to use percentage-based penalty (default 10%) and commission. Now each circle picks independently:

> **None** (disabled) · **Flat Amount (₦)** (fixed per missed contribution / per payout) · **Rate (%)**

#### A. Database Migration
- **File:** `database/migrations/2026_08_22_000000_add_penalty_commission_settings_to_circles_table.php`
- Adds 4 columns to `circles`:

| Column | Type | Notes |
|--------|------|-------|
| `penalty_type` | enum('none','flat','rate') | default: rate (existing circles keep old behaviour) |
| `penalty_amount` | decimal(12,2) | default: 0, used when type = flat |
| `commission_type` | enum('none','flat','rate') | default: rate |
| `commission_amount` | decimal(12,2) | default: 0, used when type = flat |

> **⚠️ Apply with:** `php artisan migrate --force`

#### B. Central Fee Math — `app/Models/Circle.php`
All fee calculation now lives in one place:

| Method | Behaviour |
|--------|-----------|
| `penaltyAmountFor($contribution)` | flat → `penalty_amount`; rate → `contribution × penalty_rate`; none → 0 |
| `commissionAmountFor($pool)` | flat → `commission_amount`; rate → `pool × commission_rate`; none → 0. Clamped so the fee can never exceed the pool (no negative payouts) |
| `getCommissionLabel()` | Human-readable: `"Flat ₦1,500.00"` / `"5.0%"` / `"No commission"` |

Consumers updated: `DeductionEngine::applyPenalty()` (skips silently when none/zero), `PayoutService::processPayout()` (+ ledger description uses label), `CircleController@review` payout estimate.

#### C. Admin Forms & Validation
- Create/Edit circle forms (`resources/views/admin/circles/create.blade.php`, `edit.blade.php`) replaced plain % inputs with a **None / Flat / Rate (%)** dropdown per fee; matching number input toggles via vanilla JS.
- Validation (`Admin\CircleController@store/update`): types are `in:none,flat,rate` (optional, defaults to rate); rate/amount fields `nullable|required_if:type,...`; `update()` divides by 100 only when type is rate and zeroes the unused field.
- Legacy payloads without `*_type` still work (default rate).

#### D. Member-Facing Display
- `resources/views/circle/rules.blade.php`: "What you collect" card shows flat fee, %, or nothing; "If you miss a payment" card shows flat ₦, %, or "No penalty is charged".

---

### 📦 Live Deployment (Truehost cPanel)

Incremental update package — **`cashflow-update-2026-08-22.zip`** (~110 KB, 16 files), containing only the changed files at correct relative paths plus a temporary setup script:

| Zip contents | Purpose |
|--------------|---------|
| `database/migrations/2026_08_22_...php` | New fee columns |
| 7 × `app/**` PHP files | Model, services, controllers, notification |
| 4 × blade views | Register, admin create/edit, rules page |
| `public/build/manifest.json` + new CSS bundle | Footer fix (rebuilt assets) |
| `public/setup-update.php` | Token-protected one-shot script: `migrate --force` + cache rebuild |

**Server steps performed/to perform:**
1. cPanel → File Manager → upload zip to `public_html/cashflow` → Extract (overwrite)
2. Visit `https://cashflow.oyinoost.com.ng/setup-update.php?token=cf2026x9ka` → wait for `UPDATE DONE`
3. **Delete `public/setup-update.php` immediately**
4. Hard-refresh the PWA (browsers may hold the old cached CSS)

> **⚠️ Do NOT run `migrate:fresh` or `db:seed` on the live server** — that wipes all real users/circles. Only ever `migrate`.

---

### 🔐 Same-Day Follow-Up: P0 Security & Stability Pack

Gap review surfaced four production risks; all fixed the same day (134 tests / 360 assertions):

| Risk | Fix | Files |
|------|-----|-------|
| `circles.status` MySQL enum lacked `'expired'` — auto-expiry write could fail silently on strict MySQL | Enum-extend migration (`pending,active,paused,completed,expired`) | `database/migrations/2026_08_22_000001_extend_circles_status_enum.php` |
| Kuda webhook **bypassed auth when env vars empty**; idempotency check had a race | Fail-closed signature + credential validation (logged errors), credit wrapped in `DB::transaction` + row lock; 9 new webhook tests | `app/Http/Controllers/WebhookController.php`, `tests/Feature/WebhookTest.php` |
| "419 Page Expired" trio: 2-hour sessions, SW serving stale authenticated HTML offline, www/non-www drift | Sessions → 30 days (`config/session.php`, default 43200); sw.js `cashflow-v5` falls back to `/offline`; `.htaccess` 301s www → apex; offline page auto-reloads on reconnect | `config/session.php`, `.env*`, `public/sw.js`, `public/.htaccess`, `resources/views/pages/offline.blade.php` |

> **⚠️ Deploy prerequisite:** live `.env` must have `KUDA_WEBHOOK_USERNAME/PASSWORD/SECRET` set before this ships — deposits are now rejected without them. See docs/06.

---

### 🚑 Production Repair (same day): live/local divergence

**Symptom:** 500 Server Error on Admin → Create Circle (and admin user creation failing).

**Diagnosis** via a token-protected `public/repair.php` status page: the live DB had **3 pending migrations**, but `push_subscriptions` table already physically existed without being recorded in the `migrations` table (half-finished earlier deploy) → `migrate` aborted on it and **never reached the fee-column migrations** → Create Circle inserted into nonexistent columns.

**Fix:** made `2026_08_17_201517_create_push_subscriptions_table.php` idempotent (`Schema::hasTable` guard), shipped full `database/migrations/` + changed files in `cashflow-repair.zip`, re-ran the repair page (`migrate --force` + cache rebuilds). Also set `SESSION_LIFETIME=43200` in live `.env`.

**Outcome:** Pending 0 · all column checks ok · **all reported 500s resolved on live**. `repair.php` deleted after use.

---

## 2. Still Needed / Known Issues

| Item | Status |
|------|--------|
| ~~419 hardening~~ | ✅ Fixed same day (see P0 pack above) |
| Old CSS bundle `public/build/assets/app-CR6G4uVG.css` remains on server after extract | Harmless (manifest points to new file); delete anytime |
| DB backups / error alerting not yet confirmed set up on live server | Runbook has nightly-backup procedure (docs/06) — verify cron actually configured |
| Mock virtual-account fallback can silently issue fake account numbers if Kuda is unreachable in production | Planned guard |
| BVN KYC stub (`bvn_hash` column exists, nothing verifies it); email verification auto-passes | Roadmap |

---

## 3. Verification Checklist

- [x] Full suite green: **134 tests / 360 assertions** after the P0 pack (was 125/340 after fee work, 118/322 before this session)
- [x] 7 new fee-feature tests + 9 new webhook security tests (fail-closed auth, idempotency, validation)
- [x] Migration applied locally (`database.sqlite`)
- [x] `npm run build` — scoped safe-bottom rule confirmed present in built bundle
- [ ] *After deploying:* register page shows Username field
- [ ] *After deploying:* Create/Edit Circle shows None/Flat/Rate dropdowns and saves correctly
- [ ] *After deploying:* mobile content no longer hidden behind bottom nav (hard refresh first)

---

## 4. Quick Reference — Key Files Modified This Session

| File | Change |
|------|--------|
| `database/migrations/2026_08_22_000000_add_penalty_commission_settings_to_circles_table.php` | New — fee type/amount columns |
| `app/Models/Circle.php` | Fillable/casts + `penaltyAmountFor()`, `commissionAmountFor()`, `getCommissionLabel()`, FEE_TYPE constants |
| `app/Services/DeductionEngine.php` | `applyPenalty()` uses helper; early return when disabled |
| `app/Services/PayoutService.php` | Commission via helper (clamped); ledger description via label |
| `app/Services/CircleService.php` | `createCircle()` persists fee types/amounts (legacy defaults kept) |
| `app/Http/Controllers/Admin/CircleController.php` | store/update validation + normalization for new fields |
| `app/Http/Controllers/CircleController.php` | `review()` payout estimate accounts for flat/none commission |
| `app/Notifications/PenaltyApplied.php` | Removed hardcoded "10% penalty" mail line |
| `resources/views/admin/circles/create.blade.php` | Fee dropdowns + conditional inputs + toggle JS |
| `resources/views/admin/circles/edit.blade.php` | Same, prefilled from circle values |
| `resources/views/circle/rules.blade.php` | Fee display handles flat/none |
| `resources/views/auth/register.blade.php` | Username field added |
| `resources/css/app.css` | `.mobile-safe-bottom` → scoped `.main-content.mobile-safe-bottom` |
| `public/build/*` | Rebuilt bundle (footer fix) |
| `tests/` (AuthTest, AdminTest, DeductionEngineTest, FullCircleFlowTest) | 7 new tests + regression assertions |
