@extends('layouts.app')

@section('title', 'Calendar - ' . $circle->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">
            <i class="fas fa-calendar-alt me-2"></i>Payment Calendar
        </h4>
        <p class="text-muted">{{ $circle->name }} - {{ $circle->getFrequencyLabel() }} rounds</p>
    </div>
    <div class="btn-group">
        <a href="{{ route('circles.calendar', $circle) }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-list"></i> List View
        </a>
        <a href="{{ route('circles.show', $circle) }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Back
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="{{ route('circles.visual-calendar', ['circle' => $circle, 'month' => $prevMonth, 'year' => $prevYear]) }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-chevron-left"></i>
            </a>
            <h5 class="mb-0">{{ \Carbon\Carbon::create($year, $month, 1)->format('F Y') }}</h5>
            <a href="{{ route('circles.visual-calendar', ['circle' => $circle, 'month' => $nextMonth, 'year' => $nextYear]) }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-chevron-right"></i>
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered text-center mb-0" style="table-layout: fixed;">
                <thead>
                    <tr style="background: #f8f9fa;">
                        <th style="width: 14.28%;">Sun</th>
                        <th style="width: 14.28%;">Mon</th>
                        <th style="width: 14.28%;">Tue</th>
                        <th style="width: 14.28%;">Wed</th>
                        <th style="width: 14.28%;">Thu</th>
                        <th style="width: 14.28%;">Fri</th>
                        <th style="width: 14.28%;">Sat</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($weeks as $week)
                    <tr style="height: 100px;">
                        @foreach($week as $day)
                            @if(is_null($day))
                                <td style="background: #f8f9fa;"></td>
                            @else
                                <td class="{{ $day['is_today'] ? 'table-primary' : '' }} align-top p-1" style="cursor: pointer; position: relative;">
                                    <div class="d-flex justify-content-between">
                                        <small class="fw-bold {{ $day['is_today'] ? 'text-white' : '' }}">{{ $day['day'] }}</small>
                                        @if($day['has_contribution'])
                                            <small class="text-success"><i class="fas fa-check-circle"></i></small>
                                        @endif
                                    </div>
                                    <div style="font-size: 0.65rem;">
                                        @foreach($day['events'] as $event)
                                            <div class="mt-1 p-1 rounded {{ $event['is_current'] ? 'bg-success text-white' : ($day['is_past'] ? 'bg-secondary text-white' : 'bg-info text-white') }}" style="line-height: 1.1;">
                                                <div><strong>{{ \Illuminate\Support\Str::limit($event['member'], 10) }}</strong></div>
                                                <div>₦{{ number_format($event['amount'], 0) }}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                </td>
                            @endif
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-3 d-flex gap-3 flex-wrap">
            <div><span class="badge bg-success">&nbsp;&nbsp;</span> Current Collection</div>
            <div><span class="badge bg-info">&nbsp;&nbsp;</span> Upcoming Collection</div>
            <div><span class="badge bg-secondary">&nbsp;&nbsp;</span> Completed Collection</div>
            <div><span class="badge bg-primary rounded-circle p-1"><i class="fas fa-check-circle text-white" style="font-size: 0.6rem;"></i></span> Payment Made</div>
            <div><span class="badge bg-primary rounded-circle p-1">T</span> Today</div>
            @if(($circle->payout_every_n_cycles ?? 1) > 1)
            <div><span class="badge bg-warning text-dark">&nbsp;&nbsp;</span> Accumulation Day</div>
            @endif
        </div>
    </div>
</div>
@endsection
