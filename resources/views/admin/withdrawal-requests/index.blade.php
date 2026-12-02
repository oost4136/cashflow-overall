@extends('layouts.app')

@section('title', 'Withdrawal Requests - Admin')

@section('content')
<h4 class="mb-4"><i class="fas fa-money-bill-transfer"></i> Withdrawal Requests</h4>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card-stat orange rounded-3 p-3">
            <h3>{{ $counts['pending'] }}</h3>
            <p>Pending</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-stat blue rounded-3 p-3">
            <h3>{{ $counts['approved'] }}</h3>
            <p>Approved</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-stat green rounded-3 p-3">
            <h3>{{ $counts['paid'] }}</h3>
            <p>Paid</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-stat red rounded-3 p-3">
            <h3>{{ $counts['rejected'] }}</h3>
            <p>Rejected</p>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Search by name, email or account number" value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    @foreach(\App\Models\WithdrawalRequest::getStatusLabel() as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-outline-primary"><i class="fas fa-search"></i> Filter</button>
                <a href="{{ route('admin.withdrawal-requests.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Member</th>
                        <th>Amount</th>
                        <th>Fee</th>
                        <th>Net</th>
                        <th>Bank Account</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($withdrawalRequests as $request)
                    <tr>
                        <td>{{ $request->created_at->format('M d, Y H:i') }}</td>
                        <td>
                            {{ $request->user->name }}<br>
                            <small class="text-muted">{{ $request->user->email }}</small>
                        </td>
                        <td>₦{{ number_format($request->amount, 2) }}</td>
                        <td>@if($request->fee_amount > 0)₦{{ number_format($request->fee_amount, 2) }}@else - @endif</td>
                        <td class="fw-semibold">₦{{ number_format($request->net_amount, 2) }}</td>
                        <td>
                            {{ $request->bank_name }}<br>
                            <small class="text-muted">{{ $request->account_number }}</small>
                        </td>
                        <td>
                            @php
                                $badge = match($request->status) {
                                    'pending' => 'warning',
                                    'approved' => 'info',
                                    'paid' => 'success',
                                    default => 'danger',
                                };
                            @endphp
                            <span class="badge bg-{{ $badge }}">{{ ucfirst($request->status) }}</span>
                        </td>
                        <td>
                            <a href="{{ route('admin.withdrawal-requests.show', $request) }}" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-eye"></i> View
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">No withdrawal requests found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $withdrawalRequests->links() }}
    </div>
</div>
@endsection
