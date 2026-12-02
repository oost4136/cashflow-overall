<?php

namespace App\Notifications;

use App\Models\FundingRequest;
use Illuminate\Notifications\Notification;

class FundingApproved extends Notification
{
    public function __construct(
        public FundingRequest $fundingRequest,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'funding_request_id' => $this->fundingRequest->id,
            'amount' => (float) $this->fundingRequest->amount,
            'type' => 'funding_approved',
            'message' => 'Your wallet funding of ₦'.number_format((float) $this->fundingRequest->amount, 2).' has been approved and credited to your wallet.',
        ];
    }
}
