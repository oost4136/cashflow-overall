@extends('layouts.app')

@section('title', 'Ticket #' . $ticket->id . ' - CashFlow Circle')

@section('content')
<div class="mb-3">
    <a href="{{ auth()->user()->isAdmin() ? route('admin.tickets') : route('support.tickets') }}" class="text-decoration-none">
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
                        @if($ticket->email)
                            <span class="ms-2"><i class="fas fa-envelope me-1"></i>{{ $ticket->email }}</span>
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
                        <span><i class="fas fa-headset me-1"></i><strong>Support Team</strong></span>
                        <span>{{ $ticket->resolved_at?->format('M d, Y g:i A') }}</span>
                    </div>
                    <p class="mb-0" style="white-space: pre-wrap;">{{ $ticket->admin_reply }}</p>
                </div>
                @else
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-clock fa-2x mb-2"></i>
                        <p class="mb-0">Our team hasn't replied to this ticket yet.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
            <div class="card-body p-4 text-center">
                <h5 class="mb-3">Ticket Status</h5>
                <div class="mb-3">
                    @php $statusOrder = ['open', 'in_progress', 'resolved', 'closed']; @endphp
                    @php $currentIdx = array_search($ticket->status, $statusOrder); @endphp
                    @foreach($statusOrder as $idx => $status)
                        <div class="d-flex align-items-center justify-content-center mb-2">
                            <span class="badge {{ $idx <= $currentIdx ? 'bg-primary' : 'bg-light text-muted' }} rounded-circle" style="width: 26px; height: 26px; display: inline-flex; align-items: center; justify-content-center;">
                                @if($idx < $currentIdx)
                                    <i class="fas fa-check text-white"></i>
                                @else
                                    {{ $idx + 1 }}
                                @endif
                            </span>
                            <span class="ms-2 {{ $idx <= $currentIdx ? 'text-dark fw-semibold' : 'text-muted' }}">
                                {{ \App\Models\SupportTicket::getStatusLabel()[$status] }}
                            </span>
                        </div>
                        @if($idx < count($statusOrder) - 1)
                            <div style="width: 2px; height: 16px; background: {{ $idx < $currentIdx ? 'var(--primary)' : '#e2e8f0' }}; margin: 0 auto;"></div>
                        @endif
                    @endforeach
                </div>
                <small class="text-muted">Submitted {{ $ticket->created_at->diffForHumans() }}</small>
            </div>
        </div>
    </div>
</div>
@endsection
