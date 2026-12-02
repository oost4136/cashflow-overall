<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Circle;
use App\Models\CircleMember;
use App\Models\CirclePayout;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CircleService;
use App\Services\PayoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CircleController extends Controller
{
    public function index()
    {
        $circles = Circle::with('creator')->latest()->paginate(20);

        return view('admin.circles.index', compact('circles'));
    }

    public function create()
    {
        return view('admin.circles.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'contribution_amount' => 'required|numeric|min:100',
            'max_members' => 'required|integer|min:2|max:50',
            'cycle_frequency' => 'required|in:daily,weekly,biweekly,monthly,custom',
            'custom_cycle_days' => 'required_if:cycle_frequency,custom|nullable|integer|min:1|max:365',
            'start_date' => 'nullable|date',
            'penalty_type' => 'nullable|in:none,flat,rate',
            'penalty_rate' => 'nullable|required_if:penalty_type,rate|numeric|min:0|max:100',
            'penalty_amount' => 'nullable|required_if:penalty_type,flat|numeric|min:0',
            'commission_type' => 'nullable|in:none,flat,rate',
            'commission_rate' => 'nullable|required_if:commission_type,rate|numeric|min:0|max:50',
            'commission_amount' => 'nullable|required_if:commission_type,flat|numeric|min:0',
            'payout_every_n_cycles' => 'nullable|integer|min:1|max:365',
        ]);

        $circleService = new CircleService;
        $circleService->createCircle($validated, $request->user());

        Activity::log('circle_created', "Created circle: {$validated['name']}");

        return redirect()->route('admin.circles.index')
            ->with('success', 'Circle created successfully!');
    }

    public function show(Circle $circle)
    {
        $members = $circle->members()->with('user.bankAccounts')->orderBy('payout_order')->get();

        $paidUserIds = Ledger::where('circle_id', $circle->id)
            ->where('type', Ledger::TYPE_CONTRIBUTION)
            ->where('cycle_number', $circle->current_cycle)
            ->pluck('user_id')
            ->toArray();

        $memberLedgers = $circle->ledgers()
            ->with('user')
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('user_id');

        $users = User::whereDoesntHave('circleMemberships', function ($q) use ($circle) {
            $q->where('circle_id', $circle->id);
        })->orderBy('name')->get();

        $payouts = $circle->payouts()->with('user.bankAccounts')->orderByDesc('cycle_number')->get();
        $totalCycles = $circle->getTotalCycles();

        $positionMap = [];
        foreach ($circle->activeMembers()->with('user')->get() as $m) {
            for ($p = (int) $m->payout_order; $p < (int) $m->payout_order + max(1, (int) $m->slots_count); $p++) {
                if ($p >= 1 && $p <= (int) $circle->max_members) {
                    $positionMap[$p] = ['name' => $m->user->name, 'member_id' => $m->id];
                }
            }
        }

        return view('admin.circles.show', compact(
            'circle', 'members', 'paidUserIds', 'memberLedgers', 'users', 'payouts', 'totalCycles', 'positionMap'
        ));
    }

    public function edit(Circle $circle)
    {
        return view('admin.circles.edit', compact('circle'));
    }

    public function update(Request $request, Circle $circle)
    {
        $maxMembersMin = $circle->members()->count();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'contribution_amount' => 'required|numeric|min:100',
            'max_members' => "required|integer|min:{$maxMembersMin}|max:50",
            'cycle_frequency' => 'required|in:daily,weekly,biweekly,monthly,custom',
            'custom_cycle_days' => 'required_if:cycle_frequency,custom|nullable|integer|min:1|max:365',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'penalty_type' => 'nullable|in:none,flat,rate',
            'penalty_rate' => 'nullable|required_if:penalty_type,rate|numeric|min:0|max:100',
            'penalty_amount' => 'nullable|required_if:penalty_type,flat|numeric|min:0',
            'commission_type' => 'nullable|in:none,flat,rate',
            'commission_rate' => 'nullable|required_if:commission_type,rate|numeric|min:0|max:50',
            'commission_amount' => 'nullable|required_if:commission_type,flat|numeric|min:0',
        ]);

        $validated['penalty_type'] = $validated['penalty_type'] ?? Circle::FEE_TYPE_RATE;
        $validated['commission_type'] = $validated['commission_type'] ?? Circle::FEE_TYPE_RATE;
        $validated['penalty_rate'] = $validated['penalty_type'] === Circle::FEE_TYPE_RATE ? ($validated['penalty_rate'] ?? 0) / 100 : 0;
        $validated['penalty_amount'] = $validated['penalty_type'] === Circle::FEE_TYPE_FLAT ? ($validated['penalty_amount'] ?? 0) : 0;
        $validated['commission_rate'] = $validated['commission_type'] === Circle::FEE_TYPE_RATE ? ($validated['commission_rate'] ?? 0) / 100 : 0;
        $validated['commission_amount'] = $validated['commission_type'] === Circle::FEE_TYPE_FLAT ? ($validated['commission_amount'] ?? 0) : 0;

        $changed = [];
        foreach ($validated as $key => $value) {
            if ((string) $circle->$key !== (string) $value) {
                $changed[] = $key;
            }
        }

        $circle->update($validated);

        Activity::log('circle_edited', "Edited circle: {$circle->name} (changed: ".implode(', ', $changed).')');

        return redirect()->route('admin.circles.show', $circle)
            ->with('success', 'Circle updated successfully!');
    }

    public function pause(Circle $circle)
    {
        $circleService = new CircleService;
        $circleService->pauseCircle($circle);

        Activity::log('circle_paused', "Paused circle: {$circle->name}");

        return redirect()->back()->with('success', 'Circle paused.');
    }

    public function resume(Circle $circle)
    {
        $circleService = new CircleService;
        $circleService->resumeCircle($circle);

        Activity::log('circle_resumed', "Resumed circle: {$circle->name}");

        return redirect()->back()->with('success', 'Circle resumed.');
    }

    public function activate(Circle $circle)
    {
        try {
            $circleService = new CircleService;
            $circleService->activateCircle($circle);

            Activity::log('circle_activated', "Activated circle: {$circle->name}");

            return redirect()->back()->with('success', 'Circle activated!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function replaceMember(Circle $circle, Request $request)
    {
        $validated = $request->validate([
            'member_id' => 'required|exists:circle_members,id',
            'new_user_id' => 'required|exists:users,id',
        ]);

        $member = CircleMember::findOrFail($validated['member_id']);
        $oldUser = $member->user->name;
        $member->update(['user_id' => $validated['new_user_id']]);
        $newUser = User::find($validated['new_user_id'])->name;

        Activity::log('member_replaced', "Replaced {$oldUser} with {$newUser} in circle: {$circle->name}");

        return redirect()->back()->with('success', 'Member replaced.');
    }

    public function export(Circle $circle)
    {
        $members = $circle->members()->with('user')->get();
        $ledgers = $circle->ledgers()->with('user')->get();

        $csv = "Circle: {$circle->name}\n";
        $csv .= "Status: {$circle->status}\n";
        $csv .= "Contribution: {$circle->contribution_amount}\n\n";

        $csv .= "MEMBERS\n";
        $csv .= "Name,Email,Slots,Payout Order,Status\n";
        foreach ($members as $m) {
            $csv .= "{$m->user->name},{$m->user->email},{$m->slots_count},{$m->payout_order},{$m->status}\n";
        }

        $csv .= "\nLEDGER\n";
        $csv .= "Date,User,Type,Amount,Cycle,Reference\n";
        foreach ($ledgers as $l) {
            $csv .= "{$l->created_at->format('Y-m-d')},{$l->user->name},{$l->type},{$l->amount},{$l->cycle_number},{$l->reference}\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"circle_{$circle->id}_export.csv\"",
        ]);
    }

    public function emergencyPayout(Circle $circle, Request $request)
    {
        try {
            $payoutService = app(PayoutService::class);
            $payoutService->emergencyPayout($circle, $request->user());

            Activity::log('emergency_payout', "Payout processed for circle: {$circle->name}");

            return redirect()->back()->with('success', 'Payout processed. The current round has been settled.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Payout failed: '.$e->getMessage());
        }
    }

    public function markPayoutPaid(Circle $circle, CirclePayout $payout, Request $request)
    {
        if ($payout->circle_id !== $circle->id) {
            return redirect()->back()->with('error', 'Payout does not belong to this circle.');
        }

        $validated = $request->validate([
            'reference' => 'nullable|string|max:255',
        ]);

        $payout->update([
            'status' => CirclePayout::STATUS_COMPLETED,
            'paid_at' => now(),
            'reference' => $validated['reference'] ?? null,
        ]);

        Activity::log('payout_paid', "Marked payout of ₦".number_format($payout->amount, 2)." as paid to {$payout->user->name} in circle: {$circle->name}");

        return redirect()->back()->with('success', 'Payout marked as paid.');
    }

    public function destroy(Circle $circle)
    {
        if ($circle->status === 'active') {
            return redirect()->back()->with('error', 'Cannot delete an active circle. Pause or complete it first.');
        }

        $name = $circle->name;
        $circle->delete();

        Activity::log('circle_deleted', "Deleted circle: {$name}");

        return redirect()->route('admin.circles.index')
            ->with('success', 'Circle deleted successfully.');
    }

    public function addMember(Circle $circle, Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'slots_count' => 'required|integer|min:1|max:10',
            'payout_order' => 'nullable|integer|min:1',
        ]);

        if ($circle->isFull()) {
            return redirect()->back()->with('error', 'Circle is already full.');
        }

        $existing = CircleMember::where('circle_id', $circle->id)
            ->where('user_id', $validated['user_id'])
            ->first();

        if ($existing) {
            return redirect()->back()->with('error', 'User is already a member of this circle.');
        }

        try {
            $circleService = new CircleService;
            $circleService->addMember(
                $circle,
                User::find($validated['user_id']),
                $validated['slots_count'],
                CircleMember::GROUP_ADMIN,
                isset($validated['payout_order']) ? (int) $validated['payout_order'] : null
            );
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $userName = User::find($validated['user_id'])->name;
        Activity::log('member_added', "Added {$userName} to circle: {$circle->name}");

        return redirect()->back()->with('success', 'Member added to circle.');
    }

    public function assignPosition(Circle $circle, CircleMember $member, Request $request)
    {
        if ($member->circle_id !== $circle->id) {
            return redirect()->back()->with('error', 'Member does not belong to this circle.');
        }

        $validated = $request->validate([
            'position' => 'required|integer|min:1',
        ]);

        try {
            (new CircleService)->assignPayoutPosition($circle, $member, $validated['position']);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        Activity::log(
            'position_assigned',
            "Assigned position #{$validated['position']} to {$member->user->name} in circle: {$circle->name}"
        );

        return redirect()->back()->with('success', "{$member->user->name} assigned to position #{$validated['position']}.");
    }

    public function removeMember(Circle $circle, CircleMember $member)
    {
        if ($member->circle_id !== $circle->id) {
            return redirect()->back()->with('error', 'Member does not belong to this circle.');
        }

        if ($member->user_id === $circle->current_payout_member_id) {
            return redirect()->back()->with('error', 'Cannot remove the current payout member.');
        }

        $userName = $member->user->name;
        $member->update(['status' => 'inactive']);

        (new CircleService)->recalculatePayoutOrders($circle);

        Activity::log('member_removed', "Removed {$userName} from circle: {$circle->name}");

        return redirect()->back()->with('success', 'Member removed from circle.');
    }

    public function payMember(Circle $circle, CircleMember $member, Request $request)
    {
        if ($member->circle_id !== $circle->id) {
            return redirect()->back()->with('error', 'Member does not belong to this circle.');
        }

        if ($circle->status !== Circle::STATUS_ACTIVE) {
            return redirect()->back()->with('error', 'Circle is not active.');
        }

        if ($member->status !== CircleMember::STATUS_ACTIVE) {
            return redirect()->back()->with('error', 'Member is not active in this circle.');
        }

        $alreadyPaid = Ledger::where('circle_id', $circle->id)
            ->where('user_id', $member->user_id)
            ->where('type', Ledger::TYPE_CONTRIBUTION)
            ->where('cycle_number', $circle->current_cycle)
            ->exists();

        if ($alreadyPaid) {
            return redirect()->back()->with('error', "{$member->user->name} has already paid for this cycle.");
        }

        $wallet = $member->user->wallet;
        if (! $wallet) {
            return redirect()->back()->with('error', "{$member->user->name} has no wallet.");
        }

        $contributionAmount = $member->slots_count * (float) $circle->contribution_amount;

        if (! $wallet->hasEnoughFunds($contributionAmount)) {
            $balance = number_format($wallet->available_balance ?? 0, 2);
            $needed = number_format($contributionAmount, 2);

            return redirect()->back()->with('error', "{$member->user->name} has insufficient funds. Balance: ₦{$balance}, Needed: ₦{$needed}.");
        }

        DB::transaction(function () use ($circle, $member, $wallet, $contributionAmount) {
            $balanceBefore = (float) $wallet->available_balance;
            $wallet->lock($contributionAmount);

            Transaction::create([
                'wallet_id' => $wallet->id,
                'type' => Transaction::TYPE_DEBIT,
                'amount' => $contributionAmount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceBefore - $contributionAmount,
                'reference' => Transaction::generateReference(),
                'description' => "Contribution for Circle: {$circle->name} - Cycle {$circle->current_cycle} (processed by admin)",
            ]);

            Ledger::create([
                'circle_id' => $circle->id,
                'user_id' => $member->user_id,
                'type' => Ledger::TYPE_CONTRIBUTION,
                'amount' => $contributionAmount,
                'cycle_number' => $circle->current_cycle,
                'reference' => Ledger::generateReference(),
                'description' => "Contribution - {$member->slots_count} slot(s) (processed by admin)",
                'method' => Ledger::METHOD_ADMIN,
            ]);
        });

        Activity::log('member_paid', 'Admin paid contribution of ₦'.number_format($contributionAmount, 2)." on behalf of {$member->user->name} in circle: {$circle->name}");

        return redirect()->back()->with('success', 'Payment of ₦'.number_format($contributionAmount, 2)." processed for {$member->user->name}.");
    }

    public function recordMemberPayment(Circle $circle, CircleMember $member, Request $request)
    {
        if ($member->circle_id !== $circle->id) {
            return redirect()->back()->with('error', 'Member does not belong to this circle.');
        }

        if ($circle->status !== Circle::STATUS_ACTIVE) {
            return redirect()->back()->with('error', 'Circle is not active.');
        }

        if ($member->status !== CircleMember::STATUS_ACTIVE) {
            return redirect()->back()->with('error', 'Member is not active in this circle.');
        }

        $alreadyPaid = Ledger::where('circle_id', $circle->id)
            ->where('user_id', $member->user_id)
            ->where('type', Ledger::TYPE_CONTRIBUTION)
            ->where('cycle_number', $circle->current_cycle)
            ->exists();

        if ($alreadyPaid) {
            return redirect()->back()->with('error', "{$member->user->name} has already paid for this cycle.");
        }

        $validated = $request->validate([
            'reference' => 'nullable|string|max:255',
        ]);

        $contributionAmount = $member->slots_count * (float) $circle->contribution_amount;

        Ledger::create([
            'circle_id' => $circle->id,
            'user_id' => $member->user_id,
            'type' => Ledger::TYPE_CONTRIBUTION,
            'amount' => $contributionAmount,
            'cycle_number' => $circle->current_cycle,
            'reference' => $validated['reference'] ?: Ledger::generateReference(),
            'description' => "Contribution - {$member->slots_count} slot(s) (recorded by admin)",
            'method' => Ledger::METHOD_OFFLINE,
        ]);

        Activity::log('member_paid', 'Admin recorded offline payment of ₦'.number_format($contributionAmount, 2)." for {$member->user->name} in circle: {$circle->name}");

        return redirect()->back()->with('success', 'Offline payment of ₦'.number_format($contributionAmount, 2)." recorded for {$member->user->name}.");
    }

    public function importForm(Circle $circle)
    {
        return view('admin.circles.import', compact('circle'));
    }

    public function import(Request $request, Circle $circle)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $file = $request->file('csv_file');
        $handle = fopen($file->getPathname(), 'r');

        $success = [];
        $failed = [];
        $rowNum = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            if ($rowNum === 1 && strtolower(trim($row[0] ?? '')) === 'user_id') {
                continue;
            }

            $userId = (int) ($row[0] ?? 0);
            $slots = (int) ($row[1] ?? 1);

            if ($userId <= 0) {
                $failed[] = ['row' => $rowNum, 'error' => 'Invalid user_id'];

                continue;
            }

            if ($slots < 1 || $slots > 10) {
                $slots = 1;
            }

            $user = User::find($userId);
            if (! $user) {
                $failed[] = ['row' => $rowNum, 'error' => "User ID {$userId} not found"];

                continue;
            }

            $existing = CircleMember::where('circle_id', $circle->id)
                ->where('user_id', $userId)
                ->first();

            if ($existing) {
                $failed[] = ['row' => $rowNum, 'error' => "User {$userId} already in circle"];

                continue;
            }

            if ($circle->isFull()) {
                $failed[] = ['row' => $rowNum, 'error' => 'Circle is full'];

                continue;
            }

            $circleService = new CircleService;
            $circleService->addMember($circle, $user, $slots);
            $success[] = $userId;
        }

        fclose($handle);

        Activity::log('member_imported', 'Imported '.count($success)." member(s) into circle: {$circle->name}", null, [
            'imported' => count($success),
            'failed' => count($failed),
        ]);

        return redirect()->route('admin.circles.import-form', $circle)
            ->with('import_results', ['success' => $success, 'failed' => $failed]);
    }
}
