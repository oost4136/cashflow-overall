@extends('layouts.app')

@section('title', 'Recovery Codes - CashFlow Circle')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h4 class="mb-3">Two-Factor Recovery Codes</h4>
                <p class="text-muted">
                    Save these recovery codes in a secure location. They can be used to recover access to your account if you lose your device. Each code can only be used once.
                </p>

                <div class="bg-light p-3 rounded mb-4 font-monospace text-center fs-5" style="letter-spacing: 2px;">
                    @foreach($codes as $code)
                        <div class="mb-2">{{ $code }}</div>
                    @endforeach
                </div>

                <div class="alert alert-warning small">
                    <i class="fas fa-exclamation-triangle me-1"></i> These codes are shown only once. If you lose them, regenerate a new set from your profile. Do not share them with anyone.
                </div>

                <a href="{{ route('profile.show') }}" class="btn btn-secondary w-100">Back to Profile</a>
            </div>
        </div>
    </div>
</div>
@endsection
