<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CircleResource;
use App\Http\Resources\LedgerResource;
use App\Models\CircleMember;
use App\Models\Ledger;
use App\Services\CircleService;
use App\Services\LedgerService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $wallet = $user->wallet;

        $circleService = app(CircleService::class);
        $ledgerService = app(LedgerService::class);

        $myCircles = $circleService->getMyCircles($user);
        $memberships = CircleMember::where('user_id', $user->id)
            ->whereIn('circle_id', $myCircles->pluck('id'))
            ->get()
            ->keyBy('circle_id');

        $paidThisCycle = Ledger::where('user_id', $user->id)
            ->where('type', Ledger::TYPE_CONTRIBUTION)
            ->whereIn('circle_id', $myCircles->pluck('id'))
            ->get()
            ->keyBy(fn (Ledger $ledger) => $ledger->circle_id.':'.$ledger->cycle_number);

        $myCircles->each(function ($circle) use ($memberships, $paidThisCycle) {
            $circle->setAttribute('my_membership', $memberships->get($circle->id));
            $circle->setAttribute(
                'has_paid_this_cycle',
                $paidThisCycle->has($circle->id.':'.$circle->current_cycle)
            );
        });

        $recentContributions = $ledgerService->getUserContributions($user)->take(5);
        $recentPayouts = $ledgerService->getUserPayouts($user)->take(5);

        $totalContributed = (float) Ledger::where('user_id', $user->id)
            ->where('type', Ledger::TYPE_CONTRIBUTION)
            ->sum('amount');

        $totalReceived = (float) Ledger::where('user_id', $user->id)
            ->where('type', Ledger::TYPE_PAYOUT)
            ->sum('amount');

        return response()->json([
            'user' => new \App\Http\Resources\UserResource($user->load('wallet')),
            'stats' => [
                'active_circles' => $myCircles->where('status', 'active')->count(),
                'total_circles' => $myCircles->count(),
                'total_contributed' => $totalContributed,
                'total_received' => $totalReceived,
                'available_balance' => (float) ($wallet?->available_balance ?? 0),
                'locked_balance' => (float) ($wallet?->locked_balance ?? 0),
                'unread_notifications' => $user->unreadNotifications()->count(),
                'has_bank_account' => $user->bankAccounts()->exists(),
            ],
            'circles' => CircleResource::collection($myCircles->values()),
            'recent_contributions' => LedgerResource::collection($recentContributions),
            'recent_payouts' => LedgerResource::collection($recentPayouts),
            'checklist' => $this->buildChecklist($user, $wallet, $myCircles),
        ]);
    }

    private function buildChecklist($user, $wallet, $myCircles): array
    {
        $items = [
            [
                'key' => 'verify_email',
                'label' => 'Verify your email address',
                'done' => $user->hasVerifiedEmail(),
            ],
            [
                'key' => 'fund_wallet',
                'label' => 'Fund your wallet',
                'done' => (bool) ($wallet && ((float) $wallet->available_balance > 0 || $wallet->virtual_account_number)),
            ],
            [
                'key' => 'join_circle',
                'label' => 'Join your first circle',
                'done' => $myCircles->isNotEmpty(),
            ],
            [
                'key' => 'savings_goal',
                'label' => 'Set a savings goal',
                'done' => (bool) ($wallet && ((float) ($wallet->target_savings_goal ?? 0) > 0 || (float) ($wallet->asset_savings_goal ?? 0) > 0)),
            ],
        ];

        $completed = collect($items)->where('done', true)->count();

        return [
            'items' => $items,
            'completed' => $completed,
            'total' => count($items),
            'all_done' => $completed === count($items),
        ];
    }
}
