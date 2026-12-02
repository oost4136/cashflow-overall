<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FundingRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'amount' => (float) $this->amount,
            'reference' => $this->reference,
            'status' => $this->status,
            'proof_url' => $this->proof_path ? asset('storage/'.$this->proof_path) : null,
            'payment_account' => $this->whenLoaded('paymentAccount', fn () => new PaymentAccountResource($this->paymentAccount)),
            'admin_note' => $this->admin_note,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
