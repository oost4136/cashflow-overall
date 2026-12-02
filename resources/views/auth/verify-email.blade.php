@extends('layouts.app')

@section('title', 'Verify Email - CashFlow Circle')

@section('content')
<div class="row justify-content-center mt-5">
    <div class="col-md-5">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <h3 style="color: var(--primary);"><i class="fas fa-coins"></i> CashFlow Circle</h3>
                    <p class="text-muted">Verify your email address</p>
                </div>

                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Before continuing, please check your email for a verification link.
                </div>

                <p class="text-muted small">
                    If you did not receive the email, we can resend it.
                </p>

                <form method="POST" action="{{ route('verification.resend') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary w-100">
                        <i class="fas fa-paper-plane me-2"></i>Resend Verification Email
                    </button>
                </form>

                <div class="text-center mt-3">
                    <a href="{{ route('login') }}" class="text-decoration-none small">Back to Login</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
