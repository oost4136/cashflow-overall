<?php

namespace App\Http\Controllers;

use App\Models\Circle;
use App\Models\CircleMember;
use App\Models\Ledger;
use App\Services\CircleService;
use App\Services\LedgerService;
use App\Services\PayoutService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CircleController extends Controller
{
    public function index(Request $request)
    {
        $circleService = new CircleService;
        $availableCircles = $circleService->getAvailableCircles($request->user());

        return view('circle.index', compact('availableCircles'));
    }

    public function myCircles(Request $request)
    {
        $circleService = new CircleService;
        $myCircles = $circleService->getMyCircles($request->user());
        $myMembers = CircleMember::where('user_id', $request->user()->id)
            ->pluck('payout_order', 'circle_id')
            ->toArray();

        return view('circle.my-circles', compact('myCircles', 'myMembers'));
    }

    public function show(Circle $circle)
    {
        $user = request()->user();
        $ledgerService = new LedgerService;
        $payoutService = app(PayoutService::class);

        $members = $circle->activeMembers()->with('user')->orderByDesc('payout_order')->get();
        $memberOrderMap = $members->pluck('payout_order', 'user_id')->toArray();
        $ledger = $ledgerService->getCircleLedger($circle);
        $nextPayoutDate = $payoutService->getNextPayoutDate($circle);

        $wallet = $user->wallet;
        $myMembership = $user->circleMemberships()
            ->where('circle_id', $circle->id)
            ->where('status', 'active')
            ->first();

        $contributionAmount = 0;
        $estimatedPayoutDate = null;
        if ($myMembership) {
            $contributionAmount = $myMembership->slots_count * (float) $circle->contribution_amount;
            $estimatedPayoutDate = $payoutService->getEstimatedPayoutDate($circle, $myMembership);
        }

        $hasPaidThisCycle = Ledger::where('circle_id', $circle->id)
            ->where('user_id', $user->id)
            ->where('type', Ledger::TYPE_CONTRIBUTION)
            ->where('cycle_number', $circle->current_cycle)
            ->exists();

        $payoutEveryN = $circle->payout_every_n_cycles ?? 1;
        $accumulationProgress = $payoutEveryN > 1 ? $circle->getAccumulationProgress() : null;
        $accumulationLabel = $payoutEveryN > 1 ? $circle->getAccumulationLabel() : null;
        $totalCycles = $circle->getTotalCycles();

        $myPayout = $circle->payouts()
            ->where('user_id', $user->id)
            ->orderByDesc('cycle_number')
            ->first();

        $hasBankAccount = $user->bankAccounts()->exists();
        $defaultBankAccount = $user->bankAccounts()
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();

        return view('circle.show', compact(
            'circle', 'members', 'ledger', 'nextPayoutDate',
            'wallet', 'contributionAmount', 'hasPaidThisCycle',
            'myMembership', 'estimatedPayoutDate',
            'accumulationProgress', 'accumulationLabel', 'totalCycles',
            'memberOrderMap', 'myPayout', 'hasBankAccount', 'defaultBankAccount'
        ));
    }

    public function review(Circle $circle)
    {
        $members = $circle->members()->with('user')->orderByDesc('payout_order')->get();
        $nextOrder = (new CircleService)->getNextAvailablePosition($circle, 1) ?? $circle->max_members;
        $slotsRemaining = $circle->getSlotsRemaining();
        $totalMembers = $circle->activeMembers()->count();
        $totalPositions = (int) $circle->max_members;

        $payoutService = app(PayoutService::class);
        $estimatedPayoutDate = $payoutService->getEstimatedPayoutDateForPosition($circle, $nextOrder);
        $estimatedEndDate = $circle->getEstimatedEndDate();
        $estimatedPool = $totalMembers * (float) $circle->contribution_amount;
        $estimatedPayoutAmount = $estimatedPool - $circle->commissionAmountFor($estimatedPool);

        $payoutEveryN = $circle->payout_every_n_cycles ?? 1;
        $accumulationCycles = $payoutEveryN > 1 ? $payoutEveryN : null;
        $accumulatedPool = $payoutEveryN > 1
            ? $totalMembers * (float) $circle->contribution_amount * $payoutEveryN
            : null;

        return view('circle.rules', compact(
            'circle', 'members', 'nextOrder', 'totalMembers', 'slotsRemaining',
            'totalPositions', 'estimatedPayoutDate', 'estimatedEndDate', 'estimatedPayoutAmount',
            'accumulationCycles', 'accumulatedPool'
        ));
    }

    public function join(Circle $circle, Request $request)
    {
        try {
            $circleService = new CircleService;
            $slotsCount = (int) $request->input('slots_count', 1);
            if ($slotsCount < 1) {
                $slotsCount = 1;
            }
            $slotsCount = min(10, $slotsCount);

            $membership = $circleService->joinCircle($circle, $request->user(), $slotsCount);

            $payoutService = app(PayoutService::class);
            $estimatedDate = $payoutService->getEstimatedPayoutDate($circle, $membership);

            $message = 'Welcome! You hold slot '.$membership->getPositionRangeLabel()
                .' ('.$membership->slots_count.' share'.($membership->slots_count > 1 ? 's' : '').') in this circle. ';
            if ($estimatedDate) {
                $message .= 'Your estimated collection date is '.$estimatedDate.'. ';
            }
            $message .= 'Add money to your wallet to get ready for your first payment.';

            return redirect()->route('circles.show', $circle)
                ->with('success', $message);
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', $e->getMessage());
        }
    }

    public function pay(Circle $circle, Request $request)
    {
        $user = $request->user();

        $membership = CircleMember::where('circle_id', $circle->id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        $contributionAmount = $membership
            ? $membership->slots_count * (float) $circle->contribution_amount
            : (float) $circle->contribution_amount;

        if ($request->input('source') === 'bank') {
            return redirect()->route('wallet.fund')
                ->with('success', 'First add at least ₦'.number_format($contributionAmount, 2).' to your wallet, then come back and press "Pay Now".');
        }

        try {
            app(CircleService::class)->payContribution($circle, $user);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Could not process your payment. Please try again.');
        }

        return back()->with('success', 'Payment of ₦'.number_format($contributionAmount, 2).' made successfully! Your money is kept safe until the round ends.');
    }

    public function contributions(Circle $circle, Request $request)
    {
        $ledgerService = new LedgerService;
        $contributions = $ledgerService->getUserCircleLedger($circle, $request->user());

        return view('circle.contributions', compact('circle', 'contributions'));
    }

    public function calendar(Circle $circle)
    {
        $payoutService = app(PayoutService::class);
        $calendar = $payoutService->getPayoutCalendar($circle);

        return view('circle.calendar', compact('circle', 'calendar'));
    }

    public function visualCalendar(Circle $circle, Request $request)
    {
        $members = $circle->activeMembers()->with('user')->orderBy('payout_order')->get();
        $payoutService = app(PayoutService::class);
        $calendar = $payoutService->getPayoutCalendar($circle);

        $month = $request->input('month', now()->month);
        $year = $request->input('year', now()->year);

        $firstDay = Carbon::create($year, $month, 1);
        $daysInMonth = $firstDay->daysInMonth;
        $startDayOfWeek = $firstDay->dayOfWeek;

        $weeks = [];
        $dayCounter = 1;
        for ($w = 0; $w < 6; $w++) {
            $week = [];
            for ($d = 0; $d < 7; $d++) {
                if (($w === 0 && $d < $startDayOfWeek) || $dayCounter > $daysInMonth) {
                    $week[] = null;
                } else {
                    $date = Carbon::create($year, $month, $dayCounter);
                    $events = [];

                    foreach ($calendar as $item) {
                        $itemDate = Carbon::parse($item['date']);
                        if ($itemDate->format('Y-m-d') === $date->format('Y-m-d')) {
                            $events[] = $item;
                        }
                    }

                    $contribution = Ledger::where('circle_id', $circle->id)
                        ->whereDate('created_at', $date->format('Y-m-d'))
                        ->where('type', Ledger::TYPE_CONTRIBUTION)
                        ->exists();

                    $week[] = [
                        'day' => $dayCounter,
                        'date' => $date,
                        'events' => $events,
                        'has_contribution' => $contribution,
                        'is_today' => $date->isToday(),
                        'is_past' => $date->isPast(),
                        'is_future' => $date->isFuture(),
                    ];
                    $dayCounter++;
                }
            }
            $weeks[] = $week;
            if ($dayCounter > $daysInMonth) {
                break;
            }
        }

        $prevMonth = $month === 1 ? 12 : $month - 1;
        $prevYear = $month === 1 ? $year - 1 : $year;
        $nextMonth = $month === 12 ? 1 : $month + 1;
        $nextYear = $month === 12 ? $year + 1 : $year;

        return view('circle.visual-calendar', compact(
            'circle', 'weeks', 'month', 'year',
            'firstDay', 'daysInMonth', 'calendar',
            'prevMonth', 'prevYear', 'nextMonth', 'nextYear'
        ));
    }

    public function leave(Circle $circle, Request $request)
    {
        $user = $request->user();
        $membership = CircleMember::where('circle_id', $circle->id)
            ->where('user_id', $user->id)
            ->where('status', CircleMember::STATUS_ACTIVE)
            ->first();

        if (! $membership) {
            return back()->with('error', 'You are not an active member of this circle.');
        }

        if ($circle->current_payout_member_id === $user->id) {
            return back()->with('error', 'You cannot leave while you are the current payout member.');
        }

        $membership->update(['status' => CircleMember::STATUS_INACTIVE]);

        (new CircleService)->recalculatePayoutOrders($circle);

        return redirect()->route('circles.my')
            ->with('success', 'You have left the circle.');
    }
}
