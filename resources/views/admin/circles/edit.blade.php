@extends('layouts.app')

@section('title', 'Edit Circle - Admin')

@section('content')
<h4 class="mb-4"><i class="fas fa-edit"></i> Edit Circle: {{ $circle->name }}</h4>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.circles.update', $circle) }}">
                    @csrf @method('PUT')

                    <div class="mb-3">
                        <label class="form-label">Circle Name</label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $circle->name) }}" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3">{{ old('description', $circle->description) }}</textarea>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Contribution Amount (₦)</label>
                            <input type="number" name="contribution_amount" class="form-control @error('contribution_amount') is-invalid @enderror"
                                   value="{{ old('contribution_amount', $circle->contribution_amount) }}" min="100" step="100" required>
                            @error('contribution_amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Max Members</label>
                            <input type="number" name="max_members" class="form-control @error('max_members') is-invalid @enderror"
                                   value="{{ old('max_members', $circle->max_members) }}" min="2" max="50" required
                                   {{ $circle->members()->count() > 0 ? 'readonly' : '' }}>
                            @error('max_members')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            @if($circle->members()->count() > 0)
                                <small class="text-muted">Cannot reduce below {{ $circle->members()->count() }} existing members.</small>
                            @endif
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Cycle Frequency</label>
                            <select name="cycle_frequency" id="cycle_frequency" class="form-select @error('cycle_frequency') is-invalid @enderror" required
                                    {{ $circle->status === 'active' ? 'disabled' : '' }}>
                                <option value="daily" {{ old('cycle_frequency', $circle->cycle_frequency) === 'daily' ? 'selected' : '' }}>Daily</option>
                                <option value="weekly" {{ old('cycle_frequency', $circle->cycle_frequency) === 'weekly' ? 'selected' : '' }}>Weekly</option>
                                <option value="biweekly" {{ old('cycle_frequency', $circle->cycle_frequency) === 'biweekly' ? 'selected' : '' }}>Bi-weekly</option>
                                <option value="monthly" {{ old('cycle_frequency', $circle->cycle_frequency) === 'monthly' ? 'selected' : '' }}>Monthly</option>
                                <option value="custom" {{ old('cycle_frequency', $circle->cycle_frequency) === 'custom' ? 'selected' : '' }}>Custom</option>
                            </select>
                            @if($circle->status === 'active')
                                <small class="text-muted">Cannot change frequency while circle is active.</small>
                            @endif
                            @error('cycle_frequency')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6" id="customDaysGroup" style="{{ old('cycle_frequency', $circle->cycle_frequency) !== 'custom' ? 'display:none;' : '' }}">
                            <label class="form-label">Cycle Interval (Days)</label>
                            <input type="number" name="custom_cycle_days" id="custom_cycle_days"
                                   class="form-control @error('custom_cycle_days') is-invalid @enderror"
                                   value="{{ old('custom_cycle_days', $circle->custom_cycle_days) }}" min="1" max="365">
                            @error('custom_cycle_days')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Penalty</label>
                            @php
                                $penaltyType = old('penalty_type', $circle->penalty_type ?? 'rate');
                                $commissionType = old('commission_type', $circle->commission_type ?? 'rate');
                            @endphp
                            <select name="penalty_type" id="penalty_type" class="form-select mb-2 @error('penalty_type') is-invalid @enderror">
                                <option value="none" {{ $penaltyType === 'none' ? 'selected' : '' }}>None</option>
                                <option value="flat" {{ $penaltyType === 'flat' ? 'selected' : '' }}>Flat Amount (₦)</option>
                                <option value="rate" {{ $penaltyType === 'rate' ? 'selected' : '' }}>Rate (%)</option>
                            </select>
                            @error('penalty_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div id="penalty_rate_wrap" style="{{ $penaltyType !== 'rate' ? 'display:none;' : '' }} margin-bottom: 0.25rem;">
                                <input type="number" name="penalty_rate" class="form-control form-control-sm @error('penalty_rate') is-invalid @enderror"
                                       value="{{ old('penalty_rate', $circle->penalty_rate * 100) }}" min="0" max="100" step="0.5" placeholder="Penalty %">
                                @error('penalty_rate')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div id="penalty_amount_wrap" style="{{ $penaltyType !== 'flat' ? 'display:none;' : '' }} margin-bottom: 0.25rem;">
                                <input type="number" name="penalty_amount" class="form-control form-control-sm @error('penalty_amount') is-invalid @enderror"
                                       value="{{ old('penalty_amount', $circle->penalty_amount) }}" min="0" step="50" placeholder="Flat amount (₦)">
                                @error('penalty_amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <small class="text-muted">Deducted for missed contributions.</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Commission</label>
                            <select name="commission_type" id="commission_type" class="form-select mb-2 @error('commission_type') is-invalid @enderror">
                                <option value="none" {{ $commissionType === 'none' ? 'selected' : '' }}>None</option>
                                <option value="flat" {{ $commissionType === 'flat' ? 'selected' : '' }}>Flat Amount (₦)</option>
                                <option value="rate" {{ $commissionType === 'rate' ? 'selected' : '' }}>Rate (%)</option>
                            </select>
                            @error('commission_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div id="commission_rate_wrap" style="{{ $commissionType !== 'rate' ? 'display:none;' : '' }} margin-bottom: 0.25rem;">
                                <input type="number" name="commission_rate" class="form-control form-control-sm @error('commission_rate') is-invalid @enderror"
                                       value="{{ old('commission_rate', $circle->commission_rate * 100) }}" min="0" max="50" step="0.5" placeholder="Commission %">
                                @error('commission_rate')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div id="commission_amount_wrap" style="{{ $commissionType !== 'flat' ? 'display:none;' : '' }} margin-bottom: 0.25rem;">
                                <input type="number" name="commission_amount" class="form-control form-control-sm @error('commission_amount') is-invalid @enderror"
                                       value="{{ old('commission_amount', $circle->commission_amount) }}" min="0" step="50" placeholder="Flat amount (₦)">
                                @error('commission_amount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <small class="text-muted">Platform fee on each payout.</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Start Date</label>
                            <input type="date" name="start_date" class="form-control @error('start_date') is-invalid @enderror"
                                   value="{{ old('start_date', $circle->start_date?->format('Y-m-d')) }}">
                            @error('start_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">End Date</label>
                            <input type="date" name="end_date" class="form-control @error('end_date') is-invalid @enderror"
                                   value="{{ old('end_date', $circle->end_date?->format('Y-m-d')) }}">
                            @error('end_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                        <a href="{{ route('admin.circles.show', $circle) }}" class="btn btn-outline-secondary">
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
</script>
@endpush
@endsection
