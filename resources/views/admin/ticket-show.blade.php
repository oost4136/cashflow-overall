@extends('layouts.app')

@section('title', 'Ticket #' . $ticket->id . ' - Admin')

@section('content')
<div class="mb-3">
    <a href="{{ route('admin.tickets') }}" class="text-decoration-none">
        <i class="fas fa-arrow-left me-1"></i> Back to Tickets
    </a>
</div>

<div class="row g-4">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0">#{{ $ticket->id }} — {{ $ticket->subject }}</h5>
                <span class="badge bg-{{ match($ticket->status) {
                    'open' => 'primary',
                    'in_progress' => 'warning',
                    'resolved' => 'success',
                    'closed' => 'secondary',
                    default => 'secondary',
                } }}">
                    {{ \App\Models\SupportTicket::getStatusLabel()[$ticket->status] ?? ucfirst($ticket->status) }}
                </span>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between text-muted small mb-3">
                    <span>
                        <i class="fas fa-user me-1"></i> {{ $ticket->name }}
                        <span class="ms-2"><i class="fas fa-envelope me-1"></i>{{ $ticket->email }}</span>
                        @if($ticket->user_id)
                            <span class="ms-2"><i class="fas fa-user-check me-1"></i>Registered user</span>
                        @endif
                    </span>
                    <span>{{ $ticket->created_at->format('M d, Y g:i A') }}</span>
                </div>

                <div class="p-3 rounded mb-3" style="background: #f8fafc;">
                    <p class="mb-0" style="white-space: pre-wrap;">{{ $ticket->message }}</p>
                </div>

                @if($ticket->admin_reply)
                <div class="p-3 rounded" style="background: #ecfdf5; border-left: 4px solid #10b981;">
                    <div class="d-flex justify-content-between text-muted small mb-2">
                        <span><strong>Support Team</strong></span>
                        <span>{{ $ticket->resolved_at?->format('M d, Y g:i A') }}</span>
                    </div>
                    <p class="mb-0" style="white-space: pre-wrap;">{{ $ticket->admin_reply }}</p>
                </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="mb-3">Update Ticket</h5>
                <form method="POST" action="{{ route('admin.tickets.update', $ticket) }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select" required>
                            @foreach(\App\Models\SupportTicket::getStatusLabel() as $value => $label)
                                <option value="{{ $value }}" {{ $ticket->status === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reply to Customer</label>
                        <textarea name="admin_reply" class="form-control" rows="5" placeholder="Type your reply here...">{{ $ticket->admin_reply }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-paper-plane me-1"></i> Save Reply & Status
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
