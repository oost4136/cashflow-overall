@extends('layouts.public')

@section('title', 'Two-Factor Authentication — CashFlow Circle')

@section('content')
<div class="auth-split-wrapper" style="justify-content: center;">
    {{-- Right Panel: Challenge Form --}}
    <div class="auth-form-panel" style="flex: unset; width: 100%; max-width: 600px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); border-radius: 20px; margin: 2rem;">
        <div class="auth-form-container" style="max-width: 440px; margin: 0 auto;">
            <div class="auth-form-header text-center">
                <div class="auth-brand-icon mx-auto mb-3" style="width: 50px; height: 50px; font-size: 1.4rem;">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h1 class="auth-form-title">Two-Factor Auth</h1>
                <p class="auth-form-sub">Please confirm access to your account by entering the authentication code provided by your authenticator application.</p>
            </div>

            @if ($errors->any())
                <div class="auth-alert-errors">
                    <div class="d-flex align-items-center gap-2 mb-1 fw-bold text-danger" style="font-size:0.9rem;">
                        <i class="fas fa-exclamation-circle"></i> Unable to verify
                    </div>
                    <ul class="mb-0 ps-3" style="font-size:0.85rem; color:#dc2626;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('2fa.verify') }}" class="auth-form" id="2fa-form">
                @csrf

                <div class="mb-3" id="code-group">
                    <label class="auth-label" for="code">Authentication Code</label>
                    <div class="auth-input-group">
                        <i class="fas fa-key auth-input-icon"></i>
                        <input type="text" id="code" name="code" autofocus
                               placeholder="000000" class="form-control auth-input text-center fs-4 letter-spacing-2" maxlength="6" pattern="\d{6}">
                    </div>
                </div>

                <div class="mb-3 d-none" id="recovery-code-group">
                    <label class="auth-label" for="recovery_code">Recovery Code</label>
                    <div class="auth-input-group">
                        <i class="fas fa-life-ring auth-input-icon"></i>
                        <input type="text" id="recovery_code" name="recovery_code"
                               placeholder="Enter recovery code" class="form-control auth-input">
                    </div>
                </div>

                <button type="submit" class="auth-submit-btn mb-3">
                    <i class="fas fa-unlock-alt me-2"></i> Verify Code
                </button>
                
                <div class="text-center">
                    <button type="button" class="btn btn-link text-muted text-decoration-none" id="toggle-recovery" onclick="toggleRecovery()">
                        Use a recovery code
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .auth-split-wrapper {
        display: flex;
        min-height: calc(100vh - 70px);
        background: #f8fafc;
        align-items: center;
    }
    .auth-brand-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: linear-gradient(135deg, #22c55e, #16a34a);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
    }
    .auth-form-title {
        font-size: 2rem;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        margin-bottom: 0.35rem;
    }
    .auth-form-sub {
        font-size: 0.95rem;
        color: #64748b;
        margin: 0;
    }
    .auth-alert-errors {
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-radius: 12px;
        padding: 1rem 1.25rem;
        margin-bottom: 1.5rem;
    }
    .auth-label {
        display: block;
        font-size: 0.88rem;
        font-weight: 700;
        color: #334155;
        margin-bottom: 0.4rem;
    }
    .auth-input-group {
        position: relative;
    }
    .auth-input-icon {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 1rem;
        pointer-events: none;
    }
    .auth-input {
        padding-left: 2.65rem;
        padding-right: 2.75rem;
        padding-top: 11px;
        padding-bottom: 11px;
        border-radius: 10px;
        border: 1.5px solid #e2e8f0;
        font-size: 0.95rem;
        font-family: 'Outfit', sans-serif;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .auth-input:focus {
        border-color: #22c55e;
        box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.15);
        outline: none;
    }
    .auth-submit-btn {
        width: 100%;
        background: linear-gradient(135deg, #22c55e, #16a34a);
        color: white;
        border: none;
        padding: 13px;
        border-radius: 10px;
        font-weight: 700;
        font-size: 1rem;
        font-family: 'Outfit', sans-serif;
        cursor: pointer;
        transition: all 0.2s;
        box-shadow: 0 4px 16px rgba(34, 197, 94, 0.35);
    }
    .auth-submit-btn:hover {
        background: linear-gradient(135deg, #16a34a, #15803d);
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(34, 197, 94, 0.45);
    }
    .letter-spacing-2 {
        letter-spacing: 0.5em;
    }
</style>
@endpush

@push('scripts')
<script>
    function toggleRecovery() {
        var codeGroup = document.getElementById('code-group');
        var recoveryGroup = document.getElementById('recovery-code-group');
        var codeInput = document.getElementById('code');
        var recoveryInput = document.getElementById('recovery_code');
        var btn = document.getElementById('toggle-recovery');

        if (codeGroup.classList.contains('d-none')) {
            codeGroup.classList.remove('d-none');
            recoveryGroup.classList.add('d-none');
            btn.innerText = 'Use a recovery code';
            recoveryInput.value = '';
            codeInput.focus();
        } else {
            codeGroup.classList.add('d-none');
            recoveryGroup.classList.remove('d-none');
            btn.innerText = 'Use an authentication code';
            codeInput.value = '';
            recoveryInput.focus();
        }
    }
</script>
@endpush
