<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Transaction;
use App\Models\WithdrawalRequest;
use App\Notifications\WithdrawalApproved;
use App\Notifications\WithdrawalPaid;
use App\Notifications\WithdrawalRejected;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WithdrawalRequestController extends Controller
{
    public function index(Request $request)
    {
        $query = WithdrawalRequest::query()
            ->with(['user', 'admin'])
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 WHEN 'paid' THEN 2 ELSE 3 END")
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                })->orWhere('account_number', 'like', "%{$search}%");
            });
        }

        $withdrawalRequests = $query->paginate(20);

        $counts = [
            'pending' => WithdrawalRequest::where('status', WithdrawalRequest::STATUS_PENDING)->count(),
            'approved' => WithdrawalRequest::where('status', WithdrawalRequest::STATUS_APPROVED)->count(),
            'paid' => WithdrawalRequest::where('status', WithdrawalRequest::STATUS_PAID)->count(),
            'rejected' => WithdrawalRequest::where('status', WithdrawalRequest::STATUS_REJECTED)->count(),
        ];

        return view('admin.withdrawal-requests.index', compact('withdrawalRequests', 'counts'));
    }

    public function show(WithdrawalRequest $withdrawalRequest)
    {
        $withdrawalRequest->load(['user.wallet', 'bankAccount', 'admin']);

        return view('admin.withdrawal-requests.show', compact('withdrawalRequest'));
    }

    public function approve(WithdrawalRequest $withdrawalRequest)
    {
        if (! $withdrawalRequest->isPending()) {
            return back()->with('error', 'This withdrawal request has already been reviewed.');
        }

        $withdrawalRequest->update([
            'status' => WithdrawalRequest::STATUS_APPROVED,
            'admin_id' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        Activity::log(
            'withdrawal_approved',
            'Approved withdrawal of ₦'.number_format((float) $withdrawalRequest->net_amount, 2)." to {$withdrawalRequest->bank_name} ({$withdrawalRequest->account_number}) for {$withdrawalRequest->user->name}"
        );

        $withdrawalRequest->user->notify(new WithdrawalApproved($withdrawalRequest));

        return redirect()->route('admin.withdrawal-requests.show', $withdrawalRequest)
            ->with('success', 'Withdrawal approved. Transfer the money, then mark it as paid.');
    }

    public function reject(Request $request, WithdrawalRequest $withdrawalRequest)
    {
        if (! $withdrawalRequest->isPending()) {
            return back()->with('error', 'This withdrawal request has already been reviewed.');
        }

        $validated = $request->validate([
            'admin_note' => 'required|string|max:500',
        ]);

        try {
            DB::transaction(function () use ($withdrawalRequest, $validated) {
                $wallet = $withdrawalRequest->wallet;
                $balanceBefore = (float) $wallet->available_balance;

                $wallet->credit((float) $withdrawalRequest->amount);

                Transaction::create([
                    'wallet_id' => $wallet->id,
                    'type' => Transaction::TYPE_CREDIT,
                    'amount' => $withdrawalRequest->amount,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceBefore + (float) $withdrawalRequest->amount,
                    'reference' => 'WR-'.$withdrawalRequest->id.'-REFUND',
                    'description' => 'Withdrawal request refunded',
                ]);

                $withdrawalRequest->update([
                    'status' => WithdrawalRequest::STATUS_REJECTED,
                    'admin_id' => auth()->id(),
                    'admin_note' => $validated['admin_note'],
                    'reviewed_at' => now(),
                ]);
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Could not reject withdrawal request. Please try again.');
        }

        Activity::log(
            'withdrawal_rejected',
            'Rejected withdrawal of ₦'.number_format((float) $withdrawalRequest->amount, 2)." for {$withdrawalRequest->user->name} and refunded to wallet"
        );

        $withdrawalRequest->user->notify(new WithdrawalRejected($withdrawalRequest));

        return redirect()->route('admin.withdrawal-requests.show', $withdrawalRequest)
            ->with('success', 'Withdrawal rejected and amount refunded to member wallet.');
    }

    public function markPaid(WithdrawalRequest $withdrawalRequest)
    {
        if (! $withdrawalRequest->isApproved()) {
            return back()->with('error', 'Only approved withdrawals can be marked as paid.');
        }

        $withdrawalRequest->update([
            'status' => WithdrawalRequest::STATUS_PAID,
            'paid_at' => now(),
        ]);

        Activity::log(
            'withdrawal_paid',
            'Marked withdrawal of ₦'.number_format((float) $withdrawalRequest->net_amount, 2)." as paid to {$withdrawalRequest->bank_name} ({$withdrawalRequest->account_number}) for {$withdrawalRequest->user->name}"
        );

        $withdrawalRequest->user->notify(new WithdrawalPaid($withdrawalRequest));

        return redirect()->route('admin.withdrawal-requests.show', $withdrawalRequest)
            ->with('success', 'Withdrawal marked as paid and member notified.');
    }
}
