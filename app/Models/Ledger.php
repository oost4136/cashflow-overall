<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ledger extends Model
{
    use HasFactory;

    protected $fillable = [
        'circle_id',
        'user_id',
        'type',
        'amount',
        'cycle_number',
        'reference',
        'description',
        'method',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'cycle_number' => 'integer',
    ];

    const TYPE_CONTRIBUTION = 'contribution';
    const TYPE_PAYOUT = 'payout';
    const TYPE_PENALTY = 'penalty';
    const TYPE_REFUND = 'refund';
    const TYPE_LOCK = 'lock';
    const TYPE_RELEASE = 'release';
    const TYPE_COMMISSION = 'commission';

    const METHOD_WALLET = 'wallet';
    const METHOD_AUTO = 'auto';
    const METHOD_ADMIN = 'admin';
    const METHOD_OFFLINE = 'offline';

    public function circle()
    {
        return $this->belongsTo(Circle::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function generateReference(): string
    {
        return 'LED-' . strtoupper(uniqid()) . '-' . now()->format('YmdHis');
    }
}
