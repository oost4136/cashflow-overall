<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'phone',
        'bvn_hash',
        'role',
        'password',
        'avatar',
        'notification_preferences',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'notification_preferences' => 'array',
    ];

    public function wallet()
    {
        return $this->hasOne(Wallet::class);
    }

    public function bankAccounts()
    {
        return $this->hasMany(BankAccount::class)->orderByDesc('is_default');
    }

    public function circleMemberships()
    {
        return $this->hasMany(CircleMember::class);
    }

    public function circles()
    {
        return $this->belongsToMany(Circle::class, 'circle_members')
            ->withPivot(['slots_count', 'payout_order', 'status'])
            ->withTimestamps();
    }

    public function ledgers()
    {
        return $this->hasMany(Ledger::class);
    }

    public function withdrawalRequests()
    {
        return $this->hasMany(WithdrawalRequest::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function hasVerifiedBvn(): bool
    {
        return !is_null($this->bvn_hash);
    }

    public function hasTwoFactorEnabled(): bool
    {
        return !is_null($this->two_factor_secret);
    }

    public function hasTwoFactorConfirmed(): bool
    {
        return !is_null($this->two_factor_confirmed_at);
    }

    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        $hashes = [];

        for ($i = 0; $i < $count; $i++) {
            $code = Str::random(10).'-'.Str::random(10);
            $codes[] = $code;
            $hashes[] = Hash::make($code);
        }

        $this->forceFill(['two_factor_recovery_codes' => json_encode($hashes)])->save();

        return $codes;
    }

    public function consumeRecoveryCode(string $code): bool
    {
        $storedCodes = json_decode((string) $this->two_factor_recovery_codes, true);

        if (! is_array($storedCodes)) {
            return false;
        }

        foreach ($storedCodes as $index => $stored) {
            $matched = is_string($stored)
                && (Hash::check($code, $stored) || hash_equals($stored, $code));

            if (! $matched) {
                continue;
            }

            unset($storedCodes[$index]);
            $this->forceFill([
                'two_factor_recovery_codes' => json_encode(array_values($storedCodes)),
            ])->save();

            return true;
        }

        return false;
    }

    public function isMember(): bool
    {
        return $this->role === 'member';
    }

    public function getAvatarUrl(): ?string
    {
        return $this->avatar ? asset('storage/'.$this->avatar) : null;
    }

    public function prefersEmail(string $type): bool
    {
        $preferences = $this->notification_preferences ?? [];

        if (isset($preferences[$type])) {
            return (bool) $preferences[$type];
        }

        return true;
    }

    public function supportsEmailType(string $type): bool
    {
        return in_array($type, ['payment_reminder', 'payment_overdue', 'payout_ready', 'penalty_applied']);
    }
}
