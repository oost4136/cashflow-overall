<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Circle extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'contribution_amount',
        'max_members',
        'cycle_frequency',
        'custom_cycle_days',
        'payout_every_n_cycles',
        'accumulated_cycles',
        'status',
        'current_cycle',
        'current_payout_member_id',
        'created_by',
        'next_cycle_due_at',
        'start_date',
        'end_date',
        'penalty_type',
        'penalty_rate',
        'penalty_amount',
        'commission_type',
        'commission_rate',
        'commission_amount',
        'next_payout_position',
    ];

    protected $casts = [
        'contribution_amount' => 'decimal:2',
        'max_members' => 'integer',
        'custom_cycle_days' => 'integer',
        'payout_every_n_cycles' => 'integer',
        'accumulated_cycles' => 'integer',
        'current_cycle' => 'integer',
        'next_payout_position' => 'integer',
        'penalty_rate' => 'decimal:4',
        'commission_rate' => 'decimal:4',
        'penalty_amount' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'next_cycle_due_at' => 'datetime',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    const STATUS_PENDING = 'pending';
    const STATUS_ACTIVE = 'active';
    const STATUS_PAUSED = 'paused';
    const STATUS_COMPLETED = 'completed';
    const STATUS_EXPIRED = 'expired';

    const FREQUENCY_DAILY = 'daily';
    const FREQUENCY_WEEKLY = 'weekly';
    const FREQUENCY_BIWEEKLY = 'biweekly';
    const FREQUENCY_MONTHLY = 'monthly';
    const FREQUENCY_CUSTOM = 'custom';

    const FEE_TYPE_NONE = 'none';
    const FEE_TYPE_FLAT = 'flat';
    const FEE_TYPE_RATE = 'rate';

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members()
    {
        return $this->hasMany(CircleMember::class);
    }

    public function activeMembers()
    {
        return $this->hasMany(CircleMember::class)->where('status', CircleMember::STATUS_ACTIVE);
    }

    public function deductionMembers()
    {
        return $this->hasMany(CircleMember::class)
            ->whereIn('status', [CircleMember::STATUS_ACTIVE, CircleMember::STATUS_DEFAULTED]);
    }

    public function currentPayoutMember()
    {
        return $this->belongsTo(User::class, 'current_payout_member_id');
    }

    public function ledgers()
    {
        return $this->hasMany(Ledger::class);
    }

    public function payouts()
    {
        return $this->hasMany(CirclePayout::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isPaused(): bool
    {
        return $this->status === self::STATUS_PAUSED;
    }

    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED;
    }

    public function isFull(): bool
    {
        return $this->getSlotsUsed() >= (int) $this->max_members;
    }

    public function getSlotsUsed(): int
    {
        return (int) $this->activeMembers()->sum('slots_count');
    }

    public function getTotalContributionPerCycle(): float
    {
        $totalSlots = $this->members()->where('status', 'active')->sum('slots_count');
        return $totalSlots * (float) $this->contribution_amount;
    }

    public function penaltyAmountFor(float $contributionAmount): float
    {
        return match ($this->penalty_type ?? self::FEE_TYPE_RATE) {
            self::FEE_TYPE_FLAT => (float) ($this->penalty_amount ?? 0),
            self::FEE_TYPE_RATE => $contributionAmount * (float) ($this->penalty_rate ?? 0),
            default => 0.0,
        };
    }

    public function commissionAmountFor(float $poolAmount): float
    {
        return min(
            match ($this->commission_type ?? self::FEE_TYPE_RATE) {
                self::FEE_TYPE_FLAT => (float) ($this->commission_amount ?? 0),
                self::FEE_TYPE_RATE => $poolAmount * (float) ($this->commission_rate ?? 0),
                default => 0.0,
            },
            max($poolAmount, 0)
        );
    }

    public function getCommissionLabel(): string
    {
        return match ($this->commission_type ?? self::FEE_TYPE_RATE) {
            self::FEE_TYPE_FLAT => 'Flat ₦' . number_format((float) ($this->commission_amount ?? 0), 2),
            self::FEE_TYPE_RATE => number_format((float) ($this->commission_rate ?? 0) * 100, 1) . '%',
            default => 'No commission',
        };
    }

    public function adminMembers()
    {
        return $this->hasMany(CircleMember::class)->where('group_type', 'admin');
    }

    public function openMembers()
    {
        return $this->hasMany(CircleMember::class)->where('group_type', 'open');
    }

    public function getSlotsRemaining(): int
    {
        return max(0, (int) $this->max_members - $this->getSlotsUsed());
    }

    public function getFrequencyInterval(): string
    {
        return match ($this->cycle_frequency) {
            self::FREQUENCY_DAILY => '+1 day',
            self::FREQUENCY_WEEKLY => '+1 week',
            self::FREQUENCY_BIWEEKLY => '+2 weeks',
            self::FREQUENCY_MONTHLY => '+1 month',
            self::FREQUENCY_CUSTOM => '+' . ($this->custom_cycle_days ?? 1) . ' days',
            default => '+1 month',
        };
    }

    public function getFrequencyLabel(): string
    {
        return match ($this->cycle_frequency) {
            self::FREQUENCY_DAILY => 'Daily',
            self::FREQUENCY_WEEKLY => 'Weekly',
            self::FREQUENCY_BIWEEKLY => 'Biweekly',
            self::FREQUENCY_MONTHLY => 'Monthly',
            self::FREQUENCY_CUSTOM => 'Every ' . ($this->custom_cycle_days ?? 1) . ' days',
            default => ucfirst($this->cycle_frequency),
        };
    }

    public function getDaysUntilStart(): ?int
    {
        if (!$this->start_date) {
            return null;
        }
        return now()->startOfDay()->diffInDays($this->start_date, false);
    }

    public function getIsStartDatePassed(): bool
    {
        if (!$this->start_date) {
            return false;
        }
        return now()->startOfDay()->greaterThan($this->start_date);
    }

    public function getEstimatedEndDate(): ?string
    {
        if (!$this->start_date) {
            return null;
        }

        $date = $this->start_date->copy();
        $interval = $this->getFrequencyInterval();
        $totalCycles = $this->getTotalCycles();
        for ($i = 0; $i < $totalCycles; $i++) {
            $date = $date->modify($interval);
        }

        return $date->format('M d, Y');
    }

    public function getTotalCycles(): int
    {
        $payoutEveryN = $this->payout_every_n_cycles ?? 1;

        if ($this->activeMembers()->exists()) {
            $memberCount = $this->activeMembers()->count();
        } else {
            $memberCount = max((int) $this->max_members, 1);
        }

        return $memberCount * $payoutEveryN;
    }

    public function getPositionForMember(CircleMember $member): int
    {
        return (int) $member->payout_order;
    }

    public function getOccupiedPositions(): array
    {
        return $this->activeMembers()
            ->pluck('payout_order')
            ->filter()
            ->map(fn($pos) => (int) $pos)
            ->sort()
            ->values()
            ->toArray();
    }

    public function getReservedPositions(): array
    {
        $occupied = $this->getOccupiedPositions();
        $allPositions = range(1, (int) $this->max_members);
        return array_values(array_diff($allPositions, $occupied));
    }

    public function getPositionStatus(int $position): string
    {
        $member = $this->activeMembers()->where('payout_order', $position)->first();
        if (!$member) return 'reserved';
        if ((int) $this->next_payout_position === $position) return 'current';
        return 'occupied';
    }

    public function getMemberAtPosition(int $position): ?CircleMember
    {
        return $this->activeMembers()->where('payout_order', $position)->first();
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Pending',
            self::STATUS_ACTIVE => 'Running Circle',
            self::STATUS_PAUSED => 'Paused',
            self::STATUS_COMPLETED => 'Ended',
            self::STATUS_EXPIRED => 'Expired',
            default => ucfirst($this->status),
        };
    }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => 'success',
            self::STATUS_PAUSED => 'warning',
            self::STATUS_COMPLETED => 'info',
            self::STATUS_EXPIRED => 'danger',
            default => 'secondary',
        };
    }

    public function getAccumulationProgress(): float
    {
        $payoutEveryN = $this->payout_every_n_cycles ?? 1;
        if ($payoutEveryN <= 1) {
            return 1.0;
        }
        return ($this->accumulated_cycles ?? 0) / $payoutEveryN;
    }

    public function getPayoutAmountPerAccumulation(): float
    {
        $payoutEveryN = $this->payout_every_n_cycles ?? 1;
        return $this->getTotalContributionPerCycle() * $payoutEveryN;
    }

    public function getAccumulationLabel(): ?string
    {
        $payoutEveryN = $this->payout_every_n_cycles ?? 1;
        if ($payoutEveryN <= 1) {
            return null;
        }
        $current = $this->accumulated_cycles ?? 0;
        return "Day {$current} of {$payoutEveryN} accumulation";
    }

    public function getReminderDays(): int
    {
        return match ($this->cycle_frequency) {
            self::FREQUENCY_DAILY => 0,
            self::FREQUENCY_WEEKLY => 1,
            self::FREQUENCY_BIWEEKLY => 2,
            self::FREQUENCY_MONTHLY => 3,
            self::FREQUENCY_CUSTOM => max(1, min(3, intval(($this->custom_cycle_days ?? 1) / 3))),
            default => 1,
        };
    }
}
