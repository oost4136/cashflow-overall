@extends('layouts.app')

@section('title', 'Circle Details - Admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">{{ $circle->name }}</h4>
        <span class="badge bg-{{ $circle->getStatusBadgeClass() }}">
            {{ $circle->getStatusLabel() }}
        </span>
        <span class="badge bg-info">{{ $circle->getFrequencyLabel() }}</span>
    </div>
    <div class="btn-group">
        @if(in_array($circle->status, ['pending', 'paused']))
            <a href="{{ route('admin.circles.edit', $circle) }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-edit"></i> Edit
            </a>
        @endif
        @if(!$circle->isFull() && $circle->status !== 'completed')
            <a href="{{ route('admin.circles.import-form', $circle) }}" class="btn btn-outline-info btn-sm">
                <i class="fas fa-file-csv"></i> Import
            </a>
        @endif
        @if($circle->status === 'active')
            <form method="POST" action="{{ route('admin.circles.pause', $circle) }}">
                @csrf @method('PUT')
                <button class="btn btn-warning btn-sm"><i class="fas fa-pause"></i> Pause</button>
            </form>
        @endif
        @if($circle->status === 'paused')
            <form method="POST" action="{{ route('admin.circles.resume', $circle) }}">
                @csrf @method('PUT')
                <button class="btn btn-success btn-sm"><i class="fas fa-play"></i> Resume</button>
            </form>
        @endif
        @if(in_array($circle->status, ['pending', 'expired']) && $members->count() >= 1)
            <form method="POST" action="{{ route('admin.circles.activate', $circle) }}">
                @csrf @method('PUT')
                <button class="btn btn-{{ $circle->status === 'expired' ? 'danger' : 'primary' }} btn-sm">
                    <i class="fas fa-{{ $circle->status === 'expired' ? 'exclamation-triangle' : 'check' }}"></i>
                    {{ $circle->status === 'expired' ? 'Reactivate Circle' : 'Activate' }}
                </button>
            </form>
        @endif
        <a href="{{ route('admin.circles.export', $circle) }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-download"></i> Export
        </a>
        @if($circle->status === 'active')
            <form method="POST" action="{{ route('admin.circles.emergency-payout', $circle) }}" onsubmit="return confirm('Process payout for the current round? If no member is due, the round will just be advanced.');">
                @csrf
                <button class="btn btn-danger btn-sm"><i class="fas fa-bolt"></i> Process Payout / Advance Round</button>
            </form>
        @endif
        @if($circle->status !== 'active')
            <form method="POST" action="{{ route('admin.circles.destroy', $circle) }}" onsubmit="return confirm('Are you sure you want to delete this circle? This cannot be undone.');">
                @csrf @method('DELETE')
                <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i> Delete</button>
            </form>
        @endif
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3 text-center" style="border-radius: 12px;">
            <h3 style="color: var(--primary);">₦{{ number_format($circle->contribution_amount, 2) }}</h3>
            <p class="text-muted mb-0">Per Member/Cycle</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3 text-center" style="border-radius: 12px;">
            <h3 style="color: var(--accent);">₦{{ number_format($circle->getTotalContributionPerCycle(), 2) }}</h3>
            <p class="text-muted mb-0">Total Pool</p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3 text-center" style="border-radius: 12px;">
            <h3>{{ $members->sum('slots_count') }}/{{ $circle->max_members }}</h3>
            <p class="text-muted mb-0">Slots</p>
            @if($circle->status === 'pending')
            <small class="text-muted">{{ $circle->getSlotsRemaining() }} slot(s) remaining to fill</small>
            @else
            <small class="text-muted">Round {{ $circle->current_cycle }} of {{ $circle->getTotalCycles() }}</small>
            @endif
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm p-3 text-center" style="border-radius: 12px;">
            <h3>{{ $circle->current_cycle }}</h3>
            <p class="text-muted mb-0">Current Cycle</p>
        </div>
    </div>
</div>

@if($circle->start_date || $circle->end_date)
<div class="row g-4 mb-4">
    @if($circle->start_date)
    <div class="col-md-6">
        <div class="card border-0 shadow-sm p-3" style="border-radius: 12px; border-left: 4px solid #2563eb;">
            <p class="text-muted mb-1"><i class="fas fa-calendar-alt me-1"></i> Start Date</p>
            <h5 class="mb-0">{{ $circle->start_date->format('M d, Y') }}</h5>
        </div>
    </div>
    @endif
    @if($circle->end_date)
    <div class="col-md-6">
        <div class="card border-0 shadow-sm p-3" style="border-radius: 12px; border-left: 4px solid #ef4444;">
            <p class="text-muted mb-1"><i class="fas fa-calendar-check me-1"></i> End Date</p>
            <h5 class="mb-0">{{ $circle->end_date->format('M d, Y') }}</h5>
        </div>
    </div>
    @endif
</div>
@endif

<div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Members</h5>
        @if(!$circle->isFull() && $circle->status !== 'completed')
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addMemberModal">
                <i class="fas fa-plus"></i> Add Member
            </button>
        @endif
    </div>
    <div class="card-body">
        <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Group</th>
                                <th>Slots</th>
                                <th>Contribution</th>
                                <th>Bank Account</th>
                                <th>Status</th>
                                <th>This Cycle</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($members as $member)
                            <tr>
                                <td>{{ $member->getPositionRangeLabel() }}</td>
                                <td>{{ $member->user->name }}</td>
                                <td>{{ $member->user->email }}</td>
                                <td>
                                    <span class="badge bg-{{ $member->group_type === 'admin' ? 'primary' : 'success' }}">
                                        <i class="fas fa-{{ $member->group_type === 'admin' ? 'user-shield' : 'user-plus' }} me-1"></i>
                                        {{ ucfirst($member->group_type) }}
                                    </span>
                                </td>
                                <td>{{ $member->slots_count }}</td>
                                <td>₦{{ number_format($member->slots_count * $circle->contribution_amount, 2) }}</td>
                                <td>
                                    @php
                                        $bank = $member->user->bankAccounts()->where('is_default', true)->first() ?? $member->user->bankAccounts()->first();
                                    @endphp
                                    @if($bank)
                                        <small>{{ $bank->bank_name }}<br>{{ $bank->account_name }} - {{ $bank->account_number }}</small>
                                    @else
                                        <small class="text-muted">--</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-{{ $member->status === 'active' ? 'success' : 'danger' }}">
                                        {{ ucfirst($member->status) }}
                                    </span>
                                </td>
                                <td>
                                    @php
                                        $isPaid = in_array($member->user_id, $paidUserIds);
                                    @endphp
                                    @if($circle->status === 'active')
                                        @if($isPaid)
                                            <span class="badge bg-success"><i class="fas fa-check me-1"></i>Paid</span>
                                        @else
                                            <span class="badge bg-warning text-dark"><i class="fas fa-clock me-1"></i>Due</span>
                                        @endif
                                    @else
                                        <span class="text-muted">--</span>
                                    @endif
                                </td>
                        <td>
                            @if($member->status === 'active')
                                <button type="button" class="btn btn-sm btn-outline-primary mb-1" data-bs-toggle="modal"
                                        data-bs-target="#positionModal" data-member-id="{{ $member->id }}"
                                        data-member-name="{{ $member->user->name }}" data-current="{{ $member->payout_order }}"
                                        data-action="{{ route('admin.circles.assignPosition', [$circle, $member]) }}">
                                    <i class="fas fa-sort-numeric-down me-1"></i> Position
                                </button>
                            @endif
                            @if($circle->status === 'active' && $member->status === 'active')
                                <button class="btn btn-sm btn-success mb-1" data-bs-toggle="modal" data-bs-target="#payModal{{ $member->id }}"
                                    @if($isPaid) disabled title="Already paid this cycle" @else title="Pay on behalf" @endif>
                                    <i class="fas fa-wallet me-1"></i> Pay
                                </button>
                                <button class="btn btn-sm btn-outline-info mb-1" data-bs-toggle="modal" data-bs-target="#historyModal{{ $member->id }}">
                                    <i class="fas fa-history me-1"></i> Payments
                                </button>
                            @else
                                <button class="btn btn-sm btn-outline-info mb-1" data-bs-toggle="modal" data-bs-target="#historyModal{{ $member->id }}">
                                    <i class="fas fa-history me-1"></i> Payments
                                </button>
                            @endif
                            <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#replaceModal{{ $member->id }}">
                                <i class="fas fa-exchange-alt"></i>
                            </button>
                            @if($member->status === 'active' && $member->user_id !== $circle->current_payout_member_id)
                                <form method="POST" action="{{ route('admin.circles.removeMember', [$circle, $member]) }}" class="d-inline" onsubmit="return confirm('Remove this member from the circle?');">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger"><i class="fas fa-user-minus"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>

                    <div class="modal fade" id="payModal{{ $member->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Pay for {{ $member->user->name }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <p class="mb-1">
                                        Due for Round {{ $circle->current_cycle }}:
                                        <strong>₦{{ number_format($member->slots_count * $circle->contribution_amount, 2) }}</strong>
                                    </p>
                                    <p class="text-muted small">
                                        Wallet balance: ₦{{ number_format($member->user->wallet->available_balance ?? 0, 2) }}
                                    </p>
                                    <hr>
                                    <form method="POST" action="{{ route('admin.circles.payMember', [$circle, $member]) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-success w-100 mb-2">
                                            <i class="fas fa-wallet me-1"></i> Deduct from Wallet
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.circles.recordPayment', [$circle, $member]) }}">
                                        @csrf
                                        <div class="input-group mb-2">
                                            <input type="text" name="reference" class="form-control" placeholder="Optional reference (e.g. cash deposit)">
                                        </div>
                                        <button type="submit" class="btn btn-outline-success w-100">
                                            <i class="fas fa-hand-holding-usd me-1"></i> Record as Received (Offline)
                                        </button>
                                    </form>
                                    <small class="text-muted d-block mt-2">
                                        <i class="fas fa-info-circle me-1"></i>
                                        "Deduct from Wallet" moves money from the member's wallet. "Record as Received" logs a payment taken outside the wallet (cash/bank) without touching it.
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal fade" id="historyModal{{ $member->id }}" tabindex="-1">
                        <div class="modal-dialog modal-lg modal-dialog-scrollable">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Payments — {{ $member->user->name }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    @php
                                        $memberLedger = $memberLedgers[$member->user_id] ?? collect();
                                    @endphp
                                    @if($memberLedger->isEmpty())
                                        <p class="text-muted text-center py-3">No payments yet.</p>
                                    @else
                                        <div class="table-responsive">
                                            <table class="table table-sm table-hover mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>Date</th>
                                                        <th>Round</th>
                                                        <th>Type</th>
                                                        <th>Method</th>
                                                        <th>Amount</th>
                                                        <th>Reference</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($memberLedger as $entry)
                                                    <tr>
                                                        <td>{{ $entry->created_at->format('M d, Y g:i A') }}</td>
                                                        <td>#{{ $entry->cycle_number }}</td>
                                                        <td>
                                                            @php
                                                                $typeLabel = match ($entry->type) {
                                                                    'contribution' => 'Payment',
                                                                    'payout' => 'Collection',
                                                                    'penalty' => 'Penalty',
                                                                    default => ucfirst($entry->type),
                                                                };
                                                                $typeColor = match ($entry->type) {
                                                                    'contribution' => 'primary',
                                                                    'payout' => 'success',
                                                                    'penalty' => 'warning',
                                                                    default => 'secondary',
                                                                };
                                                            @endphp
                                                            <span class="badge bg-{{ $typeColor }}">{{ $typeLabel }}</span>
                                                        </td>
                                                        <td>
                                                            @if($entry->method)
                                                                @php
                                                                    $methodMap = [
                                                                        'wallet' => ['Wallet', 'info'],
                                                                        'auto' => ['Auto', 'secondary'],
                                                                        'admin' => ['Admin', 'primary'],
                                                                        'offline' => ['Offline', 'dark'],
                                                                    ];
                                                                    [$methodLabel, $methodColor] = $methodMap[$entry->method] ?? [ucfirst($entry->method), 'secondary'];
                                                                @endphp
                                                                <span class="badge bg-{{ $methodColor }}">{{ $methodLabel }}</span>
                                                            @else
                                                                <span class="text-muted">--</span>
                                                            @endif
                                                        </td>
                                                        <td class="{{ in_array($entry->type, ['contribution', 'penalty']) ? 'text-danger' : 'text-success' }}">
                                                            ₦{{ number_format($entry->amount, 2) }}
                                                        </td>
                                                        <td><code class="small">{{ $entry->reference }}</code></td>
                                                    </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal fade" id="replaceModal{{ $member->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST" action="{{ route('admin.circles.replace', $circle) }}">
                                    @csrf @method('PUT')
                                    <div class="modal-header">
                                        <h5 class="modal-title">Replace Member</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="member_id" value="{{ $member->id }}">
                                        <p>Replacing: <strong>{{ $member->user->name }}</strong></p>
                                        <div class="mb-3">
                                            <label class="form-label">New User ID</label>
                                            <input type="number" name="new_user_id" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="submit" class="btn btn-warning">Replace Member</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mt-4" style="border-radius: 12px;">
    <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5 class="mb-0"><i class="fas fa-hand-holding-usd me-2 text-success"></i> Payouts</h5>
        @if($payouts->isNotEmpty())
        <div class="d-flex gap-2">
            @php
                $pendingCount = $payouts->filter(fn ($p) => $p->isPending())->count();
                $totalPaid = $payouts->where('status', 'completed')->sum('amount');
            @endphp
            <span class="badge bg-warning text-dark"><i class="fas fa-hourglass-half me-1"></i> {{ $pendingCount }} Pending</span>
            <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> Total ₦{{ number_format($totalPaid, 2) }}</span>
        </div>
        @endif
    </div>
    <div class="card-body">
        @if($payouts->isEmpty())
            <div class="text-center py-4">
                <i class="fas fa-hand-holding-usd fa-3x text-muted mb-2" style="opacity: 0.5;"></i>
                <p class="text-muted mb-1">No payouts recorded for this circle yet.</p>
                <small class="text-muted">Payouts will appear here once a round is processed.</small>
            </div>
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Round</th>
                            <th>Member</th>
                            <th class="text-end">Amount</th>
                            <th>Bank Account</th>
                            <th>Status</th>
                            <th>Reference</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payouts as $payout)
                        @php
                            $bank = $payout->user->bankAccounts->firstWhere('is_default', true) ?? $payout->user->bankAccounts->first();
                        @endphp
                        <tr>
                            <td>#{{ $payout->cycle_number }}</td>
                            <td>
                                <div class="fw-semibold">{{ $payout->user->name }}</div>
                                <small class="text-muted">{{ $payout->user->email }}</small>
                            </td>
                            <td class="text-end fw-semibold">₦{{ number_format($payout->amount, 2) }}</td>
                            <td>
                                @if($bank)
                                    <small>{{ $bank->bank_name }} · {{ $bank->getMaskedNumber() }}</small>
                                @else
                                    <small class="text-muted">--</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $payout->isPending() ? 'warning' : 'success' }}">
                                    {{ ucfirst($payout->status) }}
                                </span>
                                @if($payout->paid_at)
                                    <small class="d-block text-muted">{{ $payout->paid_at->format('M d, Y g:i A') }}</small>
                                @endif
                            </td>
                            <td><code class="small">{{ $payout->reference ?? '—' }}</code></td>
                            <td class="text-end">
                                @if($payout->isPending())
                                <button type="button" class="btn btn-sm btn-outline-success"
                                        data-bs-toggle="modal" data-bs-target="#markPayoutModal"
                                        data-action="{{ route('admin.circles.mark-payout-paid', [$circle, $payout]) }}"
                                        data-member="{{ $payout->user->name }}"
                                        data-amount="{{ number_format($payout->amount, 2) }}"
                                        data-bank="{{ $bank ? $bank->bank_name . ' ' . $bank->account_number : '—' }}">
                                    <i class="fas fa-check me-1"></i> Mark Paid
                                </button>
                                @else
                                    <span class="text-success"><i class="fas fa-check-circle me-1"></i> Paid</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-md-none">
                @foreach($payouts as $payout)
                @php
                    $bank = $payout->user->bankAccounts->firstWhere('is_default', true) ?? $payout->user->bankAccounts->first();
                @endphp
                <div class="card mb-2 border" style="border-radius: 10px;">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <small class="text-muted">Round #{{ $payout->cycle_number }}</small>
                                <div class="fw-semibold">{{ $payout->user->name }}</div>
                                <div class="fw-semibold mt-1">₦{{ number_format($payout->amount, 2) }}</div>
                                @if($bank)
                                    <small class="text-muted d-block">{{ $bank->bank_name }} · {{ $bank->getMaskedNumber() }}</small>
                                @endif
                                @if($payout->reference)
                                    <small class="text-muted d-block">Ref: {{ $payout->reference }}</small>
                                @endif
                            </div>
                            <span class="badge bg-{{ $payout->isPending() ? 'warning' : 'success' }}">{{ ucfirst($payout->status) }}</span>
                        </div>
                        @if($payout->isPending())
                        <button type="button" class="btn btn-sm btn-outline-success mt-2"
                                data-bs-toggle="modal" data-bs-target="#markPayoutModal"
                                data-action="{{ route('admin.circles.mark-payout-paid', [$circle, $payout]) }}"
                                data-member="{{ $payout->user->name }}"
                                data-amount="{{ number_format($payout->amount, 2) }}"
                                data-bank="{{ $bank ? $bank->bank_name . ' ' . $bank->account_number : '—' }}">
                            <i class="fas fa-check me-1"></i> Mark Paid
                        </button>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

<div class="modal fade" id="markPayoutModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="markPayoutForm" action="">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Mark Payout Paid</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>
                        Sending <strong>₦<span id="markPayoutAmount"></span></strong> to
                        <strong id="markPayoutMember"></strong>
                        <span id="markPayoutBank" class="text-muted"></span>
                    </p>
                    <div class="mb-3">
                        <label class="form-label">Transfer Reference (optional)</label>
                        <input type="text" name="reference" class="form-control" placeholder="e.g. bank transfer reference">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Confirm Paid</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('markPayoutModal');
        if (!modal) return;
        modal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            if (!button) return;
            document.getElementById('markPayoutForm').setAttribute('action', button.getAttribute('data-action'));
            document.getElementById('markPayoutMember').textContent = button.getAttribute('data-member');
            document.getElementById('markPayoutAmount').textContent = button.getAttribute('data-amount');
            var bank = button.getAttribute('data-bank');
            document.getElementById('markPayoutBank').textContent = bank && bank !== '—' ? '(' + bank + ')' : '';
        });
    });
