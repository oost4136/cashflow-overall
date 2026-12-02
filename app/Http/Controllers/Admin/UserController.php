<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\CircleMember;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    public function show(User $user)
    {
        $wallet = $user->wallet;
        $circles = $user->circles()->with('members')->get();
        $recentTransactions = $wallet
            ? $wallet->transactions()->orderByDesc('created_at')->take(10)->get()
            : collect();

        return view('admin.users.show', compact('user', 'wallet', 'circles', 'recentTransactions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|min:3|max:50|regex:/^[a-zA-Z0-9._]+$/|unique:users',
            'email' => 'nullable|email|unique:users',
            'phone' => 'nullable|string|max:20|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,member',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $user = User::create($validated);
        Wallet::create(['user_id' => $user->id]);

        return redirect()->route('admin.users.index')
            ->with('success', 'User created successfully.');
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9._]+$/', Rule::unique('users')->ignore($user->id)],
            'email' => ['nullable', 'email', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users')->ignore($user->id)],
            'role' => 'required|in:admin,member',
            'password' => 'nullable|string|min:8',
        ]);

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('admin.users.show', $user)
            ->with('success', 'User updated successfully.');
    }

    public function fundWallet(Request $request, User $user)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:1',
            'note' => 'nullable|string|max:255',
        ]);

        $wallet = $user->wallet ?? Wallet::create(['user_id' => $user->id]);

        $balanceBefore = (float) $wallet->available_balance;
        $wallet->credit((float) $validated['amount']);

        Transaction::create([
            'wallet_id' => $wallet->id,
            'type' => Transaction::TYPE_CREDIT,
            'amount' => $validated['amount'],
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceBefore + (float) $validated['amount'],
            'reference' => 'ADM-'.Transaction::generateReference(),
            'description' => $validated['note'] ?? 'Manual credit by admin',
        ]);

        Activity::log(
            'wallet_manually_funded',
            "Manually funded {$user->name}'s wallet with ₦".number_format((float) $validated['amount'], 2)
        );

        return redirect()->route('admin.users.show', $user)
            ->with('success', 'Wallet funded with ₦'.number_format((float) $validated['amount'], 2).'.');
    }

    public function searchJson(Request $request)
    {
        $query = $request->input('q', '');
        $users = User::where('name', 'like', "%{$query}%")
            ->orWhere('username', 'like', "%{$query}%")
            ->orWhere('email', 'like', "%{$query}%")
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'username', 'email']);

        return response()->json($users);
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return redirect()->back()->with('error', 'You cannot delete your own account.');
        }

        $hasActiveMembership = CircleMember::where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();

        if ($hasActiveMembership) {
            return redirect()->back()->with('error', 'Cannot delete user with active circle memberships. Remove them from circles first.');
        }

        $user->wallet?->forceDelete();
        $user->forceDelete();

        return redirect()->route('admin.users.index')
            ->with('success', 'User deleted successfully.');
    }
}
