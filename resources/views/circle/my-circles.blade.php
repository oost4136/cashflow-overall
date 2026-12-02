@extends('layouts.app')

@section('title', 'My Circles - CashFlow Circle')

@section('content')
<h4 class="mb-4">My Circles</h4>

@if($myCircles->isEmpty())
    <div class="card border-0 shadow-sm" style="border-radius: 12px;">
        <div class="card-body text-center py-5">
            <i class="fas fa-users fa-3x text-muted mb-3"></i>
            <h5>No circles yet</h5>
            <p class="text-muted">Join a circle to start saving together.</p>
            <a href="{{ route('circles.index') }}" class="btn btn-primary">Find a Circle</a>
        </div>
    </div>
@else
    <div class="row g-4">
        @foreach($myCircles as $circle)
        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h5 class="card-title mb-0">{{ $circle->name }}</h5>
                        <span class="badge bg-{{ $circle->getStatusBadgeClass() }}">
                            {{ $circle->getStatusLabel() }}
                        </span>
                    </div>

            <p class="text-muted mb-2">
                {{ $circle->getFrequencyLabel() }} &middot;
                Round {{ $circle->current_cycle }} of {{ $circle->getTotalCycles() }}
            </p>

                    <p class="mb-1">
                        <strong>Payment:</strong> ₦{{ number_format($circle->contribution_amount, 2) }}
                    </p>
                    <p class="mb-2">
                        <strong>Your Turn:</strong>
                        @if($myMembers[$circle->id] ?? null)
                            #{{ $myMembers[$circle->id] }} of {{ $circle->max_members }}
                        @else
                            --
                        @endif
                    </p>

                    @if($circle->status === 'pending' && $circle->start_date)
                        <div class="mb-2 p-2 rounded text-center" style="background: #fff7ed; font-size: 0.85rem;">
                            <i class="fas fa-hourglass-half text-warning me-1"></i>
                            <span class="fw-semibold countdown-display" data-kind="start" data-due="{{ $circle->start_date->startOfDay()->toIso8601String() }}">--</span>
                            <br><small class="text-muted">{{ $circle->start_date->format('M d, Y') }}</small>
                        </div>
                    @else
                        @if($circle->start_date || $circle->end_date)
                        <div class="mb-2">
                            @if($circle->start_date)
                                <small class="text-muted"><i class="fas fa-calendar-alt me-1"></i> {{ $circle->start_date->format('M d, Y') }}</small>
                            @endif
                            @if($circle->end_date)
                                <small class="text-muted"> — {{ $circle->end_date->format('M d, Y') }}</small>
                            @endif
                        </div>
                        @endif
                    @endif

                    @if($circle->isActive() && $circle->next_cycle_due_at)
                    <div class="mb-3 p-2 rounded" style="background: #f0f9ff;">
                        <small class="text-muted">Next payment in: </small>
                        <small class="countdown-display fw-semibold" style="color: var(--primary);" data-due="{{ $circle->next_cycle_due_at->toIso8601String() }}">--</small>
                    </div>
                    @endif

                    <a href="{{ route('circles.show', $circle) }}" class="btn btn-outline-primary btn-sm w-100">
                        View Details
                    </a>
                </div>
            </div>
        </div>
        @endforeach
    </div>
@endif
@endsection
