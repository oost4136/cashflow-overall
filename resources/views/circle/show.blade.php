@extends('layouts.app')

@section('title', $circle->name . ' - CashFlow Circle')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">{{ $circle->name }}</h4>
        <span class="badge bg-{{ $circle->getStatusBadgeClass() }}">
            {{ $circle->getStatusLabel() }}
        </span>
        <span class="badge bg-info">{{ $circle->getFrequencyLabel() }}</span>
    </div>
    <div class="btn-group">
        <a href="{{ route('circles.visual-calendar', $circle) }}" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-calendar-alt"></i> Calendar
        </a>
        <a href="{{ route('circles.rules', $circle) }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-info-circle"></i> Ajo Rules
        </a>
        <a href="{{ $supportWhatsappUrl }}" target="_blank" class="btn btn-outline-success btn-sm">
            <i class="fab fa-whatsapp"></i> Help
        </a>
        @if($circle->isActive())
        <form method="POST" action="{{ route('circles.leave', $circle) }}" onsubmit="return confirm('Are you sure you want to leave this circle?');" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-outline-danger btn-sm">
                <i class="fas fa-sign-out-alt"></i> Leave
            </button>
        </form>
        @endif
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm p-3 text-center" style="border-radius: 12px;">
            <h3 style="color: var(--primary);" class="mb-0">₦{{ number_format($circle->contribution_amount, 2) }}</h3>
            <small class="text-muted">Per Hand, Each Round</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm p-3 text-center" style="border-radius: 12px;">
            <h3 style="color: var(--accent);" class="mb-0">₦{{ number_format($circle->getTotalContributionPerCycle(), 2) }}</h3>
            <small class="text-muted">Total Collection Pool</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm p-3 text-center" style="border-radius: 12px;">
            <h3 class="mb-0">{{ $circle->current_cycle }}/{{ $totalCycles }}</h3>
            <small class="text-muted">Current Round</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm p-3 text-center" style="border-radius: 12px;">
            <h3 class="mb-0">{{ $nextPayoutDate ?? 'N/A' }}</h3>
            <small class="text-muted">Next Collection Date</small>
        </div>
    </div>
</div>