</script>
@endpush

<div class="modal fade" id="addMemberModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.circles.addMember', $circle) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Add Member to {{ $circle->name }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Select User</label>
                        <select name="user_id" class="form-select" required>
                            <option value="">-- Choose a user --</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                            @endforeach
                        </select>
                        <small class="text-muted">Choose a user to add to the circle</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Slots</label>
                        <input type="number" name="slots_count" id="addMemberSlots" class="form-control" value="1" min="1" max="{{ max(1, $circle->getSlotsRemaining()) }}" required>
                        <small class="text-muted">{{ $circle->getSlotsRemaining() }} slot(s) remaining</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payout Position</label>
                        <select name="payout_order" id="addMemberPosition" class="form-select">
                            <option value="">Auto-assign (highest free position)</option>
                        </select>
                        <small class="text-muted">Optional. Leave on auto to give them the next available turn.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Add Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="positionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="positionForm" action="">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Assign Payout Position</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-3">
                        Choose a payout position for
                        <strong id="positionMemberName"></strong>.
                        Selecting an occupied position swaps the two members.
                    </p>
                    <div class="mb-2">
                        <label class="form-label">Position</label>
                        <select name="position" id="positionSelect" class="form-select" required></select>
                    </div>
                    @if($circle->status === 'active')
                    <small class="text-muted d-block">
                        <i class="fas fa-info-circle me-1"></i>
                        Members who already collected (or are collecting now) cannot be moved.
                    </small>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Assign Position</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    var positionMap = @json($positionMap);
    var maxMembers = {{ (int) $circle->max_members }};

    function positionLabel(p) {
        return positionMap[p]
            ? '#' + p + ' — ' + positionMap[p].name + (positionMap[p].member_id ? '' : '')
            : '#' + p + ' — Empty';
    }

    function fillPositionSelect(selectEl, excludeMemberId, selected) {
        selectEl.innerHTML = '';
        for (var p = 1; p <= maxMembers; p++) {
            if (excludeMemberId && positionMap[p] && positionMap[p].member_id === excludeMemberId) continue;
            var opt = document.createElement('option');
            opt.value = p;
            opt.textContent = positionLabel(p);
            if (selected && parseInt(selected) === p) opt.selected = true;
            selectEl.appendChild(opt);
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        var positionModal = document.getElementById('positionModal');
        if (positionModal) {
            positionModal.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget;
                if (!button) return;
                var memberId = button.getAttribute('data-member-id');
                var memberName = button.getAttribute('data-member-name');
                var current = button.getAttribute('data-current');

                document.getElementById('positionMemberName').textContent = memberName;
                document.getElementById('positionForm').setAttribute('action', button.getAttribute('data-action'));
                fillPositionSelect(document.getElementById('positionSelect'), null, current);
            });
        }

        var addMemberModal = document.getElementById('addMemberModal');
        if (addMemberModal) {
            addMemberModal.addEventListener('show.bs.modal', function () {
                fillPositionSelect(document.getElementById('addMemberPosition'), null, null);
                var autoOpt = document.createElement('option');
                autoOpt.value = '';
                autoOpt.textContent = 'Auto-assign (highest free position)';
                autoOpt.selected = true;
                var sel = document.getElementById('addMemberPosition');
                sel.insertBefore(autoOpt, sel.firstChild);
            });
        }
    });
</script>
@endpush
@endsection
