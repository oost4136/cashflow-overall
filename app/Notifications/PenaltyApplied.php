<?php

namespace App\Notifications;

use App\Models\Circle;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PenaltyApplied extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Circle $circle,
        public float $amount,
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if ($notifiable->prefersEmail('penalty_applied')) {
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
            'type' => 'penalty_applied',
            'message' => "A penalty of ₦{$this->amount} has been charged for missing your contribution in \"{$this->circle->name}\".",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Penalty Applied — {$this->circle->name}")
            ->line("A penalty of ₦{$this->amount} has been charged for missing your contribution in \"{$this->circle->name}\".")
            ->action('Fund Wallet', url('/wallet/fund'))
            ->line('Please ensure your wallet is funded before the next cycle to avoid further penalties.');
    }
}
