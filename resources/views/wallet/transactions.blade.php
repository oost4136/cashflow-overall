@extends('layouts.app')

@section('title', 'Transactions - CashFlow Circle')

@section('content')
<h4 class="mb-4">Transaction History</h4>

<div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-body">
        @if($transactions->isEmpty())
            <p class="text-muted text-center py-4">No transactions yet</p>
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Reference</th>
                            <th>Description</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transactions as $txn)
                        <tr>
                            <td>{{ $txn->created_at->format('M d, Y H:i') }}</td>
                            <td><code>{{ $txn->reference }}</code></td>
                            <td>{{ $txn->description ?? '-' }}</td>
                            <td>
                                <span class="badge bg-{{ $txn->type === 'credit' ? 'success' : 'danger' }}">
                                    {{ ucfirst($txn->type) }}
                                </span>
                            </td>
                            <td class="{{ $txn->type === 'credit' ? 'text-success' : 'text-danger' }}">
                                {{ $txn->type === 'credit' ? '+' : '-' }}₦{{ number_format($txn->amount, 2) }}
                            </td>
                            <td>₦{{ number_format($txn->balance_after, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-md-none">
                @foreach($transactions as $txn)
                <div class="card mb-2 border" style="border-radius: 10px;">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="text-muted small d-block">{{ $txn->created_at->format('M d, Y H:i') }}</span>
                                <span class="small">{{ $txn->description ?? '-' }}</span>
                                <div class="text-muted small">Bal: ₦{{ number_format($txn->balance_after, 2) }}</div>
                            </div>
                            <div class="text-end">
                                <span class="fw-semibold {{ $txn->type === 'credit' ? 'text-success' : 'text-danger' }}">
                                    {{ $txn->type === 'credit' ? '+' : '-' }}₦{{ number_format($txn->amount, 2) }}
                                </span>
                                <span class="badge bg-{{ $txn->type === 'credit' ? 'success' : 'danger' }} d-block mt-1">{{ ucfirst($txn->type) }}</span>
                            </div>
                        </div>
                        <code class="small mt-2 d-block">{{ $txn->reference }}</code>
                    </div>
                </div>
                @endforeach
            </div>
            {{ $transactions->links() }}
        @endif
    </div>
</div>
@endsection
