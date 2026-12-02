<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CircleMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'circle_id',
        'user_id',
        'slots_count',
        'group_type',
        'payout_order',
        'status',
        'defaults_count',
        'joined_at',
    ];

    protected $casts = [
        'slots_count' => 'integer',
        'payout_order' => 'integer',
        'defaults_count' => 'integer',
        'joined_at' => 'datetime',
    ];

    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';
    const STATUS_DEFAULTED = 'defaulted';
    const STATUS_COMPLETED = 'completed';

    const GROUP_ADMIN = 'admin';
    const GROUP_OPEN = 'open';

    public function circle()
    {
        return $this->belongsTo(Circle::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function getTotalContribution(): float
    {
        return $this->slots_count * (float) $this->circle->contribution_amount;
    }

    public function getPositionRangeLabel(): string
    {
        if ($this->slots_count > 1) {
            return $this->payout_order.'-'.($this->payout_order + $this->slots_count - 1);
        }

        return (string) $this->payout_order;
    }

    public function getMemberLabel(?int $forUserId = null): string
    {
        $label = 'Member '.$this->getPositionRangeLabel();

        if ($forUserId !== null && (int) $this->user_id === $forUserId) {
            $label .= ' (You)';
        }

        return $label;
    }
}
