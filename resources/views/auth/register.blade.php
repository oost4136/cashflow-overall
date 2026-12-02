@extends('layouts.public')

@section('title', 'Create Account — CashFlow Circle')

@section('content')
<div class="auth-split-wrapper">
    {{-- Left Panel: Brand & Perks (Hidden on Mobile) --}}
    <div class="auth-brand-panel">
        <div class="auth-brand-inner">
            <a href="{{ route('home') }}" class="auth-brand-logo">
                <div class="auth-brand-icon"><i class="fas fa-coins"></i></div>
                <span>CashFlow Circle</span>
            </a>

            <div class="auth-hero-copy">
                <div class="auth-badge">
                    <i class="fas fa-check-circle me-1"></i> Start in 2 Minutes
                </div>
                <h2>The smartest way to save with your community.</h2>
                <p>
                    Set up your free account today and join a trusted circle of market traders, artisans, and savers across Nigeria.
                </p>
            </div>

            {{-- 3 Value Points --}}
            <div class="auth-perks-list">
                <div class="auth-perk-item">
                    <div class="auth-perk-icon" style="background: rgba(34, 197, 94, 0.15); color: #4ade80;">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div>
                        <h6 class="text-white mb-1 fw-bold">Personal Virtual Account</h6>
                        <p class="mb-0 text-white-50" style="font-size: 0.85rem;">Instantly receive a dedicated Kuda bank account for quick wallet funding from any Nigerian bank.</p>
                    </div>
                </div>

                <div class="auth-perk-item">
                    <div class="auth-perk-icon" style="background: rgba(59, 130, 246, 0.15); color: #60a5fa;">
                        <i class="fas fa-shield-halved"></i>
                    </div>
                    <div>
                        <h6 class="text-white mb-1 fw-bold">100% Locked Escrow</h6>
                        <p class="mb-0 text-white-50" style="font-size: 0.85rem;">Your contributions are locked in licensed financial institution escrow until collection day.</p>
                    </div>
                </div>

                <div class="auth-perk-item">
                    <div class="auth-perk-icon" style="background: rgba(234, 179, 8, 0.15); color: #facc15;">
                        <i class="fas fa-hand-holding-dollar"></i>
                    </div>
                    <div>
                        <h6 class="text-white mb-1 fw-bold">Zero Hidden Charges</h6>
                        <p class="mb-0 text-white-50" style="font-size: 0.85rem;">Free to join, zero monthly maintenance, and no surprise deductions from your pot.</p>
                    </div>
                </div>
            </div>

            <div class="auth-trust-strip mt-4 pt-3 border-top" style="border-color: rgba(255,255,255,0.08) !important;">
                <span><i class="fas fa-users text-success me-1"></i> 2,500+ Savers</span>
                <span><i class="fas fa-naira-sign text-success me-1"></i> ₦50M+ Rotated</span>
                <span><i class="fas fa-flag text-success me-1"></i> 100% Nigerian</span>
            </div>
        </div>
    </div>

    {{-- Right Panel: Registration Form --}}
    <div class="auth-form-panel">
        <div class="auth-form-container">
            <div class="auth-form-header">
                <h1 class="auth-form-title">Create Account</h1>
                <p class="auth-form-sub">Join CashFlow Circle and start saving today</p>
            </div>

            @if ($errors->any())
                <div class="auth-alert-errors">
                    <div class="d-flex align-items-center gap-2 mb-1 fw-bold text-danger" style="font-size:0.9rem;">
                        <i class="fas fa-exclamation-circle"></i> Please fix the following errors
                    </div>
                    <ul class="mb-0 ps-3" style="font-size:0.85rem; color:#dc2626;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}" class="auth-form">
                @csrf

                {{-- Full Name --}}
                <div class="mb-3">
                    <label class="auth-label" for="name">Full Name <span class="text-danger">*</span></label>
                    <div class="auth-input-group">
                        <i class="fas fa-user auth-input-icon"></i>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus
                               placeholder="e.g. Amina Bello" class="form-control auth-input @error('name') is-invalid @enderror">
                    </div>
                </div>

                {{-- Username --}}
                <div class="mb-3">
                    <label class="auth-label" for="username">Username <span class="text-danger">*</span></label>
                    <div class="auth-input-group">
                        <i class="fas fa-at auth-input-icon"></i>
                        <input type="text" id="username" name="username" value="{{ old('username') }}" required minlength="3"
                               maxlength="50" pattern="[a-zA-Z0-9._]+" title="Letters, numbers, dots and underscores only"
                               placeholder="e.g. aminabello" class="form-control auth-input @error('username') is-invalid @enderror">
                    </div>
                    <small class="text-muted" style="font-size: 0.76rem;">3–50 characters (letters, numbers, dots, underscores).</small>
                </div>

                <div class="row g-2 mb-3">
                    {{-- Email --}}
                    <div class="col-md-6">
                        <label class="auth-label" for="email">Email Address <span class="text-muted fw-normal" style="font-size:0.78rem;">(optional)</span></label>
                        <div class="auth-input-group">
                            <i class="fas fa-envelope auth-input-icon"></i>
                            <input type="email" id="email" name="email" value="{{ old('email') }}"
                                   placeholder="you@example.com" class="form-control auth-input @error('email') is-invalid @enderror">
                        </div>
                    </div>

                    {{-- Phone --}}
                    <div class="col-md-6">
                        <label class="auth-label" for="phone">Phone Number <span class="text-danger">*</span></label>
                        <div class="auth-input-group">
                            <i class="fas fa-phone auth-input-icon"></i>
                            <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" required
                                   placeholder="08012345678" class="form-control auth-input @error('phone') is-invalid @enderror">
                        </div>
                    </div>
                </div>

                {{-- Password & Confirmation --}}
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="auth-label" for="password">Password <span class="text-danger">*</span></label>
                        <div class="auth-input-group">
                            <i class="fas fa-lock auth-input-icon"></i>
                            <input type="password" id="password" name="password" required minlength="8"
                                   placeholder="Min 8 chars" class="form-control auth-input @error('password') is-invalid @enderror">
                            <button type="button" class="auth-input-toggle" onclick="togglePasswordVisibility('password', this)" aria-label="Toggle password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="auth-label" for="password_confirmation">Confirm Password <span class="text-danger">*</span></label>
                        <div class="auth-input-group">
                            <i class="fas fa-lock auth-input-icon"></i>
                            <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8"
                                   placeholder="Repeat password" class="form-control auth-input">
                            <button type="button" class="auth-input-toggle" onclick="togglePasswordVisibility('password_confirmation', this)" aria-label="Toggle password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Terms Checkbox --}}
                <div class="mb-4">
                    <label class="d-flex align-items-start gap-2 mb-0" style="font-size: 0.85rem; color: #475569; cursor: pointer; line-height: 1.4;">
                        <input type="checkbox" name="terms" required style="accent-color: #22c55e; width: 16px; height: 16px; margin-top: 2px;">
                        <span>I agree to CashFlow's <a href="{{ route('terms') }}" target="_blank" class="auth-link">Terms of Service</a> and <a href="{{ route('privacy') }}" target="_blank" class="auth-link">Privacy Policy</a></span>
                    </label>
                </div>

                <button type="submit" class="auth-submit-btn">
                    <i class="fas fa-user-plus me-2"></i> Create Free Account
                </button>
            </form>

            <div class="auth-form-footer">
                Already have an account? <a href="{{ route('login') }}" class="fw-bold" style="color: #16a34a;">Sign in here &rarr;</a>
            </div>

            @php
                $regWa = $supportWhatsappUrl ?? 'https://wa.me/2348000000000';
            @endphp
            <div class="text-center mt-4 pt-3 border-top">
                <span class="text-muted" style="font-size: 0.82rem;">Need help with registration?</span>
                <a href="{{ $regWa }}" target="_blank" class="d-inline-flex align-items-center gap-1 ms-1 text-success fw-semibold" style="font-size: 0.82rem; text-decoration: none;">
                    <i class="fab fa-whatsapp"></i> Chat on WhatsApp
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    /* ── Split Screen Auth Layout ── */
    .auth-split-wrapper {
        display: flex;
        min-height: calc(100vh - 70px);
        background: #f8fafc;
    }

    /* ── Left Brand Panel ── */
    .auth-brand-panel {
        flex: 1.1;
        background: linear-gradient(145deg, #0a0f1d 0%, #0f172a 50%, #1e293b 100%);
        color: white;
        padding: 4rem 3.5rem;
        display: flex;
        flex-direction: column;
        justify-content: center;
        position: relative;
        overflow: hidden;
        border-right: 1px solid rgba(255, 255, 255, 0.08);
    }
    .auth-brand-inner {
        max-width: 500px;
        margin: 0 auto;
        width: 100%;
        position: relative;
        z-index: 2;
    }
    .auth-brand-logo {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        text-decoration: none;
        color: white;
        font-size: 1.35rem;
        font-weight: 800;
        margin-bottom: 2.5rem;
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
    .auth-badge {
        display: inline-flex;
        align-items: center;
        background: rgba(34, 197, 94, 0.15);
        border: 1px solid rgba(34, 197, 94, 0.3);
        color: #4ade80;
        padding: 5px 14px;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 700;
        margin-bottom: 1.25rem;
    }
    .auth-hero-copy h2 {
        font-size: 2.4rem;
        font-weight: 900;
        line-height: 1.2;
        letter-spacing: -0.03em;
        margin-bottom: 1rem;
    }
    .auth-hero-copy p {
        font-size: 1.05rem;
        color: rgba(255, 255, 255, 0.7);
        line-height: 1.65;
        margin-bottom: 2rem;
    }

    /* ── Perks List ── */
    .auth-perks-list {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
        margin-bottom: 1rem;
    }
    .auth-perk-item {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        background: rgba(255, 255, 255, 0.04);
        padding: 1rem 1.25rem;
        border-radius: 12px;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }
    .auth-perk-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
        margin-top: 2px;
    }
    .auth-trust-strip {
        display: flex;
        gap: 1.25rem;
        font-size: 0.82rem;
        color: rgba(255, 255, 255, 0.5);
    }

    /* ── Right Form Panel ── */
    .auth-form-panel {
        flex: 1.2;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 3rem 2rem;
        background: white;
    }
    .auth-form-container {
        width: 100%;
        max-width: 480px;
    }
    .auth-form-header {
        margin-bottom: 1.75rem;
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
        font-size: 0.85rem;
        font-weight: 700;
        color: #334155;
        margin-bottom: 0.35rem;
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
        font-size: 0.95rem;
        pointer-events: none;
    }
    .auth-input {
        padding-left: 2.65rem;
        padding-right: 2.75rem;
        padding-top: 10px;
        padding-bottom: 10px;
        border-radius: 10px;
        border: 1.5px solid #e2e8f0;
        font-size: 0.92rem;
        font-family: 'Outfit', sans-serif;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .auth-input:focus {
        border-color: #22c55e;
        box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.15);
        outline: none;
    }
    .auth-input-toggle {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: #94a3b8;
        cursor: pointer;
        padding: 4px;
        font-size: 0.92rem;
    }
    .auth-input-toggle:hover {
        color: #0f172a;
    }
    .auth-link {
        color: #16a34a;
        text-decoration: none;
        font-weight: 600;
    }
    .auth-link:hover {
        text-decoration: underline;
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
    .auth-form-footer {
        text-align: center;
        margin-top: 1.5rem;
        font-size: 0.92rem;
        color: #64748b;
    }

    @media (max-width: 991px) {
        .auth-brand-panel { display: none; }
        .auth-form-panel { padding: 4rem 1.5rem; }
    }
</style>
@endpush

@push('scripts')
<script>
    function togglePasswordVisibility(fieldId, btn) {
        var input = document.getElementById(fieldId);
        var icon = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
</script>
@endpush
