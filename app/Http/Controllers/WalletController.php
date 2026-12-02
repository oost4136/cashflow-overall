<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\FundingRequest;
use App\Models\PaymentAccount;
use App\Models\Setting;
use App\Models\Transaction;
use App\Services\SavingsService;
use App\Services\WithdrawalService;

use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function index(Request $request)
    {
        $wallet = $request->user()->wallet;
        $transactions = $wallet
            ? $wallet->transactions()->orderByDesc('created_at')->paginate(20)
            : collect();

        $fundingRequests = $wallet
            ? $wallet->fundingRequests()->with('paymentAccount')->orderByDesc('created_at')->take(5)->get()
            : collect();

        $wallet?->load('withdrawalRequests');

        return view('wallet.index', compact('wallet', 'transactions', 'fundingRequests'));
    }

    public function fund(Request $request)
    {
        $wallet = $request->user()->wallet;

        if (! $wallet) {
            return redirect()->route('wallet.index')
                ->with('error', 'No wallet found. Please contact support.');
        }

        $paymentAccounts = PaymentAccount::active()->orderBy('bank_name')->get();
        $fundingRequests = $wallet->fundingRequests()
            ->with('paymentAccount')
            ->orderByDesc('created_at')
            ->take(20)
            ->get();

        return view('wallet.fund', compact('wallet', 'paymentAccounts', 'fundingRequests'));
    }

    public function submitFundingRequest(Request $request)
    {
        $wallet = $request->user()->wallet;

        if (! $wallet) {
            return redirect()->route('wallet.index')
                ->with('error', 'No wallet found. Please contact support.');
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_account_id' => 'required|exists:payment_accounts,id',
            'reference' => 'nullable|string|max:255',
            'proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $proofPath = null;
        if ($request->hasFile('proof')) {
            $proofPath = $request->file('proof')->store('funding-proofs', 'public');
        }

        FundingRequest::create([
            'wallet_id' => $wallet->id,
            'amount' => $validated['amount'],
            'payment_account_id' => $validated['payment_account_id'],
            'reference' => $validated['reference'] ?? null,
            'proof_path' => $proofPath,
            'status' => FundingRequest::STATUS_PENDING,
        ]);

        return redirect()->route('wallet.fund')
            ->with('success', 'Your funding request of ₦'.number_format($validated['amount'], 2).' has been submitted. It will be credited once approved.');
    }

    public function requestWithdrawal(Request $request)
    {
        $wallet = $request->user()->wallet;

        if (! $wallet) {
            return redirect()->route('wallet.index')
                ->with('error', 'No wallet found. Please contact support.');
        }

        $bankAccounts = $request->user()->bankAccounts()->orderByDesc('is_default')->get();
        $feePercent = (float) (Setting::get('withdrawal_fee_percent', 0));
        $withdrawalRequests = $request->user()->withdrawalRequests()
            ->orderByDesc('created_at')
            ->take(20)
            ->get();

        return view('wallet.withdraw', compact('wallet', 'bankAccounts', 'feePercent', 'withdrawalRequests'));
    }

    public function submitWithdrawalRequest(Request $request)
    {
        $wallet = $request->user()->wallet;

        if (! $wallet) {
            return redirect()->route('wallet.index')
                ->with('error', 'No wallet found. Please contact support.');
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:100',
            'bank_account_id' => 'required|exists:bank_accounts,id',
        ]);

        try {
            $withdrawal = app(WithdrawalService::class)->createRequest(
                $request->user(),
                (float) $validated['amount'],
                (int) $validated['bank_account_id']
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Could not submit withdrawal request. Please try again.');
        }

        return redirect()->route('wallet.withdraw')
            ->with('success', 'Your withdrawal request of ₦'.number_format((float) $withdrawal->net_amount, 2).' has been submitted. It will be sent to your bank account once approved.');
    }

    public function transactions(Request $request)
    {
        $wallet = $request->user()->wallet;
        $transactions = $wallet
            ? $wallet->transactions()->orderByDesc('created_at')->paginate(30)
            : collect();

        return view('wallet.transactions', compact('transactions'));
    }

    public function bankAccounts(Request $request)
    {
        $bankAccounts = $request->user()->bankAccounts()->get();

        return view('wallet.bank-accounts', compact('bankAccounts'));
    }

    public function storeBankAccount(Request $request)
    {
        $validated = $request->validate([
            'bank_name' => 'required|string|max:100',
            'account_name' => 'required|string|max:150',
            'account_number' => 'required|digits_between:10,12',
        ]);

        $user = $request->user();

        if ($user->bankAccounts()->count() === 0) {
            $validated['is_default'] = true;
        }

        $user->bankAccounts()->create($validated);

        return redirect()->route('wallet.bank-accounts')
            ->with('success', 'Bank account added successfully.');
    }

    public function deleteBankAccount(Request $request, BankAccount $bankAccount)
    {
        if ((int) $bankAccount->user_id !== (int) $request->user()->id) {
            return back()->with('error', 'You cannot delete this bank account.');
        }

        if ($bankAccount->is_default) {
            $next = $request->user()->bankAccounts()
                ->where('id', '!=', $bankAccount->id)
                ->first();

            if ($next) {
                $next->update(['is_default' => true]);
            }
        }

        $bankAccount->delete();

        return back()->with('success', 'Bank account removed.');
    }

    public function setDefaultBankAccount(Request $request, BankAccount $bankAccount)
    {
        if ((int) $bankAccount->user_id !== (int) $request->user()->id) {
            return back()->with('error', 'You cannot update this bank account.');
        }

        $request->user()->bankAccounts()->update(['is_default' => false]);
        $bankAccount->update(['is_default' => true]);

        return back()->with('success', 'Default bank account updated.');
    }

    public function showTargetSavings(Request $request)
    {
        $wallet = $request->user()->wallet;

        return view('wallet.target-savings', compact('wallet'));
    }

    public function showSafelock(Request $request)
    {
        $wallet = $request->user()->wallet;

        return view('wallet.safelock', compact('wallet'));
    }

    public function showAssetSavings(Request $request)
    {
        $wallet = $request->user()->wallet;

        return view('wallet.asset-savings', compact('wallet'));
    }

    public function saveTargetSavingsGoal(Request $request)
    {
        $validated = $request->validate([
            'goal_name' => 'nullable|string|max:100',
            'goal_amount' => 'required|numeric|min:1',
        ]);

        $wallet = $request->user()->wallet;

        if (! $wallet) {
            return redirect()->route('wallet.index')->with('error', 'No wallet found.');
        }

        $wallet->update([
            'target_savings_goal_name' => $validated['goal_name'] ?: null,
            'target_savings_goal' => $validated['goal_amount'],
        ]);

        return redirect()->route('wallet.target-savings')
            ->with('success', 'Target savings goal saved. Keep saving to reach it!');
    }

    public function saveAssetSavingsGoal(Request $request)
    {
        $validated = $request->validate([
            'goal_name' => 'nullable|string|max:100',
            'goal_amount' => 'required|numeric|min:1',
        ]);

        $wallet = $request->user()->wallet;

        if (! $wallet) {
            return redirect()->route('wallet.index')->with('error', 'No wallet found.');
        }

        $wallet->update([
            'asset_savings_goal_name' => $validated['goal_name'] ?: null,
            'asset_savings_goal' => $validated['goal_amount'],
        ]);

        return redirect()->route('wallet.asset-savings')
            ->with('success', 'Asset savings goal saved. Keep saving to reach it!');
    }

    public function depositTargetSavings(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:100',
        ]);

        $result = app(SavingsService::class)->deposit(
            $request->user(), SavingsService::TARGET, (float) $validated['amount']
        );

        if ($result['status'] !== SavingsService::OK) {
            return $this->savingsError($result, SavingsService::TARGET);
        }

        return redirect()->route('wallet.target-savings')
            ->with('success', 'Transferred ₦'.number_format($validated['amount'], 2).' to Target Savings.');

    }

    public function withdrawTargetSavings(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:100',
        ]);

        $result = app(SavingsService::class)->withdraw(
            $request->user(), SavingsService::TARGET, (float) $validated['amount']
        );

        if ($result['status'] !== SavingsService::OK) {
            return $this->savingsError($result, SavingsService::TARGET);
        }

        return redirect()->route('wallet.target-savings')
            ->with('success', 'Withdrew ₦'.number_format($validated['amount'], 2).' from Target Savings.');

    }

    public function depositSafelock(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:100',
            'lock_period' => 'required|integer|min:30',
        ]);

        $result = app(SavingsService::class)->deposit(
            $request->user(), SavingsService::SAFELOCK, (float) $validated['amount'], (int) $validated['lock_period']
        );

        if ($result['status'] !== SavingsService::OK) {
            return $this->savingsError($result, SavingsService::SAFELOCK);
        }

        return redirect()->route('wallet.safelock')
            ->with('success', 'Locked ₦'.number_format($validated['amount'], 2).' in SafeLock for '.$validated['lock_period'].' days.');

    }

    public function withdrawSafelock(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:100',
        ]);

        $result = app(SavingsService::class)->withdraw(
            $request->user(), SavingsService::SAFELOCK, (float) $validated['amount']
        );

        if ($result['status'] !== SavingsService::OK) {
            return $this->savingsError($result, SavingsService::SAFELOCK);
        }

        return redirect()->route('wallet.safelock')
            ->with('success', 'Withdrew ₦'.number_format($validated['amount'], 2).' from SafeLock.');

    }

    public function depositAssetSavings(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:100',
        ]);

        $result = app(SavingsService::class)->deposit(
            $request->user(), SavingsService::ASSET, (float) $validated['amount']
        );

        if ($result['status'] !== SavingsService::OK) {
            return $this->savingsError($result, SavingsService::ASSET);
        }

        return redirect()->route('wallet.asset-savings')
            ->with('success', 'Transferred ₦'.number_format($validated['amount'], 2).' to Asset Savings.');

    }

    public function withdrawAssetSavings(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:100',
        ]);

        $result = app(SavingsService::class)->withdraw(
            $request->user(), SavingsService::ASSET, (float) $validated['amount']
        );

        if ($result['status'] !== SavingsService::OK) {
            return $this->savingsError($result, SavingsService::ASSET);
        }

        return redirect()->route('wallet.asset-savings')
            ->with('success', 'Withdrew ₦'.number_format($validated['amount'], 2).' from Asset Savings.');
    }

    private function savingsError(array $result, string $bucket)
    {
        $message = match ($result['status']) {
            SavingsService::NO_WALLET => 'No wallet found.',
            SavingsService::INSUFFICIENT_AVAILABLE => 'Insufficient available balance.',
            SavingsService::INSUFFICIENT_BUCKET => match ($bucket) {
                SavingsService::TARGET => 'Insufficient Target Savings balance.',
                SavingsService::SAFELOCK => 'Insufficient SafeLock balance.',
                SavingsService::ASSET => 'Insufficient Asset Savings balance.',
            },
            SavingsService::STILL_LOCKED => 'Funds are still locked until '.$result['detail'].'.',
            default => 'Unable to complete the transfer.',
        };

        return redirect()->route('wallet.index')->with('error', $message);
    }
}
