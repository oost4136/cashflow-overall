<?php

namespace App\Notifications;

use App\Models\WithdrawalRequest;
use Illuminate\Notifications\Notification;

class WithdrawalRejected extends Notification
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
            'amount' => (float) $this->withdrawalRequest->amount,
            'type' => 'withdrawal_rejected',
            'message' => 'Your withdrawal request of ₦'.number_format((float) $this->withdrawalRequest->amount, 2).' was rejected'.($this->withdrawalRequest->admin_note ? ' ('.$this->withdrawalRequest->admin_note.')' : '').'. The amount has been refunded to your wallet.',
        ];
    }
}
