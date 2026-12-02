@extends('layouts.app')

@section('title', 'Funding Request #' . $fundingRequest->id . ' - Admin')

@section('content')
<a href="{{ route('admin.funding-requests.index') }}" class="btn btn-outline-secondary btn-sm mb-3">&larr; Back to Funding Requests</a>

<h4 class="mb-4">
    Funding Request #{{ $fundingRequest->id }}
    <span class="badge bg-{{ $fundingRequest->isPending() ? 'warning' : ($fundingRequest->isApproved() ? 'success' : 'danger') }}">
        {{ ucfirst($fundingRequest->status) }}
    </span>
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
                            <a href="{{ route('admin.users.show', $fundingRequest->wallet->user) }}">
                                {{ $fundingRequest->wallet->user->name }}
                            </a><br>
                            <small class="text-muted">{{ $fundingRequest->wallet->user->email }}</small>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">Amount</td>
                        <td>₦{{ number_format($fundingRequest->amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Paid To</td>
                        <td>
                            {{ $fundingRequest->paymentAccount?->bank_name ?? '-' }} - {{ $fundingRequest->paymentAccount?->account_number ?? '-' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">Transfer Reference</td>
                        <td>{{ $fundingRequest->reference ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Submitted</td>
                        <td>{{ $fundingRequest->created_at->format('M d, Y H:i') }}</td>
                    </tr>
                    @if($fundingRequest->reviewed_at)
                    <tr>
                        <td class="text-muted">Reviewed By</td>
                        <td>{{ $fundingRequest->admin?->name ?? 'Unknown' }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Reviewed At</td>
                        <td>{{ $fundingRequest->reviewed_at->format('M d, Y H:i') }}</td>
                    </tr>
                    @endif
                    @if($fundingRequest->admin_note)
                    <tr>
                        <td class="text-muted">Admin Note</td>
                        <td>{{ $fundingRequest->admin_note }}</td>
                    </tr>
                    @endif
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3">Proof of Payment</h5>
                @if($fundingRequest->proof_path)
                    @if(in_array(strtolower(pathinfo($fundingRequest->proof_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png']))
                        <img src="{{ asset('storage/' . $fundingRequest->proof_path) }}" alt="Proof of payment" class="img-fluid rounded mb-3" style="max-height: 300px;">
                    @else
                        <a href="{{ asset('storage/' . $fundingRequest->proof_path) }}" target="_blank" class="btn btn-outline-primary">
                            <i class="fas fa-file-pdf"></i> View PDF Receipt
                        </a>
                    @endif
                @else
                    <p class="text-muted">No proof uploaded.</p>
                @endif
            </div>
        </div>

        @if($fundingRequest->isPending())
        <div class="card border-0 shadow-sm mt-4" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3">Take Action</h5>

                <form method="POST" action="{{ route('admin.funding-requests.approve', $fundingRequest) }}" class="mb-3" onsubmit="return confirm('Approve this request and credit ₦{{ number_format($fundingRequest->amount, 2) }} to the member\'s wallet?');">
                    @csrf
                    <button type="submit" class="btn btn-success w-100">
                        <i class="fas fa-check-circle"></i> Approve & Credit Wallet
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.funding-requests.reject', $fundingRequest) }}">
                    @csrf
                    <label class="form-label">Rejection Reason <span class="text-danger">*</span></label>
                    <textarea name="admin_note" class="form-control mb-2 @error('admin_note') is-invalid @enderror" rows="2" required
                              placeholder="e.g. Payment not received, wrong amount..."></textarea>
                    @error('admin_note')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <button type="submit" class="btn btn-danger w-100">
                        <i class="fas fa-times-circle"></i> Reject
                    </button>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
