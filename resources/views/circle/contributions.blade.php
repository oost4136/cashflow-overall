@extends('layouts.app')

@section('title', 'My Payments - ' . $circle->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">My Payments</h4>
        <p class="text-muted">{{ $circle->name }}</p>
    </div>
    <a href="{{ route('circles.show', $circle) }}" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-arrow-left"></i> Back to Circle
    </a>
</div>

<div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-body">
        @if($contributions->isEmpty())
            <p class="text-muted text-center py-4">No payments yet</p>
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Round</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Reference</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($contributions as $entry)
                        <tr>
                            <td>{{ $entry->created_at->format('M d, Y') }}</td>
                            <td>{{ $entry->cycle_number }}</td>
                            <td>
                                @php
                                    $typeLabel = match ($entry->type) {
                                        'payout' => 'Collection',
                                        'penalty' => 'Penalty',
                                        default => 'Payment',
                                    };
                                    $badgeColor = $entry->type === 'contribution' ? 'primary' : ($entry->type === 'payout' ? 'success' : 'warning');
                                @endphp
                                <span class="badge bg-{{ $badgeColor }}">
                                    {{ $typeLabel }}
                                </span>
                            </td>
                            <td class="{{ in_array($entry->type, ['contribution', 'penalty']) ? 'text-danger' : 'text-success' }}">
                                ₦{{ number_format($entry->amount, 2) }}
                            </td>
                            <td><code>{{ $entry->reference }}</code></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-md-none">
                @foreach($contributions as $entry)
                @php
                    $typeLabel = match ($entry->type) {
                        'payout' => 'Collection',
                        'penalty' => 'Penalty',
                        default => 'Payment',
                    };
                    $badgeColor = $entry->type === 'contribution' ? 'primary' : ($entry->type === 'payout' ? 'success' : 'warning');
                    $isDebit = in_array($entry->type, ['contribution', 'penalty']);
                @endphp
                <div class="card mb-2 border" style="border-radius: 10px;">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="text-muted small d-block">{{ $entry->created_at->format('M d, Y') }}</span>
                                <span class="fw-semibold {{ $isDebit ? 'text-danger' : 'text-success' }}">₦{{ number_format($entry->amount, 2) }}</span>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-{{ $badgeColor }}">{{ $typeLabel }}</span>
                                <div class="text-muted small mt-1">Round {{ $entry->cycle_number }}</div>
                            </div>
                        </div>
                        <code class="small mt-2 d-block">{{ $entry->reference }}</code>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
