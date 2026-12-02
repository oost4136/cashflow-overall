@extends('layouts.app')

@section('title', 'Support Tickets - Admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0"><i class="fas fa-ticket-alt"></i> Support Tickets</h4>
</div>

<div class="row g-3 mb-4">
    @foreach(['open' => 'primary', 'in_progress' => 'warning', 'resolved' => 'success', 'closed' => 'secondary'] as $status => $color)
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm p-3" style="border-radius: 12px; border-left: 4px solid var(--bs-{{ $color }});">
                <p class="text-muted mb-1 text-capitalize">{{ str_replace('_', ' ', $status) }}</p>
                <h3 class="mb-0">{{ $statusCounts[$status] ?? 0 }}</h3>
            </div>
        </div>
    @endforeach
</div>

<div class="card border-0 shadow-sm mb-3" style="border-radius: 12px;">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Search by subject, name or email" value="{{ request('q') }}">
                </div>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    @foreach(\App\Models\SupportTicket::getStatusLabel() as $value => $label)
                        <option value="{{ $value }}" {{ request('status') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-primary w-100">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-body">
        @if($tickets->isEmpty())
            <p class="text-muted text-center py-4">No tickets match your filters.</p>
        @else
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Subject</th>
                            <th>From</th>
                            <th>Status</th>
                            <th>Submitted</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tickets as $ticket)
                        <tr>
                            <td>#{{ $ticket->id }}</td>
                            <td>
                                {{ $ticket->subject }}
                                @if(!$ticket->admin_reply && $ticket->status !== 'closed')
                                    <span class="badge bg-danger ms-1">Unanswered</span>
                                @endif
                            </td>
                            <td>
                                {{ $ticket->name }}
                                <br><small class="text-muted">{{ $ticket->email }}</small>
                            </td>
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
                                <a href="{{ route('admin.tickets.show', $ticket) }}" class="btn btn-outline-primary btn-sm">
                                    View & Reply
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $tickets->links() }}
        @endif
    </div>
</div>
@endsection
