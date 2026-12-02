<?php

namespace App\Notifications;

use App\Models\FundingRequest;
use Illuminate\Notifications\Notification;

class FundingRejected extends Notification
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
            'type' => 'funding_rejected',
            'message' => 'Your wallet funding of ₦'.number_format((float) $this->fundingRequest->amount, 2).' was rejected'.($this->fundingRequest->admin_note ? ' ('.$this->fundingRequest->admin_note.')' : '').'. Please contact support if this is a mistake.',
        ];
    }
}
