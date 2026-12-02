<?php

namespace App\Notifications;

use App\Models\WithdrawalRequest;
use Illuminate\Notifications\Notification;

class WithdrawalApproved extends Notification
{
    public function __construct(
        public WithdrawalRequest $withdrawalRequest,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'withdrawal_request_id' => $this->withdrawalRequest->id,
            'amount' => (float) $this->withdrawalRequest->net_amount,
            'type' => 'withdrawal_approved',
            'message' => 'Your withdrawal request of ₦'.number_format((float) $this->withdrawalRequest->net_amount, 2).' has been approved. It will be sent to your '.$this->withdrawalRequest->bank_name.' account shortly.',
        ];
    }
}
