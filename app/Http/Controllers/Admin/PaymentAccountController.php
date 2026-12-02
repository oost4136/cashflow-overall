<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\PaymentAccount;
use Illuminate\Http\Request;

class PaymentAccountController extends Controller
{
    public function index()
    {
        $paymentAccounts = PaymentAccount::orderByDesc('is_active')->orderBy('bank_name')->get();

        return view('admin.payment-accounts.index', compact('paymentAccounts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'bank_name' => 'required|string|max:100',
            'account_name' => 'required|string|max:255',
            'account_number' => 'required|string|max:50',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        PaymentAccount::create($validated);

        Activity::log('payment_account_created', 'Added payment account '.$validated['account_number'].' ('.$validated['bank_name'].')');

        return redirect()->route('admin.payment-accounts.index')
            ->with('success', 'Payment account added.');
    }

    public function update(Request $request, PaymentAccount $paymentAccount)
    {
        $validated = $request->validate([
            'bank_name' => 'required|string|max:100',
            'account_name' => 'required|string|max:255',
            'account_number' => 'required|string|max:50',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $paymentAccount->update($validated);

        Activity::log('payment_account_updated', 'Updated payment account '.$paymentAccount->account_number);

        return redirect()->route('admin.payment-accounts.index')
            ->with('success', 'Payment account updated.');
    }

    public function toggle(PaymentAccount $paymentAccount)
    {
        $paymentAccount->update(['is_active' => ! $paymentAccount->is_active]);

        Activity::log(
            'payment_account_'.($paymentAccount->is_active ? 'activated' : 'deactivated'),
            ucfirst($paymentAccount->bank_name).' account '.$paymentAccount->account_number.' '.($paymentAccount->is_active ? 'activated' : 'deactivated')
        );

        return redirect()->route('admin.payment-accounts.index')
            ->with('success', 'Payment account '.($paymentAccount->is_active ? 'activated' : 'deactivated').'.');
    }

    public function destroy(PaymentAccount $paymentAccount)
    {
        $paymentAccount->delete();

        Activity::log('payment_account_deleted', 'Deleted payment account '.$paymentAccount->account_number);

        return redirect()->route('admin.payment-accounts.index')
            ->with('success', 'Payment account deleted.');
    }
}
