@extends('layouts.app')

@section('title', 'My Contributions - CashFlow Circle')

@section('content')
<h4 class="mb-4">My Contributions</h4>

<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link active" data-bs-toggle="tab" href="#contributions">Contributions</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" data-bs-toggle="tab" href="#payouts">Payouts Received</a>
    </li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="contributions">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body">
                @if($contributions->isEmpty())
                    <p class="text-muted text-center py-4">No contributions yet</p>
                @else
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Circle</th>
                                    <th>Cycle</th>
                                    <th>Amount</th>
                                    <th>Reference</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($contributions as $entry)
                                <tr>
                                    <td>{{ $entry->created_at->format('M d, Y') }}</td>
                                    <td>{{ $entry->circle->name }}</td>
                                    <td>{{ $entry->cycle_number }}</td>
                                    <td class="text-danger">-₦{{ number_format($entry->amount, 2) }}</td>
                                    <td><code>{{ $entry->reference }}</code></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="d-md-none">
                        @foreach($contributions as $entry)
                        <div class="card mb-2 border" style="border-radius: 10px;">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <strong>{{ $entry->circle->name }}</strong>
                                    <span class="text-danger fw-semibold">-₦{{ number_format($entry->amount, 2) }}</span>
                                </div>
                                <div class="text-muted small">
                                    {{ $entry->created_at->format('M d, Y') }} &middot; Cycle {{ $entry->cycle_number }}
                                </div>
                                <code class="small">{{ $entry->reference }}</code>
                            </div>
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="payouts">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body">
                @if($payouts->isEmpty())
                    <p class="text-muted text-center py-4">No payouts received yet</p>
                @else
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Circle</th>
                                    <th>Cycle</th>
                                    <th>Amount</th>
                                    <th>Reference</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($payouts as $entry)
                                <tr>
                                    <td>{{ $entry->created_at->format('M d, Y') }}</td>
                                    <td>{{ $entry->circle->name }}</td>
                                    <td>{{ $entry->cycle_number }}</td>
                                    <td class="text-success">+₦{{ number_format($entry->amount, 2) }}</td>
                                    <td><code>{{ $entry->reference }}</code></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="d-md-none">
                        @foreach($payouts as $entry)
                        <div class="card mb-2 border" style="border-radius: 10px;">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <strong>{{ $entry->circle->name }}</strong>
                                    <span class="text-success fw-semibold">+₦{{ number_format($entry->amount, 2) }}</span>
                                </div>
                                <div class="text-muted small">
                                    {{ $entry->created_at->format('M d, Y') }} &middot; Cycle {{ $entry->cycle_number }}
                                </div>
                                <code class="small">{{ $entry->reference }}</code>
                            </div>
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
