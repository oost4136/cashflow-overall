@extends('layouts.app')

@section('title', 'When I Pay Next - CashFlow Circle')

@section('content')
<h4 class="mb-4">When I Pay Next &amp; When I Collect</h4>

<div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-body">
        @if(empty($upcoming))
            <p class="text-muted text-center py-4">You have no upcoming payments right now.</p>
        @else
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Circle</th>
                            <th>How Often</th>
                            <th>My Turn</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($upcoming as $item)
                        <tr>
                            <td>
                                <a href="{{ route('circles.show', $item['circle']) }}">
                                    {{ $item['circle']->name }}
                                </a>
                            </td>
                            <td>{{ $item['circle']->getFrequencyLabel() }}</td>
                            <td>Turn #{{ $item['payout_order'] }}</td>
                            <td>
                                @if($item['is_my_payout'])
                                    <span class="badge bg-success">My Turn to Collect!</span>
                                @else
                                    <span class="badge bg-info">Payment Due</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-md-none">
                @foreach($upcoming as $item)
                <div class="card mb-2 border" style="border-radius: 10px;">
                    <div class="card-body p-3 d-flex justify-content-between align-items-center">
                        <div>
                            <a href="{{ route('circles.show', $item['circle']) }}" class="text-decoration-none fw-semibold text-dark">
                                {{ $item['circle']->name }}
                            </a>
                            <div class="text-muted small mt-1">
                                {{ $item['circle']->getFrequencyLabel() }} &middot; Turn #{{ $item['payout_order'] }}
                            </div>
                        </div>
                        @if($item['is_my_payout'])
                            <span class="badge bg-success">My Turn to Collect!</span>
                        @else
                            <span class="badge bg-info">Payment Due</span>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
