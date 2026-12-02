@extends('layouts.app')

@section('title', 'Notifications - CashFlow Circle')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">Notifications</h4>
    @if($notifications->where('read_at', null)->count() > 0)
        <form method="POST" action="{{ route('notifications.markAllRead') }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-primary">Mark all as read</button>
        </form>
    @endif
</div>

<div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
    <div class="card-body p-4">
        <h5 class="mb-1"><i class="fas fa-sliders-h me-2 text-primary"></i> Email Notification Preferences</h5>
        <p class="text-muted small mb-3">Choose which email alerts you receive. In-app notifications always appear here.</p>
        <form method="POST" action="{{ route('notifications.preferences') }}">
            @csrf
            @php $prefs = auth()->user()->notification_preferences ?? []; @endphp
            @foreach([
                'payment_reminder' => ['Payment Reminders', 'Reminder before a contribution is due', 'fa-bell'],
                'payment_overdue' => ['Overdue Alerts', 'Alert when a contribution becomes overdue', 'fa-exclamation-triangle'],
                'payout_ready' => ['Payout Notices', 'When you receive a payout', 'fa-check-circle'],
                'penalty_applied' => ['Penalty Notices', 'When a penalty is applied to your account', 'fa-times-circle'],
            ] as $key => [$label, $desc, $icon])
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="pref-{{ $key }}" name="{{ $key }}" value="1"
                           {{ ($prefs[$key] ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="pref-{{ $key }}">
                        <i class="fas {{ $icon }} text-muted me-1"></i> {{ $label }}
                        <span class="d-block text-muted small">{{ $desc }}</span>
                    </label>
                </div>
            @endforeach
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-1"></i> Save Preferences
            </button>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-body">
        @forelse($notifications as $notification)
            <div class="d-flex justify-content-between align-items-start p-3 {{ is_null($notification->read_at) ? 'bg-light' : '' }}" style="border-radius: 8px; margin-bottom: 4px;">
                <div class="d-flex">
                    <div class="me-3">
                        @if($notification->data['type'] === 'payment_reminder')
                            <i class="fas fa-bell text-warning"></i>
                        @elseif($notification->data['type'] === 'payment_overdue')
                            <i class="fas fa-exclamation-triangle text-danger"></i>
                        @elseif($notification->data['type'] === 'payout_ready')
                            <i class="fas fa-check-circle text-success"></i>
                        @elseif($notification->data['type'] === 'penalty_applied')
                            <i class="fas fa-times-circle text-danger"></i>
                        @else
                            <i class="fas fa-info-circle text-primary"></i>
                        @endif
                    </div>
                    <div>
                        <p class="mb-1">{{ $notification->data['message'] }}</p>
                        <small class="text-muted">{{ $notification->created_at->diffForHumans() }}</small>
                    </div>
                </div>
                <div>
                    @if(is_null($notification->read_at))
                        <form method="POST" action="{{ route('notifications.markRead', $notification->id) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-secondary">Mark read</button>
                        </form>
                    @endif
                </div>
            </div>
            <hr class="my-1">
        @empty
            <p class="text-muted text-center py-4">No notifications yet.</p>
        @endforelse

        {{ $notifications->links() }}
    </div>
</div>
@endsection
