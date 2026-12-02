@extends('layouts.app')

@section('title', 'Add Money - CashFlow Circle')

@section('content')
<div class="container-fluid px-0 px-md-3">

    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('wallet.index') }}" class="btn btn-outline-secondary btn-sm me-3" style="border-radius: 8px;">
            <i class="fas fa-arrow-left"></i>
        </a>
        <div>
            <h4 class="fw-bold mb-0">Add Money to Wallet</h4>
            <small class="text-muted">Top up your balance to pay for your Ajo circles.</small>
        </div>
    </div>

    {{-- 1. Automatic Virtual Account (if available) --}}
    @if($wallet->virtual_account_number)
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px; background: linear-gradient(135deg, #065f46 0%, #047857 100%); color: #ffffff;">
        <div class="card-body p-4">
            <span class="badge bg-light text-success fw-bold px-2 py-1 mb-2">Instant Automatic Credit</span>
            <h5 class="fw-bold text-white mb-1">Your Personal Deposit Account</h5>
            <p class="text-white-50 small mb-3">Transfer from any bank app (OPay, PalmPay, Kuda, GTB, etc.) and your wallet credits automatically in seconds!</p>

            <div class="p-3 bg-white text-dark rounded-3 text-center mb-3">
                <small class="text-muted d-block">Bank Name</small>
                <strong class="d-block text-dark fs-5">{{ $wallet->virtual_bank_name ?? 'Kuda Microfinance Bank' }}</strong>

                <small class="text-muted d-block mt-2">Account Number</small>
                <div class="d-flex align-items-center justify-content-center gap-2">
                    <h2 class="fw-bold mb-0 text-primary" style="letter-spacing: 2px;" id="virtualAccNum">{{ $wallet->virtual_account_number }}</h2>
                    <button class="btn btn-outline-primary btn-sm" onclick="copyText('virtualAccNum', this)" title="Copy">
                        <i class="fas fa-copy"></i>
                    </button>
                </div>

                <small class="text-muted d-block mt-2">Account Name</small>
                <strong class="d-block text-dark">{{ $wallet->virtual_account_name ?? ('CashFlow - ' . auth()->user()->name) }}</strong>
            </div>

            <small class="text-white-50 d-block text-center"><i class="fas fa-bolt me-1 text-warning"></i>No receipt or form needed. Just send money and refresh your wallet.</small>
        </div>
    </div>
    @endif

    {{-- 2. Direct Bank Transfer to Admin Accounts --}}
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
        <div class="card-header bg-white border-0 p-4 pb-0">
            <h5 class="fw-bold mb-1"><i class="fas fa-university text-primary me-2"></i>Pay to CashFlow Bank Account</h5>
            <small class="text-muted">You can also transfer directly to our company bank accounts below.</small>
        </div>
        <div class="card-body p-4">
            @forelse($paymentAccounts as $account)
                <div class="p-3 mb-3 rounded-3" style="background: var(--bg-body); border: 1px solid var(--border);">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-2">
                        <div>
                            <span class="badge bg-secondary mb-1">{{ $account->bank_name }}</span>
                            <div class="d-flex align-items-center gap-2">
                                <h3 class="fw-bold mb-0 text-dark" id="acc-{{ $account->id }}">{{ $account->account_number }}</h3>
                                <button class="btn btn-sm btn-outline-primary" onclick="copyText('acc-{{ $account->id }}', this)" title="Copy Account">
                                    <i class="fas fa-copy"></i> Copy
                                </button>
                            </div>
                            <small class="text-muted d-block mt-1">Name: <strong>{{ $account->account_name }}</strong></small>
                        </div>
                    </div>

                    {{-- 1-Click WhatsApp Notification --}}
                    @php
                        $msg = 'Hello Admin, I have transferred money to CashFlow (' . $account->bank_name . ') for my Ajo. My Name is ' . auth()->user()->name . '. Here is my proof of payment.';
                    @endphp
                    <a href="{{ $supportWhatsappUrl }}?text={{ urlencode($msg) }}" target="_blank"
                       class="btn btn-success fw-bold w-100 py-2 mt-2" style="border-radius: 10px;">
                        <i class="fab fa-whatsapp me-1 fa-lg"></i> I Have Sent the Money (Chat on WhatsApp)
                    </a>
                </div>
            @empty
                <div class="alert alert-info py-3">
                    <i class="fas fa-info-circle me-2"></i>Please reach out to the admin or check back shortly for available accounts.
                </div>
            @endforelse

            {{-- Collapsible Manual Form (for users who prefer on-site upload) --}}
            @if($paymentAccounts->isNotEmpty())
            <div class="mt-4 pt-3" style="border-top: 1px solid var(--border);">
                <button class="btn btn-link text-decoration-none text-muted p-0 d-flex align-items-center" type="button" data-bs-toggle="collapse" data-bs-target="#manualFormCollapse">
                    <i class="fas fa-file-upload me-2 text-primary"></i>
                    <strong>Or upload your receipt directly on the website</strong>
                    <i class="fas fa-chevron-down ms-2 small"></i>
                </button>

                <div class="collapse mt-3" id="manualFormCollapse">
                    <div class="p-3 bg-light rounded-3">
                        <form method="POST" action="{{ route('wallet.fund.submit') }}" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Amount Transferred (₦) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="1" name="amount" class="form-control" placeholder="e.g. 5000" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-bold">Account You Paid To <span class="text-danger">*</span></label>
                                <select name="payment_account_id" class="form-select" required>
                                    <option value="" disabled selected>Select the account</option>
                                    @foreach($paymentAccounts as $account)
                                        <option value="{{ $account->id }}">{{ $account->bank_name }} - {{ $account->account_number }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-bold">Transfer Receipt Photo (Optional)</label>
                                <input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="form-control">
                            </div>

                            <button type="submit" class="btn btn-primary w-100 fw-bold py-2" style="border-radius: 8px;">
                                Submit Funding Confirmation
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- Funding Requests History --}}
    @if($fundingRequests->isNotEmpty())
    <div class="card border-0 shadow-sm" style="border-radius: 16px;">
        <div class="card-header bg-white border-0 p-3 p-md-4 pb-0">
            <h6 class="fw-bold mb-0">My Recent Funding Requests</h6>
        </div>
        <div class="card-body p-3 p-md-4">
            <div class="list-group list-group-flush">
                @foreach($fundingRequests->take(5) as $request)
                    <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                        <div>
                            <strong class="d-block text-dark">₦{{ number_format($request->amount, 2) }}</strong>
                            <small class="text-muted">{{ $request->created_at->format('M d, Y h:i A') }} &middot; {{ $request->paymentAccount?->bank_name ?? 'Transfer' }}</small>
                        </div>
                        <div>
                            @php
                                $badge = $request->isPending() ? 'warning' : ($request->isApproved() ? 'success' : 'danger');
                            @endphp
                            <span class="badge bg-{{ $badge }}">{{ ucfirst($request->status) }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

</div>

@push('scripts')
<script>
function copyText(elementId, btn) {
    var text = document.getElementById(elementId).textContent.trim();
    navigator.clipboard.writeText(text).then(function() {
        var originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check text-success"></i> Copied!';
        setTimeout(function() {
            btn.innerHTML = originalHtml;
        }, 2000);
    });
}
</script>
@endpush
@endsection