@if($myMembership)
<div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
    <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <i class="fas fa-user-clock text-primary fa-2x me-3"></i>
                <div>
                    <h5 class="mb-0">My Turn: Position {{ $myMembership->getPositionRangeLabel() }} of {{ $circle->max_members }}</h5>
                    @if($myMembership->slots_count > 1)
                        <small class="text-warning"><i class="fas fa-info-circle me-1"></i>You hold {{ $myMembership->slots_count }} hands — you will collect {{ $myMembership->slots_count }} times in this Ajo group.</small>
                    @endif
                    @if($estimatedPayoutDate)
                        <small class="text-muted">Estimated collection date: {{ $estimatedPayoutDate }}</small>
                    @endif
                    @if($accumulationLabel)
                        <br><small class="text-muted">{{ $accumulationLabel }}</small>
                    @endif
                </div>
            </div>
            @auth @if(auth()->user()->isAdmin())
            <span class="badge bg-{{ $myMembership->group_type === 'admin' ? 'primary' : 'success' }}">
                <i class="fas fa-{{ $myMembership->group_type === 'admin' ? 'user-shield' : 'user-plus' }} me-1"></i>
                {{ ucfirst($myMembership->group_type) }} Member
            </span>
            @endif @endauth
        </div>
        @if($myPayout)
        <div class="mt-2 p-2 rounded" style="background: {{ $myPayout->isPending() ? '#fff7ed' : '#f0fdf4' }};">
            <small class="{{ $myPayout->isPending() ? 'text-warning' : 'text-success' }}">
                <i class="fas fa-{{ $myPayout->isPending() ? 'hourglass-half' : 'check-circle' }} me-1"></i>
                Your collection payout of ₦{{ number_format($myPayout->amount, 2) }} is
                @if($myPayout->isPending())
                    <strong>pending</strong> — processing to your bank account.
                @else
                    <strong>completed</strong>
                    @if($myPayout->paid_at) on {{ $myPayout->paid_at->format('M d, Y') }}.@endif Paid to your bank account.
                @endif
            </small>
        </div>
        @endif
        <div class="mt-2 p-2 rounded" style="background: #eff6ff;">
            <small>
                <i class="fas fa-university me-1 text-info"></i>
                @if($defaultBankAccount)
                    Collection money is sent to <strong>{{ $defaultBankAccount->bank_name }} {{ $defaultBankAccount->getMaskedNumber() }}</strong>.
                    <a href="{{ route('wallet.bank-accounts') }}">Manage</a>
                @else
                    <strong>No bank account saved yet.</strong>
                    <a href="{{ route('wallet.bank-accounts') }}">Add your bank account</a> to receive your payout.
                @endif
            </small>
        </div>

        {{-- Digital Ajo Stamp Grid --}}
        <div class="mt-4 pt-3" style="border-top: 1px solid var(--border);">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <strong class="text-dark"><i class="fas fa-th me-2 text-primary"></i>Ajo Card Progress</strong>
                <small class="text-muted">Round {{ $circle->current_cycle }} of {{ $totalCycles }}</small>
            </div>
            <div class="ajo-stamp-grid">
                @for($i = 1; $i <= $totalCycles; $i++)
                    @php
                        $isPast = $i < $circle->current_cycle;
                        $isCurrent = $i == $circle->current_cycle;
                        $isMyTurn = $i == ($myMembership->payout_order ?? 0);
                        $stampClass = $isPast ? 'paid' : ($isCurrent ? ($hasPaidThisCycle ? 'paid' : 'current') : ($isMyTurn ? 'my-turn' : ''));
                    @endphp
                    <div class="ajo-stamp-item {{ $stampClass }}">
                        @if($isPast || ($isCurrent && $hasPaidThisCycle))
                            <i class="fas fa-check-circle mb-1"></i>
                            <span>R{{ $i }}</span>
                        @elseif($isCurrent && !$hasPaidThisCycle)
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

        @if($accumulationProgress !== null)
        <div class="mt-3">
            <div class="d-flex justify-content-between small text-muted mb-1">
                <span>Accumulation progress</span>
                <span>{{ $circle->accumulated_cycles ?? 0 }}/{{ $circle->payout_every_n_cycles ?? 1 }} cycles</span>
            </div>
            <div class="progress" style="height: 6px;">
                <div class="progress-bar bg-info" role="progressbar"
                     style="width: {{ $accumulationProgress * 100 }}%;"
                     aria-valuenow="{{ $accumulationProgress * 100 }}" aria-valuemin="0" aria-valuemax="100">
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endif

@if($circle->status === 'active')
<div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
    <div class="card-body">
        @if($hasPaidThisCycle)
            <div class="d-flex align-items-center">
                <i class="fas fa-check-circle text-success fa-2x me-3"></i>
                <div>
                    <h5 class="mb-0 text-success">Payment Paid</h5>
                    <small class="text-muted">You have paid ₦{{ number_format($contributionAmount, 2) }} for Round {{ $circle->current_cycle }}. Your money is kept safe until the round ends.</small>
                </div>
            </div>
        @else
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <i class="fas fa-exclamation-circle text-warning fa-2x me-3"></i>
                    <div>
                        <h5 class="mb-0">Payment Due — Round {{ $circle->current_cycle }}</h5>
                        <small class="text-muted">Amount: ₦{{ number_format($contributionAmount, 2) }} | Due by: {{ $nextPayoutDate ?? 'N/A' }}</small>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <form method="POST" action="{{ route('circles.pay', $circle) }}">
                        @csrf
                        <input type="hidden" name="source" value="wallet">
                        <button type="submit" class="btn btn-primary" onclick="return confirm('Pay ₦{{ number_format($contributionAmount, 2) }} from your wallet? Your money is kept safe until the round ends.')">
                            <i class="fas fa-wallet me-1"></i> Pay Now
                        </button>
                    </form>
                    <form method="POST" action="{{ route('circles.pay', $circle) }}">
                        @csrf
                        <input type="hidden" name="source" value="bank">
                        <button type="submit" class="btn btn-outline-primary">
                            <i class="fas fa-plus me-1"></i> Add Money &amp; Pay
                        </button>
                    </form>
                </div>
            </div>
            <div class="mt-2">
                <small class="text-muted">
                    <i class="fas fa-info-circle me-1"></i>
                    <strong>Add Money &amp; Pay</strong> works in two steps: first add money to your wallet, then come back and press <strong>Pay Now</strong>.
                </small>
            </div>
            @if(!$wallet || !$wallet->hasEnoughFunds($contributionAmount))
            <div class="mt-3 p-2 rounded" style="background: #fff3cd;">
                <small class="text-dark">
                    <i class="fas fa-info-circle me-1"></i>
                    You do not have enough money in your wallet (₦{{ number_format($wallet->available_balance ?? 0, 2) }}).
                    <a href="{{ route('wallet.fund') }}">Add money</a> before paying.
                </small>
            </div>
            @endif
        @endif
    </div>
