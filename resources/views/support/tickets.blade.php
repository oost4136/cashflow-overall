@extends('layouts.app')

@section('title', 'My Support Tickets - CashFlow Circle')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">My Support Tickets</h4>
    <a href="{{ route('support') }}" class="btn btn-primary btn-sm">
        <i class="fas fa-plus me-1"></i> New Ticket
    </a>
</div>

<div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-body">
        @if($tickets->isEmpty())
            <div class="text-center py-5">
                <i class="fas fa-ticket-alt fa-3x text-muted mb-3"></i>
                <h5>No tickets yet</h5>
                <p class="text-muted">Reach out to our support team and we'll get back to you.</p>
                <a href="{{ route('support') }}" class="btn btn-primary">Contact Support</a>
            </div>
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tickets as $ticket)
                        <tr>
                            <td>#{{ $ticket->id }}</td>
                            <td>{{ $ticket->subject }}</td>
                            <td>
                                <span class="badge bg-{{ match($ticket->status) {
                                    'open' => 'primary',
                                    'in_progress' => 'warning',
                                    'resolved' => 'success',
                                    'closed' => 'secondary',
                                    default => 'secondary',
                                } }}">
                                    {{ \App\Models\SupportTicket::getStatusLabel()[$ticket->status] ?? ucfirst($ticket->status) }}
                                </span>
                            </td>
                            <td>{{ $ticket->created_at->format('M d, Y') }}</td>
                            <td>
                                <a href="{{ route('support.tickets.show', $ticket) }}" class="btn btn-outline-primary btn-sm">
                                    View
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-md-none">
                @foreach($tickets as $ticket)
                <a href="{{ route('support.tickets.show', $ticket) }}" class="text-decoration-none">
                    <div class="card mb-2 border" style="border-radius: 10px;">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="text-muted small">#{{ $ticket->id }} &middot; {{ $ticket->created_at->format('M d, Y') }}</span>
                                    <div class="fw-semibold text-dark mt-1">{{ $ticket->subject }}</div>
                                </div>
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
                        </div>
                    </div>
                </a>
                @endforeach
            </div>
            {{ $tickets->links() }}
        @endif
    </div>
</div>
@endsection
