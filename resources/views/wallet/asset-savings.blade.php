@extends('layouts.app')

@section('title', 'Asset Savings - CashFlow Circle')

@section('content')
<a href="{{ route('wallet.index') }}" class="btn btn-outline-secondary btn-sm mb-3">&larr; Back to Wallet</a>

<h4 class="mb-4">Asset Savings</h4>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4 text-center">
                <i class="fas fa-car fa-3x mb-3" style="color: #06b6d4;"></i>
                <h5 class="text-muted">Asset Savings Balance</h5>
                <h2 class="fw-bold" style="color: #06b6d4;">₦{{ number_format($wallet->asset_savings_balance ?? 0, 2) }}</h2>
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

@php $assetGoal = $wallet ? $wallet->getGoalProgress('asset') : null; @endphp
@if($assetGoal)
<div class="card border-0 shadow-sm mt-4" style="border-radius: 12px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">
                <i class="fas fa-bullseye me-2" style="color: #06b6d4;"></i>
                {{ $assetGoal['name'] }}
            </h5>
            <span class="badge bg-{{ $assetGoal['complete'] ? 'success' : 'info' }}">
                {{ $assetGoal['complete'] ? 'Goal Reached!' : number_format($assetGoal['percent'], 0) . '% complete' }}
            </span>
        </div>
        <div class="progress mb-2" style="height: 10px;">
            <div class="progress-bar {{ $assetGoal['complete'] ? 'bg-success' : '' }}" role="progressbar"
                 style="width: {{ $assetGoal['percent'] }}%;"
                 aria-valuenow="{{ $assetGoal['percent'] }}" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
        <div class="d-flex justify-content-between text-muted small">
            <span>Saved: <strong>₦{{ number_format($assetGoal['saved'], 2) }}</strong></span>
            <span>Goal: <strong>₦{{ number_format($assetGoal['goal'], 2) }}</strong></span>
            @if(!$assetGoal['complete'])
                <span class="text-warning"><strong>₦{{ number_format($assetGoal['remaining'], 2) }}</strong> to go</span>
            @endif
        </div>
    </div>
</div>
@endif

<div class="row g-4 mt-2">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3">Deposit to Asset Savings</h5>
                <form method="POST" action="{{ route('wallet.asset-savings.deposit') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Amount (₦)</label>
                        <input type="number" name="amount" class="form-control" min="100" step="100" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Deposit</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3">Withdraw to Available Balance</h5>
                <form method="POST" action="{{ route('wallet.asset-savings.withdraw') }}">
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

<div class="card border-0 shadow-sm mt-4" style="border-radius: 12px;">
    <div class="card-body p-4">
        <h5 class="mb-3"><i class="fas fa-bullseye me-2" style="color: #06b6d4;"></i> Set Asset Savings Goal</h5>
        <form method="POST" action="{{ route('wallet.asset-savings.goal') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Goal Name (optional)</label>
                    <input type="text" name="goal_name" class="form-control" placeholder="e.g. Buy a car"
                           value="{{ $wallet->asset_savings_goal_name ?? '' }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Target Amount (₦)</label>
                    <input type="number" name="goal_amount" class="form-control" min="1" step="100" required
                           value="{{ $wallet->asset_savings_goal ?? '' }}">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-info w-100">
                        <i class="fas fa-save me-1"></i> Save Goal
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
