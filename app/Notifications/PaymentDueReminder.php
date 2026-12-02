<?php

namespace App\Notifications;

use App\Models\Circle;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentDueReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Circle $circle,
        public float $amount,
        public string $dueDate,
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if ($notifiable->prefersEmail('payment_reminder')) {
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
            'due_date' => $this->dueDate,
            'cycle' => $this->circle->current_cycle,
            'type' => 'payment_reminder',
            'message' => "Your contribution of ₦{$this->amount} for \"{$this->circle->name}\" is due on {$this->dueDate}.",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Payment Reminder — {$this->circle->name}")
            ->line("Your contribution of ₦{$this->amount} for \"{$this->circle->name}\" is due on {$this->dueDate}.")
            ->line("Circle: {$this->circle->name}")
            ->line("Amount: ₦{$this->amount}")
            ->line("Due: {$this->dueDate}")
            ->action('Fund Wallet', url('/wallet/fund'))
            ->line('Please ensure your wallet has enough balance before the due date to avoid penalties.');
    }
}
