@extends('layouts.app')

@section('title', $user->name . ' - Admin')

@section('content')
<a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm mb-3">&larr; Back to Users</a>
<a href="{{ route('admin.users.edit', $user) }}" class="btn btn-outline-warning btn-sm mb-3 float-end">
    <i class="fas fa-edit"></i> Edit User
</a>

<h4 class="mb-4">{{ $user->name }}</h4>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3">User Info</h5>
                <table class="table table-borderless mb-0">
                    <tr><td class="text-muted">Username</td><td>{{ $user->username }}</td></tr>
                    <tr><td class="text-muted">Email</td><td>{{ $user->email ?? '-' }}</td></tr>
                    <tr><td class="text-muted">Phone</td><td>{{ $user->phone ?? '-' }}</td></tr>
                    <tr><td class="text-muted">Role</td><td><span class="badge bg-{{ $user->isAdmin() ? 'primary' : 'secondary' }}">{{ ucfirst($user->role) }}</span></td></tr>
                    <tr><td class="text-muted">Joined</td><td>{{ $user->created_at->format('M d, Y') }}</td></tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3">Wallet</h5>
                @if($wallet)
                <table class="table table-borderless mb-0">
                    <tr><td class="text-muted">Available</td><td>₦{{ number_format($wallet->available_balance, 2) }}</td></tr>
                    <tr><td class="text-muted">Locked</td><td>₦{{ number_format($wallet->locked_balance, 2) }}</td></tr>
                    <tr><td class="text-muted">Target Savings</td><td>₦{{ number_format($wallet->target_savings_balance, 2) }}</td></tr>
                    <tr><td class="text-muted">SafeLock</td><td>₦{{ number_format($wallet->safelock_balance, 2) }}</td></tr>
                    <tr><td class="text-muted">Asset Savings</td><td>₦{{ number_format($wallet->asset_savings_balance, 2) }}</td></tr>
                </table>
                @else
                    <p class="text-muted">No wallet found.</p>
                @endif

                <hr>
                <h6 class="mb-3">Manually Fund Wallet</h6>
                <form method="POST" action="{{ route('admin.users.fund', $user) }}">
                    @csrf
                    <div class="mb-2">
                        <input type="number" step="0.01" min="1" name="amount" class="form-control @error('amount') is-invalid @enderror"
                               placeholder="Amount (₦)" required>
                        @error('amount')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-2">
                        <input type="text" name="note" class="form-control" placeholder="Note (optional)" maxlength="255">
                    </div>
                    <button type="submit" class="btn btn-success w-100">
                        <i class="fas fa-hand-holding-usd"></i> Credit Wallet
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mt-2">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="mb-0">Circle Memberships</h5>
            </div>
            <div class="card-body">
                @forelse($circles as $circle)
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>{{ $circle->name }}</span>
                        <span class="badge bg-{{ $circle->pivot->status === 'active' ? 'success' : 'secondary' }}">
                            {{ ucfirst($circle->pivot->status) }}
                        </span>
                    </div>
                @empty
                    <p class="text-muted text-center">Not in any circles.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="mb-0">Recent Transactions</h5>
            </div>
            <div class="card-body">
                @forelse($recentTransactions as $txn)
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <small class="text-muted">{{ $txn->created_at->format('M d') }}</small>
                            <span>{{ $txn->description }}</span>
                        </div>
                        <span class="{{ $txn->type === 'credit' ? 'text-success' : 'text-danger' }}">
                            {{ $txn->type === 'credit' ? '+' : '-' }}₦{{ number_format($txn->amount, 2) }}
                        </span>
                    </div>
                @empty
                    <p class="text-muted text-center">No transactions.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
