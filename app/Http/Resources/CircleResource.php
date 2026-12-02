<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CircleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $slotsUsed = isset($this->resource->active_slots_sum)
            ? (int) $this->active_slots_sum
            : $this->getSlotsUsed();

        $membersCount = isset($this->resource->active_members_count)
            ? (int) $this->active_members_count
            : null;

        $payoutEveryN = (int) ($this->payout_every_n_cycles ?? 1);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'contribution_amount' => (float) $this->contribution_amount,
            'max_members' => (int) $this->max_members,
            'members_count' => $membersCount,
            'slots_used' => $slotsUsed,
            'slots_remaining' => max(0, (int) $this->max_members - $slotsUsed),
            'cycle_frequency' => $this->cycle_frequency,
            'frequency_label' => $this->getFrequencyLabel(),
            'custom_cycle_days' => $this->custom_cycle_days,
            'payout_every_n_cycles' => $payoutEveryN,
            'accumulation_progress' => $payoutEveryN > 1 ? $this->getAccumulationProgress() : null,
            'accumulation_label' => $payoutEveryN > 1 ? $this->getAccumulationLabel() : null,
            'status' => $this->status,
            'status_label' => $this->getStatusLabel(),
            'is_active' => $this->isActive(),
            'is_full' => $slotsUsed >= (int) $this->max_members,
            'current_cycle' => (int) $this->current_cycle,
            'total_cycles' => $this->getTotalCycles(),
            'next_cycle_due_at' => $this->next_cycle_due_at?->toIso8601String(),
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'estimated_end_date' => $this->getEstimatedEndDate(),
            'contribution_per_cycle' => $this->getTotalContributionPerCycle(),
            'payout_amount' => $this->getPayoutAmountPerAccumulation(),
            'penalty' => [
                'type' => $this->penalty_type,
                'rate' => (float) ($this->penalty_rate ?? 0),
                'amount' => (float) ($this->penalty_amount ?? 0),
            ],
            'commission' => [
                'type' => $this->commission_type,
                'rate' => (float) ($this->commission_rate ?? 0),
                'amount' => (float) ($this->commission_amount ?? 0),
                'label' => $this->getCommissionLabel(),
            ],
            'my_membership' => $this->my_membership
                ? new CircleMemberResource($this->my_membership)
                : null,
            'has_paid_this_cycle' => $this->whenNotNull($this->has_paid_this_cycle),
            'next_payout_date' => $this->whenNotNull($this->next_payout_date),
            'estimated_payout_date' => $this->whenNotNull($this->estimated_payout_date),
            'my_payout' => $this->my_payout
                ? new CirclePayoutResource($this->my_payout)
                : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
