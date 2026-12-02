<?php

namespace App\Http\Controllers;

class TourController extends Controller
{
    public const STEPS = [
        [
            'slug' => 'welcome-to-cashflow',
            'title' => 'Welcome to CashFlow Circle',
            'short' => 'What CashFlow Circle is and how savings circles work.',
            'icon' => 'fa-hand-sparkles',
            'color' => '#2563eb',
            'bg' => '#dbeafe',
        ],
        [
            'slug' => 'fund-your-wallet',
            'title' => 'Fund Your Wallet',
            'short' => 'Add money to your wallet so contributions are never missed.',
            'icon' => 'fa-wallet',
            'color' => '#059669',
            'bg' => '#d1fae5',
        ],
        [
            'slug' => 'join-a-circle',
            'title' => 'Join a Circle',
            'short' => 'Find a circle, pick your slots, and understand your payout position.',
            'icon' => 'fa-users',
            'color' => '#7c3aed',
            'bg' => '#ede9fe',
        ],
        [
            'slug' => 'contributions-and-defaults',
            'title' => 'Contributions & Defaults',
            'short' => 'How auto-deduction works, and what happens if you miss a payment.',
            'icon' => 'fa-calendar-check',
            'color' => '#d97706',
            'bg' => '#fef3c7',
        ],
        [
            'slug' => 'getting-paid',
            'title' => 'Getting Paid',
            'short' => 'Payout order, locked funds, and when the money hits your wallet.',
            'icon' => 'fa-sack-dollar',
            'color' => '#db2777',
            'bg' => '#fce7f3',
        ],
        [
            'slug' => 'withdraw-to-bank',
            'title' => 'Withdraw to Your Bank',
            'short' => 'Move money from your wallet to your Nigerian bank account.',
            'icon' => 'fa-building-columns',
            'color' => '#0891b2',
            'bg' => '#cffafe',
        ],
        [
            'slug' => 'savings-features',
            'title' => 'Savings Features',
            'short' => 'Target Savings, Safelock, and Asset Savings explained.',
            'icon' => 'fa-piggy-bank',
            'color' => '#4f46e5',
            'bg' => '#e0e7ff',
        ],
    ];

    public function index()
    {
        return view('tour.index', ['steps' => self::STEPS]);
    }

    public function show(string $slug)
    {
        $index = array_search($slug, array_column(self::STEPS, 'slug'), true);

        if ($index === false) {
            abort(404);
        }

        $step = self::STEPS[$index];
        $steps = self::STEPS;
        $prev = $index > 0 ? self::STEPS[$index - 1] : null;
        $next = $index < count(self::STEPS) - 1 ? self::STEPS[$index + 1] : null;

        return view('tour.show', compact('step', 'steps', 'index', 'prev', 'next'));
    }
}
