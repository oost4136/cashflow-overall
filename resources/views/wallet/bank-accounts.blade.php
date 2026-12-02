@extends('layouts.app')

@section('title', 'Bank Accounts - CashFlow Circle')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">Bank Accounts</h4>
        <small class="text-muted">Where we send your circle payouts.</small>
    </div>
    <a href="{{ route('wallet.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-arrow-left"></i> Wallet
    </a>
</div>

@if($bankAccounts->isEmpty())
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
        <div class="card-body text-center py-5">
            <i class="fas fa-university fa-3x text-muted mb-3"></i>
            <h5>No bank account yet</h5>
            <p class="text-muted">Add a bank account so we can send your circle payout to it.</p>
        </div>
    </div>
@else
    <div class="row g-3 mb-4">
        @foreach($bankAccounts as $account)
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h5 class="mb-1">{{ $account->bank_name }}</h5>
                            <p class="mb-1 fw-semibold">{{ $account->account_name }}</p>
                            <p class="text-muted mb-0">{{ $account->getMaskedNumber() }}</p>
                        </div>
                        @if($account->is_default)
                            <span class="badge bg-primary">Default</span>
                        @endif
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        @if(!$account->is_default)
                            <form method="POST" action="{{ route('wallet.bank-accounts.default', $account) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-check-circle me-1"></i> Make Default
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('wallet.bank-accounts.delete', $account) }}"
                              onsubmit="return confirm('Remove this bank account?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="fas fa-trash me-1"></i> Remove
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
@endif

<div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-header bg-white border-0 py-3">
        <h5 class="mb-0">Add Bank Account</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('wallet.bank-accounts.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Bank Name</label>
                    <input type="text" name="bank_name" class="form-control" placeholder="e.g. GTBank" required value="{{ old('bank_name') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Account Name</label>
                    <input type="text" name="account_name" class="form-control" placeholder="Name on the account" required value="{{ old('account_name') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Account Number</label>
                    <input type="text" name="account_number" class="form-control" placeholder="10-digit NUBAN" maxlength="12" required value="{{ old('account_number') }}">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i> Add Bank Account
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
