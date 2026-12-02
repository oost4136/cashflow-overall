@extends('layouts.app')

@section('title', 'Browse Circles - CashFlow Circle')

@section('content')
<div class="mb-4">
    <h4 class="fw-bold mb-1">Join an Ajo Circle</h4>
    <p class="text-muted mb-0">Choose a savings circle that matches your daily or weekly budget.</p>
</div>

@if($availableCircles->isEmpty())
    <div class="card border-0 shadow-sm" style="border-radius: 12px;">
        <div class="card-body text-center py-5">
            <i class="fas fa-search fa-3x text-muted mb-3"></i>
            <h5>No Ajo circles open right now</h5>
            <p class="text-muted">Check back soon or chat with the admin to open a new circle.</p>
        </div>
    </div>
@else
    <div class="row g-4">
        @foreach($availableCircles as $circle)
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 16px;">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge bg-secondary">{{ $circle->getFrequencyLabel() }}</span>
                            <span class="badge bg-{{ $circle->getStatusBadgeClass() }}">
                                {{ $circle->getStatusLabel() }}
                            </span>
                        </div>
                        <h5 class="card-title fw-bold text-dark mb-1">{{ $circle->name }}</h5>
                        <p class="text-muted small mb-3">{{ $circle->description ?: 'Trusted Ajo group' }}</p>

                        <div class="p-3 bg-light rounded-3 mb-3 text-center">
                            <small class="text-muted d-block">Contribution per hand</small>
                            <h4 class="fw-bold text-primary mb-0">₦{{ number_format($circle->contribution_amount, 2) }}</h4>
                            <small class="text-muted">per round</small>
                        </div>

                        <p class="mb-2 small text-muted">
                            <i class="fas fa-users text-primary me-1"></i>
                            <strong>{{ $circle->getSlotsUsed() }}/{{ $circle->max_members }}</strong> hands joined
                        </p>

                        @if($circle->status === 'pending' && $circle->start_date)
                            <div class="mb-3 p-2 rounded text-center" style="background: #fff7ed; font-size: 0.85rem;">
                                <i class="fas fa-hourglass-half text-warning me-1"></i>
                                <span class="fw-semibold countdown-display" data-kind="start" data-due="{{ $circle->start_date->startOfDay()->toIso8601String() }}">--</span>
                                <br><small class="text-muted">Starts {{ $circle->start_date->format('M d, Y') }}</small>
                            </div>
                        @endif
                    </div>

                    <div class="pt-3" style="border-top: 1px solid var(--border);">
                        @if(in_array($circle->status, ['pending', 'active']))
                            <a href="{{ route('circles.rules', $circle) }}" class="btn btn-primary w-100 fw-bold py-2" style="border-radius: 10px;">
                                <i class="fas fa-user-plus me-1"></i> Join This Ajo
                            </a>
                        @else
                            <a href="{{ route('circles.show', $circle) }}" class="btn btn-outline-primary w-100 fw-bold py-2" style="border-radius: 10px;">
                                View Ajo
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
@endif
@endsection
