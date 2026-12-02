@extends('layouts.app')

@section('title', 'Set Up Two-Factor Authentication')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-4 text-center">
                <h4 class="mb-3">Set Up Two-Factor Authentication</h4>
                <p class="text-muted mb-4">
                    Scan the QR code below with your authenticator app (e.g., Google Authenticator, Authy).
                </p>

                <div class="mb-4">
                    {!! $qrCodeSvg !!}
                </div>
                
                <p class="text-muted small mb-4">
                    Or enter this code manually: <strong>{{ $secret }}</strong>
                </p>

                <form method="POST" action="{{ route('profile.2fa.confirm') }}">
                    @csrf
                    <div class="mb-3 text-start">
                        <label class="form-label fw-bold">Authentication Code</label>
                        <input type="text" name="code" class="form-control text-center fs-4" required autofocus placeholder="000000" maxlength="6" pattern="\d{6}">
                        @error('code')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-bold">Confirm & Enable 2FA</button>
                    <a href="{{ route('profile.show') }}" class="btn btn-link w-100 text-muted mt-2 text-decoration-none">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
