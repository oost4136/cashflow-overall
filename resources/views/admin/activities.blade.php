@extends('layouts.app')

@section('title', 'Activity Log - Admin')

@section('content')
<h4 class="mb-4"><i class="fas fa-history"></i> Activity Log</h4>

<div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-body">
        @if($activities->isEmpty())
            <p class="text-muted text-center py-4">No activity recorded yet.</p>
        @else
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Admin</th>
                            <th>Action</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activities as $activity)
                        <tr>
                            <td>{{ $activity->created_at->format('M d, Y H:i') }}</td>
                            <td>{{ $activity->admin->name ?? 'System' }}</td>
                            <td>
                                <span class="badge bg-{{ match($activity->action) {
                                    'circle_created' => 'success',
                                    'circle_edited' => 'info',
                                    'circle_deleted' => 'danger',
                                    'member_added' => 'primary',
                                    'member_removed' => 'warning',
                                    'emergency_payout' => 'danger',
                                    'circle_paused' => 'warning',
                                    'circle_resumed' => 'success',
                                    'circle_activated' => 'primary',
                                    'member_imported' => 'info',
                                    default => 'secondary',
                                } }}">
                                    {{ str_replace('_', ' ', ucfirst($activity->action)) }}
                                </span>
                            </td>
                            <td>{{ $activity->description }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $activities->links() }}
        @endif
    </div>
</div>
@endsection
