@extends('layouts.public')

@section('title', $step['title'] . ' — CashFlow Circle Tour')

@section('content')
<section class="tour-hero">
    <div class="container">
        <p class="mb-1" style="color: rgba(255,255,255,0.75); font-weight: 600; letter-spacing: 0.08em; text-transform: uppercase; font-size: 0.78rem;">
            App Tour — Step {{ $index + 1 }} of {{ count($steps) }}
        </p>
        <h1>{{ $step['title'] }}</h1>
        <div class="tour-progress">
            @foreach ($steps as $i => $s)
                <a href="{{ route('tour.show', $s['slug']) }}"
                   class="tour-dot {{ $i === $index ? 'active' : ($i < $index ? 'done' : '') }}"
                   title="{{ $s['title'] }}"></a>
            @endforeach
        </div>
    </div>
</section>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="tour-card">
                <div class="tour-step-icon" style="background: {{ $step['bg'] }}; color: {{ $step['color'] }};">
                    <i class="fas {{ $step['icon'] }}"></i>
                </div>

                @include('tour.steps.' . $step['slug'])

                <div class="tour-nav">
                    @if ($prev)
                        <a href="{{ route('tour.show', $prev['slug']) }}" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>{{ $prev['title'] }}
                        </a>
                    @else
                        <a href="{{ route('tour.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-list me-2"></i>All Steps
                        </a>
                    @endif

                    @if ($next)
                        <a href="{{ route('tour.show', $next['slug']) }}" class="btn btn-primary">
                            Next: {{ $next['title'] }} <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-success">
                            Create Free Account <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container py-5 text-center">
    <p class="text-muted mb-0">Questions? Visit the <a href="{{ route('support') }}">Support page</a> or read the <a href="{{ route('rules') }}">full rules</a>.</p>
</div>
@endsection
