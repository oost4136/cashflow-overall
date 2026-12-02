@extends('layouts.app')

@section('title', 'Withdrawal Request #' . $withdrawalRequest->id . ' - Admin')

@section('content')
<a href="{{ route('admin.withdrawal-requests.index') }}" class="btn btn-outline-secondary btn-sm mb-3">&larr; Back to Withdrawal Requests</a>

<h4 class="mb-4">
    Withdrawal Request #{{ $withdrawalRequest->id }}
    @php
        $badge = match($withdrawalRequest->status) {
            'pending' => 'warning',
            'approved' => 'info',
            'paid' => 'success',
            default => 'danger',
        };
    @endphp
    <span class="badge bg-{{ $badge }}">{{ ucfirst($withdrawalRequest->status) }}</span>
</h4>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3">Request Details</h5>
                <table class="table table-borderless mb-0">
                    <tr>
                        <td class="text-muted">Member</td>
                        <td>
                            <a href="{{ route('admin.users.show', $withdrawalRequest->user) }}">
                                {{ $withdrawalRequest->user->name }}
                            </a><br>
                            <small class="text-muted">{{ $withdrawalRequest->user->email }}</small>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">Amount</td>
                        <td>₦{{ number_format($withdrawalRequest->amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Fee ({{ $withdrawalRequest->fee_percent }}%)</td>
                        <td>₦{{ number_format($withdrawalRequest->fee_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted"><strong>Net Amount</strong></td>
                        <td><strong>₦{{ number_format($withdrawalRequest->net_amount, 2) }}</strong></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Submitted</td>
                        <td>{{ $withdrawalRequest->created_at->format('M d, Y H:i') }}</td>
                    </tr>
                    @if($withdrawalRequest->reviewed_at)
                    <tr>
                        <td class="text-muted">Reviewed By</td>
                        <td>{{ $withdrawalRequest->admin?->name ?? 'Unknown' }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Reviewed At</td>
                        <td>{{ $withdrawalRequest->reviewed_at->format('M d, Y H:i') }}</td>
                    </tr>
                    @endif
                    @if($withdrawalRequest->paid_at)
                    <tr>
                        <td class="text-muted">Paid At</td>
                        <td>{{ $withdrawalRequest->paid_at->format('M d, Y H:i') }}</td>
                    </tr>
                    @endif
                    @if($withdrawalRequest->admin_note)
                    <tr>
                        <td class="text-muted">Admin Note</td>
                        <td>{{ $withdrawalRequest->admin_note }}</td>
                    </tr>
                    @endif
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3"><i class="fas fa-university me-2"></i>Transfer To</h5>
                <div class="p-4 bg-light text-center" style="border-radius: 12px; border: 1px dashed #ccc;">
                    <p class="mb-1 text-muted">Bank Name</p>
                    <h5 class="mb-3">{{ $withdrawalRequest->bank_name ?? '-' }}</h5>

                    <p class="mb-1 text-muted">Account Number</p>
                    <h4 class="text-dark fw-bold mb-3" style="letter-spacing: 2px;">{{ $withdrawalRequest->account_number ?? '-' }}</h4>

                    <p class="mb-1 text-muted">Account Name</p>
                    <h5 class="mb-0">{{ $withdrawalRequest->account_name ?? '-' }}</h5>
                </div>
            </div>
        </div>

        @if($withdrawalRequest->isPending())
        <div class="card border-0 shadow-sm mt-4" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3">Take Action</h5>

                <form method="POST" action="{{ route('admin.withdrawal-requests.approve', $withdrawalRequest) }}" class="mb-3"
                      onsubmit="return confirm('Approve this withdrawal? The member\'s funds are already held. You will transfer ₦{{ number_format($withdrawalRequest->net_amount, 2) }} manually.');">
                    @csrf
                    <button type="submit" class="btn btn-success w-100">
                        <i class="fas fa-check-circle"></i> Approve Withdrawal
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.withdrawal-requests.reject', $withdrawalRequest) }}">
                    @csrf
                    <label class="form-label">Rejection Reason <span class="text-danger">*</span></label>
                    <textarea name="admin_note" class="form-control mb-2 @error('admin_note') is-invalid @enderror" rows="2" required
                              placeholder="e.g. Suspicious activity, verification needed..."></textarea>
                    @error('admin_note')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <button type="submit" class="btn btn-danger w-100"
                            onsubmit="return confirm('Reject this withdrawal and refund ₦{{ number_format($withdrawalRequest->amount, 2) }} to the member\'s wallet?');">
                        <i class="fas fa-times-circle"></i> Reject &amp; Refund
                    </button>
                </form>
            </div>
        </div>
        @elseif($withdrawalRequest->isApproved())
        <div class="card border-0 shadow-sm mt-4" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3">Confirm Payment</h5>
                <p class="text-muted small">After you have transferred <strong>₦{{ number_format($withdrawalRequest->net_amount, 2) }}</strong> to the account above, mark this request as paid.</p>

                <form method="POST" action="{{ route('admin.withdrawal-requests.mark-paid', $withdrawalRequest) }}"
                      onsubmit="return confirm('Have you actually sent ₦{{ number_format($withdrawalRequest->net_amount, 2) }} to {{ $withdrawalRequest->account_name }} ({{ $withdrawalRequest->bank_name }})? This cannot be undone.');">
                    @csrf
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-money-check-dollar"></i> Mark as Paid
                    </button>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
