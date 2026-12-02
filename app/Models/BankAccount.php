<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'bank_name',
        'account_name',
        'account_number',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getMaskedNumber(): string
    {
        $digits = preg_replace('/\D/', '', (string) $this->account_number);

        if (strlen($digits) >= 4) {
            return '****'.substr($digits, -4);
        }

        return $digits;
    }
}
