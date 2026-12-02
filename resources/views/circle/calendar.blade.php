@extends('layouts.app')

@section('title', 'Collection Calendar - ' . $circle->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">Collection Calendar</h4>
        <p class="text-muted">{{ $circle->name }} - {{ ucfirst($circle->cycle_frequency) }} rounds</p>
    </div>
    <a href="{{ route('circles.show', $circle) }}" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-arrow-left"></i> Back to Circle
    </a>
</div>

<div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-body">
        @if(empty($calendar))
            <p class="text-muted text-center py-4">No collection schedule available yet</p>
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Round</th>
                            <th>Who Collects</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($calendar as $item)
                        <tr class="{{ $item['is_current'] ? 'table-success' : '' }}">
                            <td>{{ $item['cycle'] }}</td>
                            <td>{{ $item['member'] }}</td>
                            <td>{{ \Carbon\Carbon::parse($item['date'])->format('M d, Y') }}</td>
                            <td>₦{{ number_format($item['amount'], 2) }}</td>
                            <td>
                                @if($item['is_current'])
                                    <span class="badge bg-success">Current</span>
                                @elseif($item['cycle'] < $circle->current_cycle)
                                    <span class="badge bg-secondary">Completed</span>
                                @else
                                    <span class="badge bg-info">Upcoming</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-md-none">
                @foreach($calendar as $item)
                <div class="card mb-2 border {{ $item['is_current'] ? 'border-success' : '' }}" style="border-radius: 10px;">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="text-muted small d-block">Round {{ $item['cycle'] }}</span>
                                <span class="fw-semibold">{{ $item['member'] }}</span>
                                <div class="text-muted small">{{ \Carbon\Carbon::parse($item['date'])->format('M d, Y') }}</div>
                            </div>
                            <div class="text-end">
                                <div class="fw-semibold">₦{{ number_format($item['amount'], 2) }}</div>
                                @if($item['is_current'])
                                    <span class="badge bg-success mt-1">Current</span>
                                @elseif($item['cycle'] < $circle->current_cycle)
                                    <span class="badge bg-secondary mt-1">Completed</span>
                                @else
                                    <span class="badge bg-info mt-1">Upcoming</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
