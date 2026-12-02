@extends('layouts.public')

@section('title', 'App Tour — CashFlow Circle')

@section('content')
<section class="tour-hero">
    <div class="container text-center">
        <h1>Take the App Tour</h1>
        <p class="mx-auto">Seven short pages that walk you through everything CashFlow Circle can do — from funding your wallet to cashing out your payout. No account needed.</p>
        <a href="{{ route('tour.show', $steps[0]['slug']) }}" class="btn btn-light btn-lg mt-2 fw-semibold">
            Start the Tour <i class="fas fa-arrow-right ms-2"></i>
        </a>
    </div>
</section>

<section class="container py-5">
    <div class="row g-4">
        @foreach ($steps as $i => $s)
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('tour.show', $s['slug']) }}" class="tour-overview-card">
                    <span class="tour-overview-num">Step {{ $i + 1 }}</span>
                    <h5><i class="fas {{ $s['icon'] }} me-2" style="color: {{ $s['color'] }};"></i>{{ $s['title'] }}</h5>
                    <p>{{ $s['short'] }}</p>
                </a>
            </div>
        @endforeach
    </div>

    <div class="text-center mt-5">
        <a href="{{ route('register') }}" class="btn btn-primary btn-lg">
            Create Free Account <i class="fas fa-arrow-right ms-2"></i>
        </a>
    </div>
</section>
@endsection
