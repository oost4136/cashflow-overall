@extends('layouts.app')

@section('title', 'My Wallet - CashFlow Circle')

@section('content')
<div class="container-fluid px-0 px-md-3">

    {{-- Pending Alerts --}}
    @if($wallet && $fundingRequests->contains(fn ($r) => $r->isPending()))
    <div class="alert alert-warning border-0 shadow-sm mb-3 d-flex align-items-center" style="border-radius: 12px;">
        <i class="fas fa-hourglass-half fa-lg me-3 text-warning"></i>
        <div>
            <strong>Funding Request Pending</strong>
            <small class="d-block text-muted">We received your transfer request. Your wallet will be credited as soon as an admin approves it.</small>
        </div>
    </div>
    @endif

    @if($wallet && $wallet->withdrawalRequests->contains(fn ($r) => $r->isPending()))
    <div class="alert alert-info border-0 shadow-sm mb-3 d-flex align-items-center" style="border-radius: 12px;">
        <i class="fas fa-money-bill-transfer fa-lg me-3 text-info"></i>
        <div>
            <strong>Withdrawal in Progress</strong>
            <small class="d-block text-muted">Your cashout request is being processed. The money will be paid into your bank account shortly.</small>
        </div>
    </div>
    @endif

    {{-- Primary Wallet Card --}}
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 18px; background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #ffffff;">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <span class="text-white-50 small text-uppercase fw-bold" style="letter-spacing: 0.05em;">Available to Spend or Withdraw</span>
                    <h1 class="fw-bold mb-1 mt-1 text-white" style="font-size: 2.5rem;">₦{{ number_format($wallet->available_balance ?? 0, 2) }}</h1>
                </div>
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: rgba(255,255,255,0.1); color: #10b981;">
                    <i class="fas fa-wallet fa-lg"></i>
                </div>
            </div>

            @if(($wallet->locked_balance ?? 0) > 0)
                <div class="p-2 px-3 rounded-3 mb-3 d-inline-flex align-items-center" style="background: rgba(255,255,255,0.08); font-size: 0.85rem;">
                    <i class="fas fa-shield-alt text-warning me-2"></i>
                    <span><strong>₦{{ number_format($wallet->locked_balance, 2) }}</strong> is kept safe in your active Ajo contributions</span>
                </div>
            @endif

            <div class="row g-2 mt-2">
                <div class="col-6">
                    <a href="{{ route('wallet.fund') }}" class="btn btn-success w-100 fw-bold py-3" style="border-radius: 12px; font-size: 1rem;">
                        <i class="fas fa-plus-circle me-1"></i> Add Money
                    </a>
                </div>
                <div class="col-6">
                    <a href="{{ route('wallet.withdraw') }}" class="btn btn-light w-100 fw-bold py-3" style="border-radius: 12px; font-size: 1rem; color: #0f172a;">
                        <i class="fas fa-university me-1"></i> Cashout
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Withdrawal Bank Account Summary --}}
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 44px; height: 44px; background: #e0f2fe; color: #0284c7;">
                        <i class="fas fa-university fa-lg"></i>
                    </div>
                    <div>
                        <strong class="d-block text-dark">Payout Bank Account</strong>
                        @php
                            $defaultBank = auth()->user()->bankAccounts()->where('is_default', true)->first()
                                ?? auth()->user()->bankAccounts()->first();
                        @endphp
                        @if($defaultBank)
                            <span class="text-success fw-semibold">{{ $defaultBank->bank_name }}</span> &middot;
                            <span class="text-muted">{{ $defaultBank->account_number }} ({{ $defaultBank->account_name }})</span>
                        @else
                            <span class="text-danger small"><i class="fas fa-exclamation-circle me-1"></i>No bank account saved yet. Add one to receive your Ajo collection!</span>
                        @endif
                    </div>
                </div>
                <a href="{{ route('wallet.bank-accounts') }}" class="btn btn-outline-primary btn-sm fw-bold px-3 py-2 text-nowrap" style="border-radius: 8px;">
                    <i class="fas fa-cog me-1"></i> {{ $defaultBank ? 'Change Bank' : 'Add Bank' }}
                </a>
            </div>
        </div>
    </div>

    {{-- Admin Only: Specialized Savings Wallets --}}
    @if(auth()->user()->isAdmin())
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="mb-0 text-muted fw-bold"><i class="fas fa-piggy-bank me-2 text-primary"></i>Specialized Savings Buckets (Admin View)</h6>
        </div>
        <div class="card-body p-3">
            <div class="row g-3">
                <div class="col-md-4">
                    <a href="{{ route('wallet.target-savings') }}" class="text-decoration-none">
                        <div class="p-3 rounded-3" style="background: #faf5ff; border: 1px solid #e9d5ff;">
                            <small class="text-muted d-block">Target Savings</small>
                            <h5 class="fw-bold mb-0 text-dark">₦{{ number_format($wallet->target_savings_balance ?? 0, 2) }}</h5>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('wallet.safelock') }}" class="text-decoration-none">
                        <div class="p-3 rounded-3" style="background: #fdf2f8; border: 1px solid #fbcfe8;">
                            <small class="text-muted d-block">SafeLock</small>
                            <h5 class="fw-bold mb-0 text-dark">₦{{ number_format($wallet->safelock_balance ?? 0, 2) }}</h5>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('wallet.asset-savings') }}" class="text-decoration-none">
                        <div class="p-3 rounded-3" style="background: #ecfeff; border: 1px solid #cffafe;">
                            <small class="text-muted d-block">Asset Savings</small>
                            <h5 class="fw-bold mb-0 text-dark">₦{{ number_format($wallet->asset_savings_balance ?? 0, 2) }}</h5>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Transaction Receipts & History --}}
    <div class="card border-0 shadow-sm" style="border-radius: 16px;">
        <div class="card-header bg-white border-0 p-3 p-md-4 pb-0">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0"><i class="fas fa-history text-primary me-2"></i>Money History &amp; Receipts</h5>
                <a href="{{ route('wallet.transactions') }}" class="btn btn-outline-secondary btn-sm" style="border-radius: 8px;">
                    View All <i class="fas fa-chevron-right ms-1"></i>
                </a>
            </div>
        </div>
        <div class="card-body p-3 p-md-4">
            @if($transactions->isEmpty())
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-receipt fa-2x mb-2 text-muted"></i>
                    <p class="mb-0">No wallet transactions recorded yet.</p>
                </div>
            @else
                <div class="list-group list-group-flush">
                    @foreach($transactions->take(8) as $txn)
                        <div class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center">
                                <div class="rounded-circle d-flex align-items-center justify-content-center me-3"
                                     style="width: 40px; height: 40px; background: {{ $txn->type === 'credit' ? '#dcfce7' : '#fee2e2' }}; color: {{ $txn->type === 'credit' ? '#15803d' : '#b91c1c' }};">
                                    <i class="fas fa-{{ $txn->type === 'credit' ? 'arrow-down' : 'arrow-up' }}"></i>
                                </div>
                                <div>
                                    <strong class="d-block text-dark">{{ $txn->description ?? ($txn->type === 'credit' ? 'Money Added' : 'Payment') }}</strong>
                                    <small class="text-muted">{{ $txn->created_at->format('M d, Y h:i A') }}</small>
                                </div>
                            </div>
                            <div class="text-end">
                                <span class="fw-bold d-block {{ $txn->type === 'credit' ? 'text-success' : 'text-danger' }}" style="font-size: 1rem;">
                                    {{ $txn->type === 'credit' ? '+' : '-' }}₦{{ number_format($txn->amount, 2) }}
                                </span>
                                <small class="text-muted">Bal: ₦{{ number_format($txn->balance_after, 2) }}</small>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

</div>
@endsection
