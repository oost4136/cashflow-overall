@extends('layouts.app')

@section('title', 'Target Savings - CashFlow Circle')

@section('content')
<a href="{{ route('wallet.index') }}" class="btn btn-outline-secondary btn-sm mb-3">&larr; Back to Wallet</a>

<h4 class="mb-4">Target Savings</h4>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4 text-center">
                <i class="fas fa-bullseye fa-3x mb-3" style="color: #8b5cf6;"></i>
                <h5 class="text-muted">Current Balance</h5>
                <h2 class="fw-bold" style="color: #8b5cf6;">₦{{ number_format($wallet->target_savings_balance ?? 0, 2) }}</h2>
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

@php $targetGoal = $wallet ? $wallet->getGoalProgress('target') : null; @endphp
@if($targetGoal)
<div class="card border-0 shadow-sm mt-4" style="border-radius: 12px;">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">
                <i class="fas fa-bullseye me-2" style="color: #8b5cf6;"></i>
                {{ $targetGoal['name'] }}
            </h5>
            <span class="badge bg-{{ $targetGoal['complete'] ? 'success' : 'info' }}">
                {{ $targetGoal['complete'] ? 'Goal Reached!' : number_format($targetGoal['percent'], 0) . '% complete' }}
            </span>
        </div>
        <div class="progress mb-2" style="height: 10px;">
            <div class="progress-bar {{ $targetGoal['complete'] ? 'bg-success' : '' }}" role="progressbar"
                 style="width: {{ $targetGoal['percent'] }}%;"
                 aria-valuenow="{{ $targetGoal['percent'] }}" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
        <div class="d-flex justify-content-between text-muted small">
            <span>Saved: <strong>₦{{ number_format($targetGoal['saved'], 2) }}</strong></span>
            <span>Goal: <strong>₦{{ number_format($targetGoal['goal'], 2) }}</strong></span>
            @if(!$targetGoal['complete'])
                <span class="text-warning"><strong>₦{{ number_format($targetGoal['remaining'], 2) }}</strong> to go</span>
            @endif
        </div>
    </div>
</div>
@endif

<div class="row g-4 mt-2">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3">Deposit to Target Savings</h5>
                <form method="POST" action="{{ route('wallet.target-savings.deposit') }}">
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
                <form method="POST" action="{{ route('wallet.target-savings.withdraw') }}">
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
        <h5 class="mb-3"><i class="fas fa-bullseye me-2" style="color: #8b5cf6;"></i> Set Target Savings Goal</h5>
        <form method="POST" action="{{ route('wallet.target-savings.goal') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Goal Name (optional)</label>
                    <input type="text" name="goal_name" class="form-control" placeholder="e.g. Vacation fund"
                           value="{{ $wallet->target_savings_goal_name ?? '' }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Target Amount (₦)</label>
                    <input type="number" name="goal_amount" class="form-control" min="1" step="100" required
                           value="{{ $wallet->target_savings_goal ?? '' }}">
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
