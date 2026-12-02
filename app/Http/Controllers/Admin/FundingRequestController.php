<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\FundingRequest;
use App\Models\Transaction;
use App\Notifications\FundingApproved;
use App\Notifications\FundingRejected;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FundingRequestController extends Controller
{
    public function index(Request $request)
    {
        $query = FundingRequest::query()
            ->with(['wallet.user', 'paymentAccount', 'admin'])
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->whereHas('wallet.user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $fundingRequests = $query->paginate(20);

        $counts = [
            'pending' => FundingRequest::where('status', FundingRequest::STATUS_PENDING)->count(),
            'approved' => FundingRequest::where('status', FundingRequest::STATUS_APPROVED)->count(),
            'rejected' => FundingRequest::where('status', FundingRequest::STATUS_REJECTED)->count(),
        ];

        return view('admin.funding-requests.index', compact('fundingRequests', 'counts'));
    }

    public function show(FundingRequest $fundingRequest)
    {
        $fundingRequest->load(['wallet.user', 'paymentAccount', 'admin']);

        return view('admin.funding-requests.show', compact('fundingRequest'));
    }

    public function approve(FundingRequest $fundingRequest)
    {
        if (! $fundingRequest->isPending()) {
            return back()->with('error', 'This funding request has already been reviewed.');
        }

        $wallet = $fundingRequest->wallet;

        try {
            DB::transaction(function () use ($fundingRequest, $wallet) {
                $balanceBefore = (float) $wallet->available_balance;
                $wallet->credit((float) $fundingRequest->amount);

                Transaction::create([
                    'wallet_id' => $wallet->id,
                    'type' => Transaction::TYPE_CREDIT,
                    'amount' => $fundingRequest->amount,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceBefore + (float) $fundingRequest->amount,
                    'reference' => 'FR-'.$fundingRequest->id,
                    'description' => 'Wallet funding approved',
                ]);

                $fundingRequest->update([
                    'status' => FundingRequest::STATUS_APPROVED,
                    'admin_id' => auth()->id(),
                    'reviewed_at' => now(),
                ]);
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Could not approve funding request. Please try again.');
        }

        Activity::log(
            'funding_approved',
            'Approved wallet funding of ₦'.number_format((float) $fundingRequest->amount, 2)." for {$fundingRequest->wallet->user->name}"
        );

        $fundingRequest->wallet->user->notify(new FundingApproved($fundingRequest));

        return redirect()->route('admin.funding-requests.show', $fundingRequest)
            ->with('success', 'Funding request approved and wallet credited.');
    }

    public function reject(Request $request, FundingRequest $fundingRequest)
    {
        if (! $fundingRequest->isPending()) {
            return back()->with('error', 'This funding request has already been reviewed.');
        }

        $validated = $request->validate([
            'admin_note' => 'required|string|max:500',
        ]);

        $fundingRequest->update([
            'status' => FundingRequest::STATUS_REJECTED,
            'admin_id' => auth()->id(),
            'admin_note' => $validated['admin_note'],
            'reviewed_at' => now(),
        ]);

        Activity::log(
            'funding_rejected',
            'Rejected wallet funding of ₦'.number_format((float) $fundingRequest->amount, 2)." for {$fundingRequest->wallet->user->name}"
        );

        $fundingRequest->wallet->user->notify(new FundingRejected($fundingRequest));

        return redirect()->route('admin.funding-requests.show', $fundingRequest)
            ->with('success', 'Funding request rejected.');
    }
}
