<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role,
            'avatar_url' => $this->getAvatarUrl(),
            'email_verified' => $this->hasVerifiedEmail(),
            'bvn_verified' => $this->hasVerifiedBvn(),
            'two_factor_enabled' => $this->hasTwoFactorEnabled() && $this->hasTwoFactorConfirmed(),
            'notification_preferences' => $this->notification_preferences ?? [],
            'wallet' => $this->whenLoaded('wallet', fn () => new WalletResource($this->wallet)),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
