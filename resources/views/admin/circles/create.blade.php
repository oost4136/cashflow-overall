@extends('layouts.app')

@section('title', 'Create Circle - Admin')

@section('content')
<h4 class="mb-4"><i class="fas fa-cog"></i> Create New Circle</h4>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.circles.store') }}">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Circle Name</label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name') }}" required placeholder="e.g., Monthly Savings Group A">
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"
                                  placeholder="Describe the purpose of this circle">{{ old('description') }}</textarea>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Contribution Amount (₦)</label>
                            <input type="number" name="contribution_amount" class="form-control @error('contribution_amount') is-invalid @enderror"
                                   value="{{ old('contribution_amount') }}" min="100" step="100" required>
                            @error('contribution_amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Max Members</label>
                            <input type="number" name="max_members" id="max_members" class="form-control @error('max_members') is-invalid @enderror"
                                   value="{{ old('max_members', 10) }}" min="2" max="50" required oninput="updateAccumulationInfo()">
                            @error('max_members')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Total payout positions in this circle. You can add all members yourself.</small>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Cycle Frequency</label>
                            <select name="cycle_frequency" id="cycle_frequency" class="form-select @error('cycle_frequency') is-invalid @enderror" required>
                                <option value="daily" {{ old('cycle_frequency') === 'daily' ? 'selected' : '' }}>Daily</option>
                                <option value="weekly" {{ old('cycle_frequency') === 'weekly' ? 'selected' : '' }}>Weekly</option>
                                <option value="biweekly" {{ old('cycle_frequency') === 'biweekly' ? 'selected' : '' }}>Bi-weekly</option>
                                <option value="monthly" {{ old('cycle_frequency', 'monthly') === 'monthly' ? 'selected' : '' }}>Monthly</option>
                                <option value="custom" {{ old('cycle_frequency') === 'custom' ? 'selected' : '' }}>Custom</option>
                            </select>
                            @error('cycle_frequency')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6" id="customDaysGroup" style="{{ old('cycle_frequency') !== 'custom' ? 'display:none;' : '' }}">
                            <label class="form-label">Cycle Interval (Days)</label>
                            <input type="number" name="custom_cycle_days" id="custom_cycle_days"
                                   class="form-control @error('custom_cycle_days') is-invalid @enderror"
                                   value="{{ old('custom_cycle_days') }}" min="1" max="365"
                                   placeholder="e.g., 3">
                            @error('custom_cycle_days')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-3">
                            <label class="form-label">Penalty</label>
                            <select name="penalty_type" id="penalty_type" class="form-select mb-2 @error('penalty_type') is-invalid @enderror">
                                <option value="none" {{ old('penalty_type') === 'none' ? 'selected' : '' }}>None</option>
                                <option value="flat" {{ old('penalty_type') === 'flat' ? 'selected' : '' }}>Flat Amount (₦)</option>
                                <option value="rate" {{ old('penalty_type', 'rate') === 'rate' ? 'selected' : '' }}>Rate (%)</option>
                            </select>
                            @error('penalty_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div id="penalty_rate_wrap" style="{{ old('penalty_type', 'rate') !== 'rate' ? 'display:none;' : '' }} margin-bottom: 0.25rem;">
                                <input type="number" name="penalty_rate" class="form-control form-control-sm @error('penalty_rate') is-invalid @enderror"
                                       value="{{ old('penalty_rate', 10) }}" min="0" max="100" step="0.5" placeholder="Penalty %">
                                @error('penalty_rate')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div id="penalty_amount_wrap" style="{{ old('penalty_type') !== 'flat' ? 'display:none;' : '' }} margin-bottom: 0.25rem;">
                                <input type="number" name="penalty_amount" class="form-control form-control-sm @error('penalty_amount') is-invalid @enderror"
                                       value="{{ old('penalty_amount') }}" min="0" step="50" placeholder="Flat amount (₦)">
                                @error('penalty_amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <small class="text-muted">Deducted for missed contributions.</small>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Commission</label>
                            <select name="commission_type" id="commission_type" class="form-select mb-2 @error('commission_type') is-invalid @enderror">
                                <option value="none" {{ old('commission_type') === 'none' ? 'selected' : '' }}>None</option>
                                <option value="flat" {{ old('commission_type') === 'flat' ? 'selected' : '' }}>Flat Amount (₦)</option>
                                <option value="rate" {{ old('commission_type', 'rate') === 'rate' ? 'selected' : '' }}>Rate (%)</option>
                            </select>
                            @error('commission_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div id="commission_rate_wrap" style="{{ old('commission_type', 'rate') !== 'rate' ? 'display:none;' : '' }} margin-bottom: 0.25rem;">
                                <input type="number" name="commission_rate" class="form-control form-control-sm @error('commission_rate') is-invalid @enderror"
                                       value="{{ old('commission_rate', 0) }}" min="0" max="50" step="0.5" placeholder="Commission %">
                                @error('commission_rate')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div id="commission_amount_wrap" style="{{ old('commission_type') !== 'flat' ? 'display:none;' : '' }} margin-bottom: 0.25rem;">
                                <input type="number" name="commission_amount" class="form-control form-control-sm @error('commission_amount') is-invalid @enderror"
                                       value="{{ old('commission_amount') }}" min="0" step="50" placeholder="Flat amount (₦)">
                                @error('commission_amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <small class="text-muted">Platform fee on each payout.</small>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Payout Every N Cycles</label>
                            <input type="number" name="payout_every_n_cycles" id="payout_every_n_cycles"
                                   class="form-control @error('payout_every_n_cycles') is-invalid @enderror"
                                   value="{{ old('payout_every_n_cycles', 1) }}" min="1" max="365">
                            @error('payout_every_n_cycles')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted" id="accumulationInfo">
                                1 = payout every cycle. 10 = accumulate 10 cycles, then lump sum payout.
                            </small>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Start Date</label>
                            <input type="date" name="start_date" class="form-control @error('start_date') is-invalid @enderror"
                                   value="{{ old('start_date') }}">
                            @error('start_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Create Circle
                        </button>
                        <a href="{{ route('admin.circles.index') }}" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.getElementById('cycle_frequency').addEventListener('change', function() {
    document.getElementById('customDaysGroup').style.display = this.value === 'custom' ? '' : 'none';
});

function toggleFeeFields(prefix) {
    var select = document.getElementById(prefix + '_type');
    var val = select ? select.value : '';
    var rateWrap = document.getElementById(prefix + '_rate_wrap');
    var amountWrap = document.getElementById(prefix + '_amount_wrap');
    if (rateWrap) rateWrap.style.display = val === 'rate' ? '' : 'none';
    if (amountWrap) amountWrap.style.display = val === 'flat' ? '' : 'none';
}

['penalty', 'commission'].forEach(function (prefix) {
    var select = document.getElementById(prefix + '_type');
    if (!select) return;
    select.addEventListener('change', function () { toggleFeeFields(prefix); });
    toggleFeeFields(prefix);
});

function updateAccumulationInfo() {
    var payoutEveryN = parseInt(document.getElementById('payout_every_n_cycles').value) || 1;
    var maxMembers = parseInt(document.getElementById('max_members').value) || 2;
    var contribution = parseFloat(document.querySelector('input[name="contribution_amount"]').value) || 0;
    var info = document.getElementById('accumulationInfo');

    if (payoutEveryN <= 1) {
        info.textContent = '1 = payout every cycle. Set higher to accumulate cycles then pay a lump sum.';
    } else {
        var totalCycles = maxMembers * payoutEveryN;
        var lumpSum = contribution * maxMembers * payoutEveryN;
        info.textContent = payoutEveryN + ' cycles × ₦' + contribution.toLocaleString() + ' × ' + maxMembers + ' members = ₦' + lumpSum.toLocaleString() + ' lump sum payout. Total: ' + totalCycles + ' cycles.';
    }
}

document.getElementById('max_members').addEventListener('input', function() {
    updateAccumulationInfo();
});
document.getElementById('custom_cycle_days').addEventListener('input', updateAccumulationInfo);
document.getElementById('payout_every_n_cycles').addEventListener('input', updateAccumulationInfo);
document.querySelector('input[name="contribution_amount"]').addEventListener('input', updateAccumulationInfo);

updateAccumulationInfo();
</script>
@endpush
@endsection
