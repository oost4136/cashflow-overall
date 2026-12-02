<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CircleMemberResource;
use App\Http\Resources\CircleResource;
use App\Http\Resources\LedgerResource;
use App\Http\Resources\WalletResource;
use App\Models\Circle;
use App\Models\CircleMember;
use App\Models\Ledger;
use App\Services\CircleService;
use App\Services\LedgerService;
use App\Services\PayoutService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CircleController extends Controller
{
    public function index(Request $request)
    {
        $circles = app(CircleService::class)->getAvailableCircles($request->user());

        return CircleResource::collection($circles);
    }

    public function mine(Request $request)
    {
        $circles = app(CircleService::class)->getMyCircles($request->user());

        $memberships = CircleMember::where('user_id', $request->user()->id)
            ->whereIn('circle_id', $circles->pluck('id'))
            ->get()
            ->keyBy('circle_id');

        $paidThisCycle = Ledger::where('user_id', $request->user()->id)
            ->where('type', Ledger::TYPE_CONTRIBUTION)
            ->whereIn('circle_id', $circles->pluck('id'))
            ->get()
            ->keyBy(fn (Ledger $ledger) => $ledger->circle_id.':'.$ledger->cycle_number);

        $circles->each(function (Circle $circle) use ($memberships, $paidThisCycle) {
            $circle->setAttribute('my_membership', $memberships->get($circle->id));
            $circle->setAttribute(
                'has_paid_this_cycle',
                $paidThisCycle->has($circle->id.':'.$circle->current_cycle)
            );
        });

        return CircleResource::collection($circles);
    }

    public function show(Request $request, Circle $circle)
    {
        $user = $request->user();
        $payoutService = app(PayoutService::class);

        $circle->load([
            'activeMembers' => fn ($query) => $query->with('user')->orderByDesc('payout_order'),
        ]);

        $membership = CircleMember::where('circle_id', $circle->id)
            ->where('user_id', $user->id)
            ->where('status', CircleMember::STATUS_ACTIVE)
            ->first();

        $hasPaidThisCycle = Ledger::where('circle_id', $circle->id)
            ->where('user_id', $user->id)
            ->where('type', Ledger::TYPE_CONTRIBUTION)
            ->where('cycle_number', $circle->current_cycle)
            ->exists();

        $myPayout = $circle->payouts()
            ->where('user_id', $user->id)
            ->orderByDesc('cycle_number')
            ->first();

        $circle->setAttribute('my_membership', $membership);
        $circle->setAttribute('has_paid_this_cycle', $hasPaidThisCycle);
        $circle->setAttribute('next_payout_date', $payoutService->getNextPayoutDate($circle));
        $circle->setAttribute(
            'estimated_payout_date',
            $membership ? $payoutService->getEstimatedPayoutDate($circle, $membership) : null
        );
        $circle->setAttribute('my_payout', $myPayout);

        $wallet = $user->wallet;

        return response()->json([
            'circle' => new CircleResource($circle),
            'members' => CircleMemberResource::collection($circle->activeMembers),
            'my_contribution_amount' => $membership
                ? round($membership->slots_count * (float) $circle->contribution_amount, 2)
                : 0,
            'my_total_contributed' => app(LedgerService::class)->getTotalContributedByUser($user, $circle),
            'my_total_paid_out' => app(LedgerService::class)->getTotalPaidToUser($user, $circle),
            'has_bank_account' => $user->bankAccounts()->exists(),
            'wallet' => $wallet ? new WalletResource($wallet) : null,
        ]);
    }

    public function rules(Circle $circle)
    {
        $circle->load([
            'members' => fn ($query) => $query->with('user')->orderByDesc('payout_order'),
        ]);

        $nextOrder = app(CircleService::class)->getNextAvailablePosition($circle, 1) ?? $circle->max_members;
        $totalMembers = $circle->activeMembers()->count();
        $slotsRemaining = $circle->getSlotsRemaining();
        $payoutService = app(PayoutService::class);

        $estimatedPool = $totalMembers * (float) $circle->contribution_amount;
        $payoutEveryN = (int) ($circle->payout_every_n_cycles ?? 1);

        return response()->json([
            'circle' => new CircleResource($circle),
            'members' => CircleMemberResource::collection($circle->members),
            'next_order' => $nextOrder,
            'total_members' => $totalMembers,
            'slots_remaining' => $slotsRemaining,
            'total_positions' => (int) $circle->max_members,
            'estimated_payout_date' => $payoutService->getEstimatedPayoutDateForPosition($circle, $nextOrder),
            'estimated_end_date' => $circle->getEstimatedEndDate(),
            'estimated_pool' => $estimatedPool,
            'estimated_payout_amount' => $estimatedPool - $circle->commissionAmountFor($estimatedPool),
            'accumulation_cycles' => $payoutEveryN > 1 ? $payoutEveryN : null,
            'accumulated_pool' => $payoutEveryN > 1 ? $estimatedPool * $payoutEveryN : null,
            'rules' => [
                'contribution_amount' => (float) $circle->contribution_amount,
                'frequency_label' => $circle->getFrequencyLabel(),
                'penalty' => [
                    'type' => $circle->penalty_type,
                    'label' => $circle->penalty_type === Circle::FEE_TYPE_RATE
                        ? number_format((float) $circle->penalty_rate * 100, 1).'% of contribution'
                        : ($circle->penalty_type === Circle::FEE_TYPE_FLAT
                            ? '₦'.number_format((float) $circle->penalty_amount, 2).' flat'
                            : 'None'),
                ],
                'commission' => [
                    'type' => $circle->commission_type,
                    'label' => $circle->getCommissionLabel(),
                ],
            ],
        ]);
    }

    public function calendar(Circle $circle)
    {
        return response()->json([
            'circle' => new CircleResource($circle),
            'calendar' => app(PayoutService::class)->getPayoutCalendar($circle),
        ]);
    }

    public function contributions(Request $request, Circle $circle)
    {
        $contributions = app(LedgerService::class)->getUserCircleLedger($circle, $request->user());

        return response()->json([
            'circle' => new CircleResource($circle),
            'contributions' => LedgerResource::collection($contributions),
            'summary' => [
                'total_contributed' => app(LedgerService::class)->getTotalContributedByUser($request->user(), $circle),
                'total_paid_out' => app(LedgerService::class)->getTotalPaidToUser($request->user(), $circle),
            ],
        ]);
    }

    public function join(Request $request, Circle $circle)
    {
        $validated = $request->validate([
            'slots_count' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        $slotsCount = (int) ($validated['slots_count'] ?? 1);

        try {
            $membership = app(CircleService::class)->joinCircle($circle, $request->user(), $slotsCount);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw ValidationException::withMessages(['circle' => $e->getMessage()]);
        }

        $estimatedDate = app(PayoutService::class)->getEstimatedPayoutDate($circle, $membership);

        $message = 'Welcome! You hold slot '.$membership->getPositionRangeLabel()
            .' ('.$membership->slots_count.' share'.($membership->slots_count > 1 ? 's' : '').') in this circle.';

        if ($estimatedDate) {
            $message .= ' Your estimated collection date is '.$estimatedDate.'.';
        }

        $message .= ' Add money to your wallet to get ready for your first payment.';

        return response()->json([
            'message' => $message,
            'membership' => new CircleMemberResource($membership->load('user')),
            'circle' => new CircleResource($circle->refresh()),
        ], 201);
    }

    public function pay(Request $request, Circle $circle)
    {
        $validated = $request->validate([
            'source' => ['nullable', 'string', 'in:wallet,bank'],
        ]);

        if (($validated['source'] ?? 'wallet') === 'bank') {
            $membership = CircleMember::where('circle_id', $circle->id)
                ->where('user_id', $request->user()->id)
                ->whereIn('status', [CircleMember::STATUS_ACTIVE, CircleMember::STATUS_DEFAULTED])
                ->first();

            $amount = $membership
                ? $membership->slots_count * (float) $circle->contribution_amount
                : (float) $circle->contribution_amount;

            return response()->json([
                'fund_wallet_required' => true,
                'required_amount' => round($amount, 2),
                'message' => 'First add at least ₦'.number_format($amount, 2).' to your wallet, then retry the payment.',
                'virtual_account' => $request->user()->wallet?->virtual_account_number ? [
                    'number' => $request->user()->wallet->virtual_account_number,
                    'name' => $request->user()->wallet->virtual_account_name,
                    'bank' => $request->user()->wallet->virtual_bank_name,
                ] : null,
            ]);
        }

        $ledger = app(CircleService::class)->payContribution($circle, $request->user());

        return response()->json([
            'message' => 'Payment of ₦'.number_format((float) $ledger->amount, 2).' made successfully! Your money is kept safe until the round ends.',
            'contribution' => new LedgerResource($ledger),
            'wallet' => new WalletResource($request->user()->wallet()->first()),
        ], 201);
    }

    public function leave(Request $request, Circle $circle)
    {
        $user = $request->user();

        $membership = CircleMember::where('circle_id', $circle->id)
            ->where('user_id', $user->id)
            ->where('status', CircleMember::STATUS_ACTIVE)
            ->first();

        if (! $membership) {
            throw ValidationException::withMessages([
                'circle' => 'You are not an active member of this circle.',
            ]);
        }

        if ((int) $circle->current_payout_member_id === (int) $user->id) {
            throw ValidationException::withMessages([
                'circle' => 'You cannot leave while you are the current payout member.',
            ]);
        }

        $membership->update(['status' => CircleMember::STATUS_INACTIVE]);

        app(CircleService::class)->recalculatePayoutOrders($circle);

        return response()->json(['message' => 'You have left the circle.']);
    }
}
