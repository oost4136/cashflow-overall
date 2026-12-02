<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\FundingRequestResource;
use App\Http\Resources\PaymentAccountResource;
use App\Http\Resources\TransactionResource;
use App\Http\Resources\WalletResource;
use App\Http\Resources\WithdrawalRequestResource;
use App\Models\FundingRequest;
use App\Models\PaymentAccount;
use App\Models\Setting;
use App\Services\WithdrawalService;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $wallet = $user->wallet;

        if (! $wallet) {
            return response()->json(['message' => 'No wallet found. Please contact support.'], 404);
        }

        $wallet->load(['fundingRequests' => fn ($query) => $query->where('status', FundingRequest::STATUS_PENDING)]);

        $pendingWithdrawal = $user->withdrawalRequests()
            ->where('status', \App\Models\WithdrawalRequest::STATUS_PENDING)
            ->latest()
            ->first();

        return response()->json([
            'wallet' => new WalletResource($wallet),
            'recent_transactions' => TransactionResource::collection(
                $wallet->transactions()->orderByDesc('created_at')->take(5)->get()
            ),
            'pending_withdrawal' => $pendingWithdrawal
                ? new WithdrawalRequestResource($pendingWithdrawal)
                : null,
        ]);
    }

    public function transactions(Request $request)
    {
        $wallet = $request->user()->wallet;

        if (! $wallet) {
            return response()->json(['data' => [], 'message' => 'No wallet found.']);
        }

        $transactions = $wallet->transactions()
            ->orderByDesc('created_at')
            ->paginate(30)
            ->withQueryString();

        return TransactionResource::collection($transactions);
    }

    public function fund(Request $request)
    {
        $wallet = $request->user()->wallet;

        if (! $wallet) {
            return response()->json(['message' => 'No wallet found. Please contact support.'], 404);
        }

        return response()->json([
            'wallet' => new WalletResource($wallet),
            'payment_accounts' => PaymentAccountResource::collection(
                PaymentAccount::active()->orderBy('bank_name')->get()
            ),
            'funding_requests' => FundingRequestResource::collection(
                $wallet->fundingRequests()
                    ->with('paymentAccount')
                    ->orderByDesc('created_at')
                    ->take(20)
                    ->get()
            ),
            'limits' => [
                'min_amount' => 1,
            ],
        ]);
    }

    public function submitFunding(Request $request)
    {
        $wallet = $request->user()->wallet;

        if (! $wallet) {
            return response()->json(['message' => 'No wallet found. Please contact support.'], 404);
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_account_id' => ['required', 'integer', 'exists:payment_accounts,id'],
            'reference' => ['nullable', 'string', 'max:255'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $paymentAccount = PaymentAccount::active()->find($validated['payment_account_id']);

        if (! $paymentAccount) {
            return response()->json([
                'message' => 'The selected payment account is not available.',
                'errors' => ['payment_account_id' => ['The selected payment account is not available.']],
            ], 422);
        }

        $proofPath = $request->hasFile('proof')
            ? $request->file('proof')->store('funding-proofs', 'public')
            : null;

        $fundingRequest = FundingRequest::create([
            'wallet_id' => $wallet->id,
            'amount' => round((float) $validated['amount'], 2),
            'payment_account_id' => $paymentAccount->id,
            'reference' => $validated['reference'] ?? null,
            'proof_path' => $proofPath,
            'status' => FundingRequest::STATUS_PENDING,
        ]);

        return response()->json([
            'message' => 'Your funding request of ₦'.number_format((float) $fundingRequest->amount, 2).' has been submitted. It will be credited once approved.',
            'funding_request' => new FundingRequestResource($fundingRequest->load('paymentAccount')),
        ], 201);
    }

    public function withdrawals(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'withdrawal_requests' => WithdrawalRequestResource::collection(
                $user->withdrawalRequests()->orderByDesc('created_at')->take(20)->get()
            ),
            'fee_percent' => (float) Setting::get('withdrawal_fee_percent', 0),
            'min_amount' => 100,
        ]);
    }

    public function submitWithdrawal(Request $request)
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:100'],
            'bank_account_id' => ['required', 'integer', 'exists:bank_accounts,id'],
        ]);

        $withdrawal = app(WithdrawalService::class)->createRequest(
            $request->user(),
            (float) $validated['amount'],
            (int) $validated['bank_account_id']
        );

        return response()->json([
            'message' => 'Your withdrawal request of ₦'.number_format((float) $withdrawal->net_amount, 2).' has been submitted. It will be sent to your bank account once approved.',
            'withdrawal_request' => new WithdrawalRequestResource($withdrawal),
            'wallet' => new WalletResource($request->user()->wallet()->first()),
        ], 201);
    }
}
