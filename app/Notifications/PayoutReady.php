<?php

namespace App\Notifications;

use App\Models\Circle;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PayoutReady extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Circle $circle,
        public float $amount,
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if ($notifiable->prefersEmail('payout_ready')) {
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
            'type' => 'payout_ready',
            'message' => "You've received ₦{$this->amount} payout from \"{$this->circle->name}\".",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Payout Received — {$this->circle->name}")
            ->line("Great news! You've received ₦{$this->amount} payout from \"{$this->circle->name}\".")
            ->action('View Wallet', url('/wallet'))
            ->line('Your funds are now available in your wallet balance.');
    }
}
