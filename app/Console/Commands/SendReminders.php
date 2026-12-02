<?php

namespace App\Console\Commands;

use App\Models\Circle;
use App\Models\Ledger;
use App\Models\User;
use App\Notifications\PaymentDueReminder;
use App\Notifications\PaymentOverdueAlert;
use App\Services\PushNotificationService;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'notifications:reminders';
    protected $description = 'Send payment reminders and overdue alerts for active circles';

    public function handle(): void
    {
        $circles = Circle::where('status', Circle::STATUS_ACTIVE)
            ->whereNotNull('next_cycle_due_at')
            ->get();

        $remindersSent = 0;
        $overdueSent = 0;

        foreach ($circles as $circle) {
            $dueDate = $circle->next_cycle_due_at;
            $reminderDays = $circle->getReminderDays();
            $nextCycle = $circle->current_cycle;

            if ($reminderDays === 0) {
                $reminderThreshold = now()->addHours(6);
            } else {
                $reminderThreshold = now()->addDays($reminderDays);
            }

            $activeMembers = $circle->activeMembers()->get();

            foreach ($activeMembers as $member) {
                $hasContributed = Ledger::where('circle_id', $circle->id)
                    ->where('user_id', $member->user_id)
                    ->where('cycle_number', $nextCycle)
                    ->where('type', Ledger::TYPE_CONTRIBUTION)
                    ->exists();

                if ($hasContributed) {
                    continue;
                }

                $contributionAmount = $member->slots_count * (float) $circle->contribution_amount;
                $alreadyReminded = Ledger::where('circle_id', $circle->id)
                    ->where('user_id', $member->user_id)
                    ->where('cycle_number', $nextCycle)
                    ->where('type', Ledger::TYPE_PENALTY)
                    ->exists();

                if (now()->lte($dueDate) && $dueDate->lte($reminderThreshold)) {
                    $member->user->notify(
                        new PaymentDueReminder($circle, $contributionAmount, $dueDate->format('M d, Y'))
                    );
                    try {
                        app(PushNotificationService::class)->sendToUser(
                            $member->user,
                            'Payment Due 💰',
                            '₦' . number_format($contributionAmount) . ' due for ' . $circle->name . ' by ' . $dueDate->format('M d'),
                            '/circles/' . $circle->id
                        );
                    } catch (\Throwable $e) {}
                    $remindersSent++;
                } elseif (now()->greaterThan($dueDate) && !$alreadyReminded) {
                    $member->user->notify(
                        new PaymentOverdueAlert($circle, $contributionAmount)
                    );
                    try {
                        app(PushNotificationService::class)->sendToUser(
                            $member->user,
                            'Payment Overdue ⚠️',
                            '₦' . number_format($contributionAmount) . ' for ' . $circle->name . ' is overdue. Pay now to avoid penalties.',
                            '/circles/' . $circle->id
                        );
                    } catch (\Throwable $e) {}
                    $overdueSent++;
                }
            }
        }

        $this->info("Reminders sent: {$remindersSent}");
        $this->info("Overdue alerts sent: {$overdueSent}");
        $this->info('Notification processing complete.');
    }
}