</div>
@endif

@if($circle->isActive() && $circle->next_cycle_due_at)
<div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
    <div class="card-body py-3">
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <i class="fas fa-clock text-primary fa-lg me-3"></i>
                <div>
                    <small class="text-muted text-uppercase fw-bold" style="font-size: 0.7rem;">Next Payment Countdown</small>
                    @if($hasPaidThisCycle)
                        <div class="fw-bold" style="font-size: 1.4rem; color: #16a34a;">
                            <i class="fas fa-check-circle me-1"></i>Paid
                        </div>
                    @else
                        <div class="countdown-display fw-bold" style="font-size: 1.4rem; color: var(--primary);"
                             data-due="{{ $circle->next_cycle_due_at->toIso8601String() }}">
                            --
                        </div>
                    @endif
                </div>
            </div>
            <div class="text-end">
                <small class="text-muted">Due: {{ $circle->next_cycle_due_at->format('M d, Y \a\t g:i A') }}</small>
            </div>
        </div>
    </div>
</div>
@endif

@if($circle->status === 'pending' && $circle->start_date)
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; border-left: 4px solid #f59e0b;">
        <div class="card-body py-3">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <i class="fas fa-hourglass-half text-warning fa-2x me-3"></i>
                    <div>
                        <small class="text-muted text-uppercase fw-bold" style="font-size: 0.7rem;">Circle Starts In</small>
                        <div class="countdown-display fw-bold" style="font-size: 1.4rem; color: #f59e0b;"
                             data-kind="start"
                             data-due="{{ $circle->start_date->startOfDay()->toIso8601String() }}">
                            --
                        </div>
                    </div>
                </div>
                <div class="text-end">
                    <small class="text-muted">{{ $circle->start_date->format('M d, Y \a\t 12:00 AM') }}</small>
                </div>
            </div>
        </div>
    </div>
@else
    @if($circle->start_date || $circle->end_date)
    <div class="row g-4 mb-4">
        @if($circle->start_date)
        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-3" style="border-radius: 12px; border-left: 4px solid #2563eb;">
                <p class="text-muted mb-1"><i class="fas fa-calendar-alt me-1"></i> Start Date</p>
                <h5 class="mb-0">{{ $circle->start_date->format('M d, Y') }}</h5>
            </div>
        </div>
        @endif
        @if($circle->end_date)
        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-3" style="border-radius: 12px; border-left: 4px solid #ef4444;">
                <p class="text-muted mb-1"><i class="fas fa-calendar-check me-1"></i> End Date</p>
                <h5 class="mb-0">{{ $circle->end_date->format('M d, Y') }}</h5>
            </div>
        </div>
        @endif
    </div>
    @endif
@endif

