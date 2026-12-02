<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BankAccountResource;
use App\Models\BankAccount;
use Illuminate\Http\Request;

class BankAccountController extends Controller
{
    public function index(Request $request)
    {
        return BankAccountResource::collection(
            $request->user()->bankAccounts()->get()
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:100'],
            'account_name' => ['required', 'string', 'max:150'],
            'account_number' => ['required', 'digits_between:10,12'],
        ]);

        $user = $request->user();

        if ($user->bankAccounts()->count() === 0) {
            $validated['is_default'] = true;
        }

        $bankAccount = $user->bankAccounts()->create($validated);

        return response()->json([
            'message' => 'Bank account added successfully.',
            'bank_account' => new BankAccountResource($bankAccount),
        ], 201);
    }

    public function destroy(Request $request, BankAccount $bankAccount)
    {
        if ((int) $bankAccount->user_id !== (int) $request->user()->id) {
            return response()->json(['message' => 'You cannot delete this bank account.'], 403);
        }

        if ($bankAccount->is_default) {
            $next = $request->user()->bankAccounts()
                ->where('id', '!=', $bankAccount->id)
                ->first();

            $next?->update(['is_default' => true]);
        }

        $bankAccount->delete();

        return response()->json(['message' => 'Bank account removed.']);
    }

    public function setDefault(Request $request, BankAccount $bankAccount)
    {
        if ((int) $bankAccount->user_id !== (int) $request->user()->id) {
            return response()->json(['message' => 'You cannot update this bank account.'], 403);
        }

        $request->user()->bankAccounts()->update(['is_default' => false]);
        $bankAccount->update(['is_default' => true]);

        return response()->json([
            'message' => 'Default bank account updated.',
            'bank_account' => new BankAccountResource($bankAccount->refresh()),
        ]);
    }
}
