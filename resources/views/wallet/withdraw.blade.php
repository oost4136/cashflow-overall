@extends('layouts.app')

@section('title', 'Withdraw to Bank - CashFlow Circle')

@section('content')
<h4 class="mb-4">Withdraw to Bank Account</h4>

@if($bankAccounts->isEmpty())
<div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
    <div class="card-body p-4 text-center">
        <i class="fas fa-university fa-3x mb-3 text-muted"></i>
        <h5>No Bank Account Added</h5>
        <p class="text-muted">You need to add a bank account before you can withdraw.</p>
        <a href="{{ route('wallet.bank-accounts') }}" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i> Add Bank Account
        </a>
    </div>
</div>
@else
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; border-left: 4px solid #2563eb;">
            <div class="card-body p-3 d-flex justify-content-between align-items-center">
                <div>
                    <p class="text-muted mb-1 small">Available Balance</p>
                    <h4 class="mb-0" style="color: #2563eb;">₦{{ number_format($wallet->available_balance, 2) }}</h4>
                </div>
                @if($feePercent > 0)
                <div class="text-end">
                    <p class="text-muted mb-1 small">Withdrawal Fee</p>
                    <h5 class="mb-0 text-warning">{{ $feePercent }}%</h5>
                </div>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3"><i class="fas fa-money-bill-wave me-2" style="color: var(--primary);"></i>Request Withdrawal</h5>

                <form method="POST" action="{{ route('wallet.withdraw.submit') }}" id="withdrawForm">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Amount <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">₦</span>
                            <input type="number" step="0.01" min="100" name="amount" id="amountInput"
                                   class="form-control @error('amount') is-invalid @enderror"
                                   value="{{ old('amount') }}" placeholder="e.g. 5000"
                                   max="{{ $wallet->available_balance }}" required>
                        </div>
                        @error('amount')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setWithdrawAmount(2000)">₦2,000</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setWithdrawAmount(5000)">₦5,000</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setWithdrawAmount(10000)">₦10,000</button>
                            <button type="button" class="btn btn-outline-primary btn-sm fw-bold" onclick="setWithdrawAmount({{ (float)$wallet->available_balance }})">All My Balance</button>
                        </div>
                        <div class="form-text">Minimum ₦100. Maximum ₦{{ number_format($wallet->available_balance, 2) }}.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Withdraw To <span class="text-danger">*</span></label>
                        <select name="bank_account_id" class="form-select @error('bank_account_id') is-invalid @enderror" required>
                            <option value="" selected disabled>Select bank account</option>
                            @foreach($bankAccounts as $account)
                                <option value="{{ $account->id }}" @selected(old('bank_account_id') == $account->id || (!old('bank_account_id') && $account->is_default))>
                                    {{ $account->bank_name }} - {{ $account->account_number }} ({{ $account->account_name }})
                                    {{ $account->is_default ? '★ Default' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('bank_account_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="bg-light p-3 rounded-3 mb-4" id="feeSummary" style="display: none;">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Amount</span>
                            <span id="summaryAmount">₦0.00</span>
                        </div>
                        @if($feePercent > 0)
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Fee ({{ $feePercent }}%)</span>
                            <span class="text-warning" id="summaryFee">-₦0.00</span>
                        </div>
                        @endif
                        <hr class="my-2">
                        <div class="d-flex justify-content-between fw-bold">
                            <span>You Receive</span>
                            <span style="color: var(--accent);" id="summaryNet">₦0.00</span>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100" id="submitBtn">
                        <i class="fas fa-paper-plane me-1"></i> Submit Withdrawal Request
                    </button>
                </form>
            </div>
        </div>

        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>
            <strong>How it works:</strong> Your balance is held immediately when you submit. An admin reviews your request and sends the money to your bank account. You'll be notified at every step.
        </div>
    </div>
</div>
@endif

<div class="card border-0 shadow-sm mt-4" style="border-radius: 12px;">
    <div class="card-header bg-white border-0 py-3">
        <h5 class="mb-0">My Withdrawal Requests</h5>
    </div>
    <div class="card-body">
        @if($withdrawalRequests->isEmpty())
            <p class="text-muted text-center py-4">No withdrawal requests yet.</p>
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Fee</th>
                            <th>You Receive</th>
                            <th>Bank</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($withdrawalRequests as $request)
                        <tr>
                            <td>{{ $request->created_at->format('M d, Y H:i') }}</td>
                            <td>₦{{ number_format($request->amount, 2) }}</td>
                            <td>@if($request->fee_amount > 0)₦{{ number_format($request->fee_amount, 2) }}@else Free @endif</td>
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
                                @if($request->isRejected() && $request->admin_note)
                                    <small class="d-block text-danger mt-1">{{ $request->admin_note }}</small>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-md-none">
                @foreach($withdrawalRequests as $request)
                <div class="card mb-2 border" style="border-radius: 10px;">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong>₦{{ number_format($request->net_amount, 2) }}</strong>
                            @php
                                $badge = match($request->status) {
                                    'pending' => 'warning',
                                    'approved' => 'info',
                                    'paid' => 'success',
                                    default => 'danger',
                                };
                            @endphp
                            <span class="badge bg-{{ $badge }}">{{ ucfirst($request->status) }}</span>
                        </div>
                        <div class="text-muted small mt-1">
                            {{ $request->created_at->format('M d, Y H:i') }} → {{ $request->bank_name }} {{ $request->account_number }}
                        </div>
                        @if($request->isRejected() && $request->admin_note)
                            <small class="text-danger d-block mt-1">{{ $request->admin_note }}</small>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    window.setWithdrawAmount = function(val) {
        var input = document.getElementById('amountInput');
        if (!input) return;
        input.value = val;
        input.dispatchEvent(new Event('input'));
    };

    var feePercent = {{ $feePercent }};
    var summary = document.getElementById('feeSummary');
    var summaryAmount = document.getElementById('summaryAmount');
    var summaryFee = document.getElementById('summaryFee');
    var summaryNet = document.getElementById('summaryNet');

    function formatNaira(n) {
        return '₦' + Number(n).toLocaleString('en-NG', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    function updateSummary() {
        var amount = parseFloat(amountInput.value) || 0;
        if (amount <= 0) {
            summary.style.display = 'none';
            return;
        }
        var fee = amount * feePercent / 100;
        var net = amount - fee;
        summary.style.display = 'block';
        summaryAmount.textContent = formatNaira(amount);
        if (summaryFee) summaryFee.textContent = '-' + formatNaira(fee);
        summaryNet.textContent = formatNaira(net);
    }

    amountInput.addEventListener('input', updateSummary);
    updateSummary();
});
</script>
@endpush
