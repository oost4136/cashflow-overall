@extends('layouts.app')

@section('title', 'My Ajo - CashFlow Circle')

@section('content')
<div class="container-fluid px-0 px-md-3">

    {{-- Welcome & Quick Wallet Bar --}}
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; background: #ffffff;">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <span class="text-muted small text-uppercase fw-bold" style="letter-spacing: 0.05em;">Personal Account</span>
                    <h3 class="mb-1 fw-bold">Hello, {{ explode(' ', $user->name)[0] }} 👋</h3>
                    <p class="text-muted mb-0 small">Welcome to your Ajo contribution dashboard.</p>
                </div>
                <div class="d-flex align-items-center justify-content-between justify-content-md-end gap-3 p-3 rounded-3" style="background: var(--bg-body);">
                    <div>
                        <small class="text-muted d-block">Wallet Balance</small>
                        <h4 class="mb-0 fw-bold" style="color: var(--accent);">₦{{ number_format($wallet->available_balance ?? 0, 2) }}</h4>
                        @if(($wallet->locked_balance ?? 0) > 0)
                            <small class="text-muted" style="font-size: 0.75rem;">₦{{ number_format($wallet->locked_balance, 2) }} in active Ajo</small>
                        @endif
                    </div>
                    <a href="{{ route('wallet.fund') }}" class="btn btn-success fw-bold px-3 py-2" style="border-radius: 10px;">
                        <i class="fas fa-plus-circle me-1"></i> Add Money
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- BVN Verification Notice --}}
    @if(!$user->hasVerifiedBvn())
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px; border-left: 5px solid #dc3545; background: #fff5f5;">
        <div class="card-body p-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
            <div class="d-flex align-items-center">
                <i class="fas fa-id-card text-danger fa-2x me-3"></i>
                <div>
                    <strong class="d-block text-dark">Verify your BVN</strong>
                    <small class="text-muted">Please verify your BVN to unlock all features and secure your account.</small>
                </div>
            </div>
            <a href="{{ route('profile.show') }}" class="btn btn-danger btn-sm fw-bold px-3 text-nowrap">
                <i class="fas fa-check-circle me-1"></i> Verify Now
            </a>
        </div>
    </div>
    @endif

    {{-- Bank Account Notice (if not yet added) --}}
    @if(!$hasBankAccount)
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px; border-left: 5px solid #f59e0b; background: #fffbeb;">
        <div class="card-body p-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
            <div class="d-flex align-items-center">
                <i class="fas fa-university text-warning fa-2x me-3"></i>
                <div>
                    <strong class="d-block text-dark">Save your bank account to collect money</strong>
                    <small class="text-muted">When it is your turn to pack the Ajo money, we will send it directly to your bank.</small>
                </div>
            </div>
            <a href="{{ route('wallet.bank-accounts') }}" class="btn btn-warning btn-sm fw-bold px-3 text-nowrap">
                <i class="fas fa-plus me-1"></i> Add Bank Now
            </a>
        </div>
    </div>
    @endif

    {{-- ACTIVE AJO CIRCLES --}}
    @if($myCircles->isEmpty())
        {{-- Empty State --}}
        <div class="card border-0 shadow-sm text-center p-4 p-md-5 mb-4" style="border-radius: 16px;">
            <div class="py-3">
                <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 72px; height: 72px; background: var(--primary-light); color: var(--primary);">
                    <i class="fas fa-users fa-2x"></i>
                </div>
                <h4 class="fw-bold mb-2">You Have No Active Ajo Circle Yet</h4>
                <p class="text-muted mx-auto mb-4" style="max-width: 460px;">
                    Join a trusted group today. Save small-small every day or week, and collect the full lump sum when it is your turn!
                </p>
                <a href="{{ route('circles.index') }}" class="btn btn-primary btn-lg fw-bold px-4" style="border-radius: 12px;">
                    <i class="fas fa-search me-1"></i> Find an Ajo Circle to Join
                </a>
            </div>
        </div>
    @else
        {{-- Circles List --}}
        @foreach($myCircles as $circle)
            @php
                $member = $circle->members->where('user_id', $user->id)->first();
                $slots = $member?->slots_count ?? 1;
                $myDropAmount = $slots * (float) $circle->contribution_amount;
                $isPaid = $paidThisCycle[$circle->id] ?? false;
                $myTurnPosition = $payoutCycle[$circle->id] ?? 1;
                $totalPool = $circle->getTotalContributionPerCycle();
                $totalCycles = $circle->getTotalCycles();
                $roundsLeft = $myTurnPosition - $circle->current_cycle;
            @endphp

            <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; overflow: hidden;">
                {{-- Circle Header --}}
                <div class="card-header bg-white border-0 p-3 p-md-4 pb-0">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div>
                            <span class="badge bg-primary me-1">{{ $circle->getFrequencyLabel() }} Ajo</span>
                            <span class="badge bg-{{ $circle->getStatusBadgeClass() }}">{{ $circle->getStatusLabel() }}</span>
                            @if($slots > 1)
                                <span class="badge bg-warning text-dark">{{ $slots }} Hands</span>
                            @endif
                            <h4 class="fw-bold mt-1 mb-0">{{ $circle->name }}</h4>
                        </div>
                        <a href="{{ route('circles.show', $circle) }}" class="btn btn-outline-secondary btn-sm" style="border-radius: 8px;">
                            View Details <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>

                <div class="card-body p-3 p-md-4">
                    <div class="row g-3">
                        {{-- 1. PAY NOW / PAID CARD --}}
                        <div class="col-lg-6">
                            @if($circle->isActive())
                                @if(!$isPaid)
                                    <div class="tactile-pay-card h-100 d-flex flex-column justify-content-between">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="badge bg-warning text-dark fw-bold px-2 py-1">Round #{{ $circle->current_cycle }} Payment Due</span>
                                                <small class="text-white-50">
                                                    @if($circle->next_cycle_due_at)
                                                        Due: {{ $circle->next_cycle_due_at->format('M d, h:i A') }}
                                                    @endif
                                                </small>
                                            </div>
                                            <small class="text-white-50 d-block">Your Contribution ({{ $slots }} Hand{{ $slots > 1 ? 's' : '' }})</small>
                                            <h2 class="fw-bold text-white mb-3">₦{{ number_format($myDropAmount, 2) }}</h2>
                                        </div>

                                        @if(($wallet->available_balance ?? 0) >= $myDropAmount)
                                            <form method="POST" action="{{ route('circles.pay', $circle) }}" class="mt-2">
                                                @csrf
                                                <input type="hidden" name="source" value="wallet">
                                                <button type="submit" class="btn btn-pay-big w-100" onclick="return confirm('Pay ₦{{ number_format($myDropAmount, 2) }} for Round {{ $circle->current_cycle }} from your wallet balance?')">
                                                    <i class="fas fa-check-circle me-2"></i> PAY ₦{{ number_format($myDropAmount, 2) }} NOW
                                                </button>
                                            </form>
                                        @else
                                            <div>
                                                <div class="alert alert-warning py-2 mb-2 text-dark small" style="border-radius: 10px;">
                                                    <i class="fas fa-exclamation-triangle me-1"></i> Low balance: ₦{{ number_format($wallet->available_balance ?? 0, 2) }}. Add ₦{{ number_format($myDropAmount - ($wallet->available_balance ?? 0), 2) }} more.
                                                </div>
                                                <a href="{{ route('wallet.fund') }}" class="btn btn-warning w-100 fw-bold py-2" style="border-radius: 10px;">
                                                    <i class="fas fa-plus-circle me-1"></i> Add Money to Pay
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <div class="card h-100 border-0 p-4 text-center d-flex flex-column justify-content-center align-items-center" style="border-radius: 16px; background: #ecfdf5; border: 2px solid #10b981 !important;">
                                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 56px; height: 56px; background: #10b981; color: #ffffff;">
                                            <i class="fas fa-check fa-2x"></i>
                                        </div>
                                        <h5 class="fw-bold text-success mb-1">Paid for Round #{{ $circle->current_cycle }}!</h5>
                                        <p class="text-muted small mb-0">Your contribution of ₦{{ number_format($myDropAmount, 2) }} was recorded safely in escrow.</p>
                                    </div>
                                @endif
                            @elseif($circle->status === 'pending')
                                <div class="card h-100 border-0 p-4 text-center d-flex flex-column justify-content-center align-items-center" style="border-radius: 16px; background: #eff6ff; border: 2px dashed #93c5fd !important;">
                                    <i class="fas fa-hourglass-start fa-2x text-primary mb-2"></i>
                                    <h5 class="fw-bold text-primary mb-1">Waiting for Circle to Fill</h5>
                                    <p class="text-muted small mb-0">
                                        {{ $circle->getSlotsUsed() }} of {{ $circle->max_members }} slots taken. The circle will start once full.
                                    </p>
                                </div>
                            @else
                                <div class="card h-100 border-0 p-4 text-center d-flex flex-column justify-content-center align-items-center" style="border-radius: 16px; background: #f8fafc;">
                                    <i class="fas fa-flag-checkered fa-2x text-muted mb-2"></i>
                                    <h5 class="fw-bold text-muted mb-1">Circle Completed</h5>
                                    <p class="text-muted small mb-0">All rounds in this rotation have finished successfully.</p>
                                </div>
                            @endif
                        </div>

                        {{-- 2. MY TURN TO COLLECT CARD --}}
                        <div class="col-lg-6">
                            <div class="card h-100 border-0 p-3 p-md-4 d-flex flex-column justify-content-between" style="border-radius: 16px; background: #f0fdf4; border: 1px solid #bbf7d0;">
                                <div>
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <span class="badge bg-success text-white px-2 py-1">Collection Turn</span>
                                        <span class="text-muted small">Position #{{ $myTurnPosition }} of {{ $circle->max_members }}</span>
                                    </div>
                                    <small class="text-muted d-block">When it's your turn, you collect:</small>
                                    <h2 class="fw-bold text-success mb-2">₦{{ number_format($totalPool, 2) }}</h2>

                                    <div class="p-2 rounded-3 mb-2" style="background: #ffffff;">
                                        @if($circle->isActive())
                                            @if($roundsLeft > 0)
                                                <div class="d-flex align-items-center text-primary">
                                                    <i class="fas fa-clock me-2"></i>
                                                    <strong class="small">{{ $roundsLeft }} round{{ $roundsLeft > 1 ? 's' : '' }} left before your collection!</strong>
                                                </div>
                                            @elseif($roundsLeft === 0)
                                                <div class="d-flex align-items-center text-success">
                                                    <i class="fas fa-gift me-2 fa-lg"></i>
                                                    <strong class="small">🎉 THIS IS YOUR TURN TO COLLECT! 🎉</strong>
                                                </div>
                                            @else
                                                <div class="d-flex align-items-center text-muted">
                                                    <i class="fas fa-check-circle me-2 text-success"></i>
                                                    <span class="small">You collected on Round #{{ $myTurnPosition }}. Keep paying to help other members collect!</span>
                                                </div>
                                            @endif
                                        @else
                                            <span class="text-muted small">Round #{{ $myTurnPosition }} in the payout sequence</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="pt-2" style="border-top: 1px dashed #cbd5e1;">
                                    <small class="text-muted d-flex justify-content-between">
                                        <span>Contribution per round:</span>
                                        <strong>₦{{ number_format($circle->contribution_amount, 2) }}</strong>
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 3. THE DIGITAL AJO CARD (STAMP GRID) --}}
                    <div class="mt-4 pt-3" style="border-top: 1px solid var(--border);">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong class="text-dark"><i class="fas fa-th me-2 text-primary"></i>My Digital Ajo Card (Round Tracker)</strong>
                            <small class="text-muted">Round {{ $circle->current_cycle }} of {{ $totalCycles }}</small>
                        </div>
                        <small class="text-muted d-block mb-3">Green checkmark means paid. Watch your progress grow every round!</small>

                        <div class="ajo-stamp-grid">
                            @for($i = 1; $i <= $totalCycles; $i++)
                                @php
                                    $isPast = $i < $circle->current_cycle;
                                    $isCurrent = $i == $circle->current_cycle;
                                    $isMyTurn = $i == $myTurnPosition;

                                    $stampClass = '';
                                    if ($isPast) {
                                        $stampClass = 'paid';
                                    } elseif ($isCurrent) {
                                        $stampClass = $isPaid ? 'paid' : 'current';
                                    } elseif ($isMyTurn) {
                                        $stampClass = 'my-turn';
                                    }
                                @endphp

                                <div class="ajo-stamp-item {{ $stampClass }}" title="Round {{ $i }}">
                                    @if($isPast || ($isCurrent && $isPaid))
                                        <i class="fas fa-check-circle mb-1"></i>
                                        <span>R{{ $i }}</span>
                                    @elseif($isCurrent && !$isPaid)
                                        <i class="fas fa-hand-holding-usd mb-1 text-warning"></i>
                                        <span>Pay R{{ $i }}</span>
                                    @elseif($isMyTurn)
                                        <i class="fas fa-gift mb-1 text-primary"></i>
                                        <span>My Turn</span>
                                    @else
                                        <span class="text-muted">R{{ $i }}</span>
                                    @endif
                                </div>
                            @endfor
                        </div>
                    </div>

                </div>
            </div>
        @endforeach
    @endif

    {{-- RECENT RECEIPTS & ACTIVITY --}}
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
        <div class="card-header bg-white border-0 p-3 p-md-4 pb-0">
            <h5 class="fw-bold mb-0"><i class="fas fa-receipt text-primary me-2"></i>Recent Payments &amp; Receipts</h5>
        </div>
        <div class="card-body p-3 p-md-4">
            @if($recentContributions->isEmpty() && $recentPayouts->isEmpty())
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-history fa-2x mb-2 text-muted"></i>
                    <p class="mb-0">No payment receipts yet. When you pay or collect money, your receipts will show here.</p>
                </div>
            @else
                <div class="list-group list-group-flush">
                    @foreach($recentContributions->take(4) as $entry)
                        <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <strong class="d-block text-dark">{{ $entry->description }}</strong>
                                <small class="text-muted">{{ $entry->created_at->format('M d, Y h:i A') }}</small>
                            </div>
                            <span class="badge bg-danger px-3 py-2 fw-bold" style="font-size: 0.85rem;">
                                -₦{{ number_format($entry->amount, 2) }}
                            </span>
                        </div>
                    @endforeach
                    @foreach($recentPayouts->take(3) as $entry)
                        <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <strong class="d-block text-dark"><i class="fas fa-gift text-success me-1"></i> {{ $entry->description }}</strong>
                                <small class="text-muted">{{ $entry->created_at->format('M d, Y h:i A') }}</small>
                            </div>
                            <span class="badge bg-success px-3 py-2 fw-bold" style="font-size: 0.85rem;">
                                +₦{{ number_format($entry->amount, 2) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

</div>
@endsection
