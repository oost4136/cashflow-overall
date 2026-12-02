<?php

namespace App\Notifications;

use App\Models\WithdrawalRequest;
use Illuminate\Notifications\Notification;

class WithdrawalPaid extends Notification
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
            'type' => 'withdrawal_paid',
            'message' => '₦'.number_format((float) $this->withdrawalRequest->net_amount, 2).' has been sent to your '.$this->withdrawalRequest->bank_name.' account ('.$this->withdrawalRequest->account_number.').',
        ];
    }
}
