@extends('layouts.app')

@section('title', 'Payment Accounts - Admin')

@section('content')
<h4 class="mb-4"><i class="fas fa-university"></i> Payment Accounts</h4>
<p class="text-muted">These are the bank accounts members can transfer to when funding their wallet.</p>

<div class="row g-4">
    <div class="col-md-5">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3">Add New Account</h5>
                <form method="POST" action="{{ route('admin.payment-accounts.store') }}">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Bank Name <span class="text-danger">*</span></label>
                        <input type="text" name="bank_name" class="form-control @error('bank_name') is-invalid @enderror"
                               value="{{ old('bank_name') }}" placeholder="e.g. GTBank" required>
                        @error('bank_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Account Name <span class="text-danger">*</span></label>
                        <input type="text" name="account_name" class="form-control @error('account_name') is-invalid @enderror"
                               value="{{ old('account_name') }}" placeholder="e.g. CashFlow Circle Ltd" required>
                        @error('account_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Account Number <span class="text-danger">*</span></label>
                        <input type="text" name="account_number" class="form-control @error('account_number') is-invalid @enderror"
                               value="{{ old('account_number') }}" placeholder="e.g. 0123456789" required>
                        @error('account_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActive" checked>
                        <label class="form-check-label" for="isActive">Active (visible to members)</label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-plus"></i> Add Account
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-7">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Bank</th>
                                <th>Account Name</th>
                                <th>Account Number</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($paymentAccounts as $account)
                            <tr>
                                <td>{{ $account->bank_name }}</td>
                                <td>{{ $account->account_name }}</td>
                                <td>{{ $account->account_number }}</td>
                                <td>
                                    <span class="badge bg-{{ $account->is_active ? 'success' : 'secondary' }}">
                                        {{ $account->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#edit-{{ $account->id }}">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form method="POST" action="{{ route('admin.payment-accounts.toggle', $account) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-{{ $account->is_active ? 'warning' : 'success' }}" title="{{ $account->is_active ? 'Deactivate' : 'Activate' }}">
                                            <i class="fas fa-{{ $account->is_active ? 'eye-slash' : 'eye' }}"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.payment-accounts.destroy', $account) }}" class="d-inline"
                                          onsubmit="return confirm('Delete this payment account?');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <tr class="collapse" id="edit-{{ $account->id }}">
                                <td colspan="5" class="bg-light">
                                    <form method="POST" action="{{ route('admin.payment-accounts.update', $account) }}" class="row g-2 align-items-end">
                                        @csrf @method('PUT')
                                        <div class="col-md-3">
                                            <input type="text" name="bank_name" class="form-control form-control-sm" value="{{ $account->bank_name }}" required>
                                        </div>
                                        <div class="col-md-4">
                                            <input type="text" name="account_name" class="form-control form-control-sm" value="{{ $account->account_name }}" required>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="text" name="account_number" class="form-control form-control-sm" value="{{ $account->account_number }}" required>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editActive-{{ $account->id }}" {{ $account->is_active ? 'checked' : '' }}>
                                                <label class="form-check-label" for="editActive-{{ $account->id }}">Active</label>
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-primary mt-1">Save</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No payment accounts yet. Add one to the left.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
