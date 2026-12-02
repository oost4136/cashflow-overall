@extends('layouts.app')

@section('title', 'Review & Join - ' . $circle->name)

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="mb-3">
            <a href="{{ route('circles.index') }}" class="text-decoration-none">
                <i class="fas fa-arrow-left me-1"></i> Back to Find a Circle
            </a>
        </div>

        <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <h4 style="color: var(--primary);">{{ $circle->name }}</h4>
                    <span class="badge bg-{{ $circle->getStatusBadgeClass() }} mb-2">
                        {{ $circle->getStatusLabel() }}
                    </span>
                    @if($circle->description)
                        <p class="text-muted">{{ $circle->description }}</p>
                    @endif
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="card border p-3 text-center" style="border-radius: 10px;">
                            <h5 class="mb-0" style="color: var(--primary);">₦{{ number_format($circle->contribution_amount, 2) }}</h5>
                            <small class="text-muted">What I Pay Each Round</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border p-3 text-center" style="border-radius: 10px;">
                            <h5 class="mb-0" style="color: var(--accent);">{{ $circle->getFrequencyLabel() }}</h5>
                            <small class="text-muted">How Often I Pay</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border p-3 text-center" style="border-radius: 10px;">
                            <h5 class="mb-0">{{ $totalMembers }}/{{ $circle->max_members }}</h5>
                            <small class="text-muted">Members Joined</small>
                        </div>
                    </div>
                </div>

                @if($circle->start_date || $circle->end_date)
                <div class="row g-3 mb-4">
                    @if($circle->start_date)
                    <div class="col-md-6">
                        <div class="p-3 rounded" style="background: #eff6ff;">
                            <small class="text-muted"><i class="fas fa-calendar-alt me-1"></i> Start Date</small>
                            <div class="fw-semibold">{{ $circle->start_date->format('M d, Y') }}</div>
                        </div>
                    </div>
                    @endif
                    @if($circle->end_date)
                    <div class="col-md-6">
                        <div class="p-3 rounded" style="background: #fef2f2;">
                            <small class="text-muted"><i class="fas fa-calendar-check me-1"></i> End Date</small>
                            <div class="fw-semibold">{{ $circle->end_date->format('M d, Y') }}</div>
                        </div>
                    </div>
                    @elseif($estimatedEndDate)
                    <div class="col-md-6">
                        <div class="p-3 rounded" style="background: #fef2f2;">
                            <small class="text-muted"><i class="fas fa-calendar-check me-1"></i> Projected End Date</small>
                            <div class="fw-semibold">{{ $estimatedEndDate }}</div>
                        </div>
                    </div>
                    @endif
                </div>
                @endif

                <div class="card border-0 mb-4" style="border-radius: 10px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <div class="card-body p-4 text-white">
                        <h5 class="mb-3"><i class="fas fa-hand-holding-usd me-2"></i>What You Get</h5>
                        <div class="row g-3">
                            <div class="col-md-4 text-center">
                                <div style="font-size: 0.8rem; opacity: 0.85;">You Will Collect</div>
                                <div style="font-size: 1.5rem; font-weight: 700;">₦{{ number_format($estimatedPayoutAmount, 2) }}</div>
                                <small style="opacity: 0.75;">After our small fee</small>
                            </div>
                            <div class="col-md-4 text-center">
                                <div style="font-size: 0.8rem; opacity: 0.85;">Your Collection Day</div>
                                <div style="font-size: 1.1rem; font-weight: 600;">{{ $estimatedPayoutDate ?? 'TBD' }}</div>
                                <small style="opacity: 0.75;">Position #{{ $nextOrder }} of {{ $totalPositions }} — later positions collect first</small>
                            </div>
                            <div class="col-md-4 text-center">
                                <div style="font-size: 0.8rem; opacity: 0.85;">Circle Ends</div>
                                <div style="font-size: 1.1rem; font-weight: 600;">{{ $estimatedEndDate ?? 'TBD' }}</div>
                                <small style="opacity: 0.75;">When everyone has collected</small>
                            </div>
                        </div>
                        @if($accumulationCycles)
                        <hr class="my-3" style="border-color: rgba(255,255,255,0.2);">
                        <div class="text-center">
                            <small style="opacity: 0.85;">
                                <i class="fas fa-layer-group me-1"></i>
                                The money pool grows by <strong>₦{{ number_format($circle->contribution_amount * $circle->max_members, 2) }}</strong> each round. After <strong>{{ $accumulationCycles }}</strong> rounds you collect <strong>₦{{ number_format($accumulatedPool, 2) }}</strong> at once.
                            </small>
                        </div>
                        @endif
                    </div>
                </div>

                <hr>

                <h5 class="mb-3"><i class="fas fa-book me-2"></i>How It Works - Plain and Simple</h5>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="card border h-100" style="border-radius: 10px;">
                            <div class="card-body">
                                <h6 class="mb-2"><i class="fas fa-coins text-primary me-1"></i>What you pay</h6>
                                <p class="text-muted mb-0">
                                    <strong>₦{{ number_format($circle->contribution_amount, 2) }}</strong> every
                                    {{ strtolower($circle->getFrequencyLabel()) }}.
                                    Your money is kept safe until the round ends.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border h-100" style="border-radius: 10px;">
                            <div class="card-body">
                                <h6 class="mb-2"><i class="fas fa-hand-holding-usd text-success me-1"></i>What you collect</h6>
                                <p class="text-muted mb-0">
                                    The whole pool (₦{{ number_format($estimatedPayoutAmount, 2) }}) when it is your turn.
                                    @if($circle->commission_type === 'flat')
                                        We keep a small flat fee of ₦{{ number_format((float) $circle->commission_amount, 2) }}.
                                    @elseif($circle->commission_type === 'rate' && $circle->commission_rate > 0)
                                        We keep a small fee of {{ number_format($circle->commission_rate * 100, 1) }}%.
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border h-100" style="border-radius: 10px;">
                            <div class="card-body">
                                <h6 class="mb-2"><i class="fas fa-exclamation-triangle text-warning me-1"></i>If you miss a payment</h6>
                                <p class="text-muted mb-0">
                                    @if($circle->penalty_type === 'none')
                                        No penalty is charged for missed payments.
                                    @elseif($circle->penalty_type === 'flat')
                                        A flat penalty of ₦{{ number_format((float) $circle->penalty_amount, 2) }}
                                        is taken from your wallet.
                                    @else
                                        A small penalty of {{ number_format($circle->penalty_rate * 100, 1) }}%
                                        (₦{{ number_format($circle->contribution_amount * $circle->penalty_rate, 2) }})
                                        is taken from your wallet.
                                    @endif
                                    Missing 3 times in a row removes you from the circle.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="alert alert-light border text-center p-3 mb-0">
                    <form method="POST" action="{{ route('circles.join', $circle) }}">
                        @csrf
                        <p class="mb-2 fw-semibold">By joining, you agree to drop ₦{{ number_format($circle->contribution_amount, 2) }} every {{ strtolower($circle->getFrequencyLabel()) }} per hand.</p>
                        <div class="mb-3" style="max-width: 240px; margin: 0 auto;">
                            <label class="form-label small fw-bold text-dark">How many hands do you want to join with?</label>
                            <input type="number" name="slots_count" value="1" min="1" max="{{ max(1, $slotsRemaining) }}" class="form-control text-center fw-bold fs-5" required>
                            <small class="text-muted d-block mt-1">{{ $slotsRemaining }} hand(s) open. Holding 2 hands means you collect twice!</small>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg fw-bold px-4" style="border-radius: 12px;">
                            <i class="fas fa-check-circle me-1"></i> Join This Ajo Circle
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
