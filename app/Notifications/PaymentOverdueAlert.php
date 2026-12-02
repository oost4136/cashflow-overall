<?php

namespace App\Notifications;

use App\Models\Circle;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentOverdueAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Circle $circle,
        public float $amount,
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if ($notifiable->prefersEmail('payment_overdue')) {
            $channels[] = 'mail';
        }
        return $channels;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'circle_id' => $this->circle->id,
            'circle_name' => $this->circle->name,
            'amount' => $this->amount,
            'cycle' => $this->circle->current_cycle,
            'type' => 'payment_overdue',
            'message' => "Your contribution of ₦{$this->amount} for \"{$this->circle->name}\" is overdue. A 10% penalty may be applied.",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Overdue Payment — {$this->circle->name}")
            ->line("Your contribution of ₦{$this->amount} for \"{$this->circle->name}\" is overdue.")
            ->line('A 10% penalty has been or will be applied.')
            ->action('Fund Wallet', url('/wallet/fund'))
            ->line('Please fund your wallet immediately to avoid further penalties.');
    }
}