<div class="row g-4">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="mb-0">Collection Order</h5>
                <small class="text-muted">Later positions collect first — first to join gets highest position number</small>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2 mb-4">
                    @for($i = (int)$circle->max_members; $i >= 1; $i--)
                        @php
                            $memberAtPos = $circle->getMemberAtPosition($i);
                            $isCurrent = (int)($circle->next_payout_position ?? 1) === $i;
                        @endphp
                        <div class="text-center p-2 rounded {{ $memberAtPos ? ($isCurrent ? 'bg-success text-white' : 'bg-success bg-opacity-10') : 'bg-secondary bg-opacity-10' }}"
                             style="min-width: 80px; border-radius: 10px;">
                            <small class="fw-bold" style="font-size: 0.7rem;">#{{ $i }}</small>
                            @if($memberAtPos)
                                <div style="font-size: 0.75rem;" class="fw-semibold">{{ $memberAtPos->getMemberLabel(auth()->id()) }}</div>
                                @if($isCurrent)
                                    <span class="badge bg-white text-success" style="font-size: 0.6rem;">Collects Next</span>
                                @endif
                            @else
                                <div style="font-size: 0.75rem;" class="text-muted">Open</div>
                            @endif
                        </div>
                    @endfor
                </div>
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Position</th>
                                <th>Name</th>
                                @auth @if(auth()->user()->isAdmin())<th>Group</th>@endif @endauth
                                <th>Hands</th>
                                <th>Status</th>
                                <th>Payment</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($members as $member)
                            <tr class="{{ $member->user_id === $circle->current_payout_member_id ? 'table-success' : '' }}">
                                <td>{{ $member->getPositionRangeLabel() }}</td>
                                <td>
                                    {{ $member->getMemberLabel(auth()->id()) }}
                                    @if($member->user_id === $circle->current_payout_member_id)
                                        <span class="badge bg-success ms-1">Collects This Round</span>
                                    @endif
                                </td>
                                @auth @if(auth()->user()->isAdmin())
                                <td>
                                    <span class="badge bg-{{ $member->group_type === 'admin' ? 'primary' : 'success' }}" style="font-size: 0.7rem;">
                                        <i class="fas fa-{{ $member->group_type === 'admin' ? 'user-shield' : 'user-plus' }} me-1"></i>
                                        {{ ucfirst($member->group_type) }}
                                    </span>
                                </td>
                                @endif @endauth
                                <td>{{ $member->slots_count }}</td>
                                <td>
                                    <span class="badge bg-{{ $member->status === 'active' ? 'success' : 'danger' }}">
                                        {{ ucfirst($member->status) }}
                                    </span>
                                </td>
                                <td>₦{{ number_format($member->slots_count * $circle->contribution_amount, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="d-md-none">
                    @foreach($members as $member)
                    <div class="card mb-2 border {{ $member->user_id === $circle->current_payout_member_id ? 'border-success' : '' }}" style="border-radius: 10px;">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="text-muted small">#{{ $member->getPositionRangeLabel() }} {{ $member->user_id === $circle->current_payout_member_id ? '(Collects Next)' : '' }}</span>
                                    <div class="fw-semibold">
                                        {{ $member->getMemberLabel(auth()->id()) }}
                                    </div>
                                    @auth @if(auth()->user()->isAdmin())
                                    <span class="badge bg-{{ $member->group_type === 'admin' ? 'primary' : 'success' }}" style="font-size: 0.7rem;">
                                        <i class="fas fa-{{ $member->group_type === 'admin' ? 'user-shield' : 'user-plus' }} me-1"></i>
                                        {{ ucfirst($member->group_type) }}
                                    </span>
                                    @endif @endauth
                                </div>
                                <div class="text-end">
                                    <div class="fw-semibold">₦{{ number_format($member->slots_count * $circle->contribution_amount, 2) }}</div>
                                    <span class="badge bg-{{ $member->status === 'active' ? 'success' : 'danger' }} mt-1">{{ ucfirst($member->status) }}</span>
                                </div>
                            </div>
                            <div class="text-muted small mt-1">{{ $member->slots_count }} Hand(s)</div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="mb-0">Recent Payments</h5>
            </div>
            <div class="card-body">
                @forelse($ledger->take(10) as $entry)
                    <div class="mb-2">
                        <small class="text-muted">{{ $entry->created_at->format('M d') }}</small><br>
                        <span>{{ $entry->user ? 'Member '.($memberOrderMap[$entry->user_id] ?? '—') : 'Platform' }} - {{ ucfirst($entry->type) }}</span><br>
                        <strong class="{{ in_array($entry->type, ['contribution', 'penalty']) ? 'text-danger' : 'text-success' }}">
                            ₦{{ number_format($entry->amount, 2) }}
                        </strong>
                    </div>
                    <hr>
                @empty
                    <p class="text-muted text-center">No entries yet</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
