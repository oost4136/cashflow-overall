<?php

namespace App\Http\Controllers;

use App\Models\CircleMember;
use App\Services\CircleService;
use App\Services\LedgerService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $wallet = $user->wallet;
        $circleService = new CircleService();
        $ledgerService = new LedgerService();

        $myCircles = $circleService->getMyCircles($user);
        $myMembers = CircleMember::where('user_id', $user->id)
            ->pluck('payout_order', 'circle_id')
            ->toArray();
        $recentContributions = $ledgerService->getUserContributions($user)->take(5);
        $recentPayouts = $ledgerService->getUserPayouts($user)->take(5);

        $paidThisCycle = [];
        $payoutCycle = [];
        foreach ($myCircles as $circle) {
            $paidThisCycle[$circle->id] = \App\Models\Ledger::where('circle_id', $circle->id)
                ->where('user_id', $user->id)
                ->where('type', \App\Models\Ledger::TYPE_CONTRIBUTION)
                ->where('cycle_number', $circle->current_cycle)
                ->exists();

            $membership = CircleMember::where('circle_id', $circle->id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();
            $payoutCycle[$circle->id] = $membership?->payout_order;
        }

        $activeCirclesCount = $myCircles->where('status', 'active')->count();
        $totalContributed = \App\Models\Ledger::where('user_id', $user->id)
            ->where('type', \App\Models\Ledger::TYPE_CONTRIBUTION)
            ->sum('amount');

        $checklist = $this->buildChecklist($user, $wallet, $myCircles);

        $hasBankAccount = $user->bankAccounts()->exists();

        return view('pages.dashboard', compact(
            'user',
            'wallet',
            'myCircles',
            'myMembers',
            'recentContributions',
            'recentPayouts',
            'paidThisCycle',
            'payoutCycle',
            'activeCirclesCount',
            'totalContributed',
            'checklist',
            'hasBankAccount'
        ));
    }

    private function buildChecklist($user, $wallet, $myCircles): array
    {
        $items = [
            [
                'label' => 'Verify your email address',
                'done' => $user->hasVerifiedEmail(),
                'route' => $user->hasVerifiedEmail() ? null : 'verification.notice',
                'icon' => 'envelope',
            ],
            [
                'label' => 'Fund your wallet',
                'done' => $wallet && ((float) $wallet->available_balance > 0 || $wallet->virtual_account_number),
                'route' => 'wallet.fund',
                'icon' => 'wallet',
            ],
            [
                'label' => 'Join your first circle',
                'done' => $myCircles->isNotEmpty(),
                'route' => 'circles.index',
                'icon' => 'users',
            ],
            [
                'label' => 'Set a savings goal',
                'done' => $wallet && ((float) ($wallet->target_savings_goal ?? 0) > 0 || (float) ($wallet->asset_savings_goal ?? 0) > 0),
                'route' => 'wallet.target-savings',
                'icon' => 'bullseye',
            ],
        ];

        $completed = collect($items)->where('done', true)->count();

        return [
            'items' => $items,
            'completed' => $completed,
            'total' => count($items),
            'allDone' => $completed === count($items),
        ];
    }
}
