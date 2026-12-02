# CashFlow Circle — Database Schema
**Last Updated:** August 22, 2026

## Tables

### 1. users
| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | auto-increment |
| name | varchar(255) | full name |
| username | varchar(50) | unique, login by username allowed; letters/numbers/dots/underscores |
| email | varchar(255) | unique, **nullable** since Aug 2026 (phone-only signup supported) |
| phone | varchar(20) | unique, optional |
| bvn_hash | varchar(64) | SHA-256 of BVN for trust verification (KYC not wired yet) |
| avatar | varchar(255) | nullable, profile photo path |
| notification_preferences | json | nullable, per-channel opt-ins |
| role | enum('admin','member') | default: member |
| password | varchar(255) | hashed (model cast) |
| email_verified_at | timestamp | nullable; auto-set at registration |
| remember_token | varchar(100) | nullable |
| created_at / updated_at | timestamp | |

### 2. wallets
| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | auto-increment |
| user_id | bigint FK unique | references users.id |
| available_balance | decimal(12,2) | default: 0.00 |
| locked_balance | decimal(12,2) | funds held in escrow during cycles |
| target_savings_balance | decimal(12,2) | goal-based savings |
| safelock_balance | decimal(12,2) | time-locked funds (30-day minimum) |
| asset_savings_balance | decimal(12,2) | asset purchases |
| target_savings_goal_name / target_savings_goal | varchar / decimal(12,2) | nullable, goal metadata |
| asset_savings_goal_name / asset_savings_goal | varchar / decimal(12,2) | nullable, goal metadata |
| safelock_locked_until | timestamp | nullable, unlock date |
| virtual_account_number / virtual_account_name / virtual_bank_name | varchar | Kuda virtual account for wallet funding |
| kuda_tracking_reference | varchar | cross-system reference with Kuda |
| created_at / updated_at | timestamp | |

### 3. circles
| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | auto-increment |
| name | varchar(255) | circle name |
| description | text | nullable |
| contribution_amount | decimal(12,2) | fixed amount per slot per cycle |
| max_members | int | number of payout slots (2–50) |
| cycle_frequency | varchar(20) | daily / weekly / biweekly / monthly / custom (converted from enum Jul 2026) |
| custom_cycle_days | smallint | nullable, used when frequency = custom |
| status | enum('pending','active','paused','completed') | default: pending ⚠️ see expired-status note below |
| current_cycle | int | current cycle number |
| next_cycle_due_at | datetime | nullable, drives reminders/cron |
| start_date / end_date | date | nullable; end date auto-computed from start |
| payout_every_n_cycles | int | default: 1 (>1 = accumulate cycles into lump-sum payout) |
| accumulated_cycles | int | default: 0, progress counter for accumulation |
| penalty_type | enum('none','flat','rate') | default: rate — added Aug 2026 |
| penalty_rate | decimal(5,4) | fraction (0.10 = 10%), applied to contribution amount |
| penalty_amount | decimal(12,2) | default: 0, fixed ₦ charged when type = flat |
| commission_type | enum('none','flat','rate') | default: rate — added Aug 2026 |
| commission_rate | decimal(5,4) | fraction, applied to payout pool |
| commission_amount | decimal(12,2) | default: 0, flat platform fee per payout |
| current_payout_member_id | bigint FK | nullable, who receives this rotation |
| next_payout_position | int | rotation pointer |
| created_by | bigint FK | references users.id (admin creator) |
| created_at / updated_at | timestamp | |

> **⚠️ Expired-status note:** `Circle::STATUS_EXPIRED` is written by the auto-complete logic (`CircleService`), but no migration has extended the MySQL `status` enum beyond 'completed'. If strict SQL mode rejects the write, add an enum-extend migration (`pending,active,paused,completed,expired`). Flagged Aug 22, 2026.

### 4. circle_members
| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | auto-increment |
| circle_id | bigint FK | references circles.id, cascade delete |
| user_id | bigint FK | references users.id, cascade delete |
| slots_count | int | default: 1, how many hands (1–10) |
| payout_order | int | position in rotation (1 to N) |
| group_type | enum('admin','open') | default: open — admin-created vs self-joined groups |
| status | enum('active','inactive','defaulted','completed') | default: active |
| defaults_count | int | default: 0; ≥3 consecutive defaults removes member |
| joined_at | timestamp | |
| created_at / updated_at | timestamp | |

### 5. ledgers
| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | auto-increment |
| circle_id | bigint FK | references circles.id |
| user_id | bigint FK | **nullable** (platform commission rows have no member); nullOnDelete |
| type | enum('contribution','payout','penalty','refund','lock','release','commission') | 'commission' added Jul 2026 |
| amount | decimal(12,2) | |
| cycle_number | int | which cycle this belongs to |
| reference | varchar(100) | unique transaction reference |
| description | text | nullable (includes fee label e.g. "Platform commission (Flat ₦1,500.00)") |
| method | varchar(20) | nullable: wallet / auto / admin / offline |
| created_at / updated_at | timestamp | |

### 6. transactions
| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | auto-increment |
| wallet_id | bigint FK | references wallets.id |
| type | enum('credit','debit') | |
| amount | decimal(12,2) | |
| balance_before | decimal(12,2) | |
| balance_after | decimal(12,2) | |
| reference | varchar(100) | unique |
| description | text | nullable |
| created_at / updated_at | timestamp | |

## Additional Tables (added after original spec)

| Table | Purpose |
|-------|---------|
| bank_accounts | Member bank accounts used for withdrawals |
| circle_payouts | Payout history per circle/user/cycle (amount, status, paid_at) |
| withdrawal_requests | Member withdrawal workflow: pending → admin approve/reject → paid/refund |
| funding_requests | Manual wallet-funding approvals by admin |
| payment_accounts | Admin-managed payment channels shown to members |
| support_tickets | User support tickets (+ admin ticket views) |
| settings | Key/value store: site content, FAQs, mail/test config |
| activities | Admin audit log (circle_created, member_added, payouts, …) |
| notifications | Laravel database notifications (due, overdue, payout, penalty alerts) |
| jobs / failed_jobs | Database queue tables |
| push_subscriptions | Web-push endpoints for PWA notifications |

## Relationships

```
User ──1:1── Wallet ──1:N── Transaction
User ──1:N── BankAccount / WithdrawalRequest / FundingRequest
User ──M:N── Circle (via circle_members)
Circle ──1:N── CircleMember ──N:1── User
Circle ──1:N── Ledger ──N:1── User (nullable)
Circle ──1:N── CirclePayout ──N:1── User
```

## Indexes (for performance)

- `users.username`, `users.email`, `users.phone` — unique (login lookups)
- `wallets.user_id` — unique
- `circle_members.circle_id + user_id` — unique composite
- `circle_members.circle_id + payout_order` — for rotation queries
- `ledgers.circle_id + cycle_number` — for cycle lookups
- `ledgers.user_id` — for user history
- `transactions.wallet_id + created_at` — for wallet history
- `circles.status`, `circles.cycle_frequency` — admin listings
