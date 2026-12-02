@extends('layouts.app')

@section('title', 'Manage Circles - Admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0"><i class="fas fa-cog"></i> Manage Circles</h4>
    <a href="{{ route('admin.circles.create') }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> Create Circle
    </a>
</div>

<div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Amount</th>
                        <th>Frequency</th>
                        <th>Members</th>
                        <th>Cycle</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($circles as $circle)
                    <tr>
                        <td>{{ $circle->id }}</td>
                        <td>
                            <a href="{{ route('admin.circles.show', $circle) }}">{{ $circle->name }}</a>
                        </td>
                        <td>₦{{ number_format($circle->contribution_amount, 2) }}</td>
                        <td>{{ $circle->getFrequencyLabel() }}</td>
                        <td>{{ $circle->getSlotsUsed() }}/{{ $circle->max_members }}</td>
                        <td>{{ $circle->current_cycle }}</td>
                        <td>
                            <span class="badge bg-{{ $circle->getStatusBadgeClass() }}">
                                {{ $circle->getStatusLabel() }}
                            </span>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                @if(in_array($circle->status, ['pending', 'expired']) && $circle->members->count() >= 1)
                                    <form method="POST" action="{{ route('admin.circles.activate', $circle) }}">
                                        @csrf @method('PUT')
                                        <button class="btn btn-{{ $circle->status === 'expired' ? 'danger' : 'success' }} btn-sm">
                                            {{ $circle->status === 'expired' ? 'Reactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                @endif
                                @if($circle->status === 'active')
                                    <form method="POST" action="{{ route('admin.circles.pause', $circle) }}">
                                        @csrf @method('PUT')
                                        <button class="btn btn-warning btn-sm">Pause</button>
                                    </form>
                                @endif
                                @if($circle->status === 'paused')
                                    <form method="POST" action="{{ route('admin.circles.resume', $circle) }}">
                                        @csrf @method('PUT')
                                        <button class="btn btn-success btn-sm">Resume</button>
                                    </form>
                                @endif
                                <a href="{{ route('admin.circles.export', $circle) }}" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-download"></i>
                                </a>
                                @if($circle->status !== 'active')
                                    <form method="POST" action="{{ route('admin.circles.destroy', $circle) }}" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this circle?');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $circles->links() }}
    </div>
</div>
@endsection
