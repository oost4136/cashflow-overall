@extends('layouts.app')

@section('title', 'SafeLock - CashFlow Circle')

@section('content')
<a href="{{ route('wallet.index') }}" class="btn btn-outline-secondary btn-sm mb-3">&larr; Back to Wallet</a>

<h4 class="mb-4">SafeLock</h4>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4 text-center">
                <i class="fas fa-lock fa-3x mb-3" style="color: #ec4899;"></i>
                <h5 class="text-muted">Locked Balance</h5>
                <h2 class="fw-bold" style="color: #ec4899;">₦{{ number_format($wallet->safelock_balance ?? 0, 2) }}</h2>
                @if($wallet->safelock_locked_until)
                    <small class="text-muted">Locked until {{ $wallet->safelock_locked_until->format('M d, Y') }}</small>
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4 text-center">
                <i class="fas fa-wallet fa-3x mb-3" style="color: #2563eb;"></i>
                <h5 class="text-muted">Available Balance</h5>
                <h2 class="fw-bold" style="color: #2563eb;">₦{{ number_format($wallet->available_balance ?? 0, 2) }}</h2>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mt-2">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3">Lock Funds</h5>
                <form method="POST" action="{{ route('wallet.safelock.deposit') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Amount (₦)</label>
                        <input type="number" name="amount" class="form-control" min="100" step="100" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lock Period (days)</label>
                        <select name="lock_period" class="form-select" required>
                            <option value="30">30 days</option>
                            <option value="60">60 days</option>
                            <option value="90">90 days</option>
                            <option value="180">180 days</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Lock Funds</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3">Withdraw to Available Balance</h5>
                <form method="POST" action="{{ route('wallet.safelock.withdraw') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Amount (₦)</label>
                        <input type="number" name="amount" class="form-control" min="100" step="100" required>
                    </div>
                    <button type="submit" class="btn btn-warning w-100">Withdraw</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
