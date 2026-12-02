<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CircleMemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'circle_id' => $this->circle_id,
            'user_id' => $this->user_id,
            'user' => $this->whenLoaded('user', fn () => new UserResource($this->user)),
            'slots_count' => (int) $this->slots_count,
            'payout_order' => (int) $this->payout_order,
            'position_label' => $this->getPositionRangeLabel(),
            'group_type' => $this->group_type,
            'status' => $this->status,
            'total_contribution' => $this->getTotalContribution(),
            'joined_at' => $this->joined_at?->toIso8601String(),
        ];
    }
}
