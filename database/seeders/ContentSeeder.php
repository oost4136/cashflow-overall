<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        Setting::set('rules_content', <<<'HTML'
<h5 class="mb-3">1. Contribution Rules</h5>
<ul>
    <li>Each member must contribute the agreed amount before the deduction deadline</li>
    <li>Contributions are automatically deducted from your wallet balance</li>
    <li>If your wallet has insufficient funds, you will be marked as defaulted</li>
</ul>

<h5 class="mb-3">2. Payout Rules</h5>
<ul>
    <li>Payouts follow the rotation order set when the circle was created</li>
    <li>The payout amount equals the total contributions from all members for that cycle</li>
    <li>Members with multiple slots receive proportionally larger payouts</li>
</ul>

<h5 class="mb-3">3. Default & Penalty Rules</h5>
<ul>
    <li>A configurable penalty fee (set per circle) is charged for missed or late contributions</li>
    <li>Three consecutive defaults result in automatic removal from the circle</li>
    <li>Defaulted members forfeit their position in the payout rotation</li>
</ul>

<h5 class="mb-3">4. Platform Commission</h5>
<ul>
    <li>A commission rate (set per circle) is deducted from the total pool before each payout</li>
    <li>The commission goes toward platform maintenance and operations</li>
    <li>The exact commission rate is shown on each circle's review page before you join</li>
</ul>

<h5 class="mb-3">5. Circle Management</h5>
<ul>
    <li>Only admins can create circles</li>
    <li>Admins can pause, resume, and perform emergency payouts</li>
    <li>Members cannot be added after the circle is full</li>
</ul>

<h5 class="mb-3">6. Transparency</h5>
<ul>
    <li>All transactions are recorded in the public ledger</li>
    <li>Every member can view their contribution history</li>
    <li>Payout calendar is visible to all circle members</li>
</ul>
HTML
);

        Setting::set('faq_items', <<<'TEXT'
How do I fund my wallet?|Go to Wallet > Fund Wallet. Choose virtual account, USSD, or card payment.
What happens if I miss a payment?|A penalty fee is charged. Three consecutive misses result in removal from the circle.
Can I leave a circle?|Contact admin for assistance. Early withdrawal may affect your payout.
When do I get paid?|Check the payout calendar in your circle page for your scheduled payout date.
TEXT
);
    }
}
