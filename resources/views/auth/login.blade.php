@extends('layouts.public')

@section('title', 'Sign In — CashFlow Circle')

@section('content')
<div class="auth-split-wrapper">
    {{-- Left Panel: Brand & Social Proof (Hidden on Mobile) --}}
    <div class="auth-brand-panel">
        <div class="auth-brand-inner">
            <a href="{{ route('home') }}" class="auth-brand-logo">
                <div class="auth-brand-icon"><i class="fas fa-coins"></i></div>
                <span>CashFlow Circle</span>
            </a>

            <div class="auth-hero-copy">
                <div class="auth-badge">
                    <i class="fas fa-shield-alt me-1"></i> Nigeria's Smartest Ajo Platform
                </div>
                <h2>Save together.<br>Collect with confidence.</h2>
                <p>
                    Join thousands of market traders, artisans, and smart professionals rotating savings securely without fear of default.
                </p>
            </div>

            {{-- Mock Digital Ajo Card Visual --}}
            <div class="auth-mock-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span style="font-size: 0.8rem; color: rgba(255,255,255,0.6);">Market Women Circle</span>
                    <span class="badge bg-success" style="font-size:0.75rem;">Round 3 of 8</span>
                </div>
                <div class="auth-mock-pot">
                    <small>Upcoming Collection</small>
                    <div class="auth-mock-amt">₦80,000.00</div>
                </div>
                <div class="auth-mock-stamps">
                    <span class="auth-stamp paid"><i class="fas fa-check"></i></span>
                    <span class="auth-stamp paid"><i class="fas fa-check"></i></span>
                    <span class="auth-stamp current">3</span>
                    <span class="auth-stamp">4</span>
                    <span class="auth-stamp mine"><i class="fas fa-gift"></i></span>
                </div>
                <small class="text-white-50" style="font-size:0.75rem;">Your turn is in Round 5!</small>
            </div>

            {{-- Testimonial Quote --}}
            <div class="auth-quote-card">
                <p class="mb-2">"CashFlow made our market association meetings peaceful. No more fighting over missing notebook records!"</p>
                <div class="d-flex align-items-center gap-2">
                    <div class="auth-quote-avatar">MC</div>
                    <div>
                        <div class="fw-bold text-white" style="font-size:0.85rem;">Mama Chidi</div>
                        <div style="font-size:0.75rem; color:rgba(255,255,255,0.5);">Trader, Oshodi Market, Lagos</div>
                    </div>
                </div>
            </div>

            <div class="auth-trust-strip">
                <span><i class="fas fa-lock text-success me-1"></i> SSL Encrypted</span>
                <span><i class="fas fa-building-columns text-success me-1"></i> Kuda Escrow</span>
                <span><i class="fas fa-circle-check text-success me-1"></i> 100% Payouts</span>
            </div>
        </div>
    </div>

    {{-- Right Panel: Login Form --}}
    <div class="auth-form-panel">
        <div class="auth-form-container">
            <div class="auth-form-header">
                <h1 class="auth-form-title">Welcome Back</h1>
                <p class="auth-form-sub">Sign in to manage your savings circles and wallet</p>
            </div>

            @if ($errors->any())
                <div class="auth-alert-errors">
                    <div class="d-flex align-items-center gap-2 mb-1 fw-bold text-danger" style="font-size:0.9rem;">
                        <i class="fas fa-exclamation-circle"></i> Unable to sign in
                    </div>
                    <ul class="mb-0 ps-3" style="font-size:0.85rem; color:#dc2626;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="auth-form">
                @csrf

                <div class="mb-3">
                    <label class="auth-label" for="login">Email, Username or Phone</label>
                    <div class="auth-input-group">
                        <i class="fas fa-user auth-input-icon"></i>
                        <input type="text" id="login" name="login" value="{{ old('login') }}" required autofocus
                               placeholder="e.g. 08012345678 or you@example.com" class="form-control auth-input @error('login') is-invalid @enderror">
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="auth-label mb-0" for="password">Password</label>
                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="auth-link" style="font-size: 0.8rem;">Forgot password?</a>
                        @endif
                    </div>
                    <div class="auth-input-group">
                        <i class="fas fa-lock auth-input-icon"></i>
                        <input type="password" id="password" name="password" required
                               placeholder="Enter your password" class="form-control auth-input @error('password') is-invalid @enderror">
                        <button type="button" class="auth-input-toggle" onclick="togglePasswordVisibility('password', this)" aria-label="Toggle password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-between mb-4">
                    <label class="d-flex align-items-center gap-2 mb-0" style="font-size: 0.88rem; color: #475569; cursor: pointer;">
                        <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }} style="accent-color: #22c55e; width: 16px; height: 16px;">
                        Keep me signed in
                    </label>
                </div>

                <button type="submit" class="auth-submit-btn">
                    <i class="fas fa-sign-in-alt me-2"></i> Sign In to CashFlow
                </button>
            </form>

            <div class="auth-form-footer">
                Don't have an account yet? <a href="{{ route('register') }}" class="fw-bold" style="color: #16a34a;">Create account free &rarr;</a>
            </div>

            @php
                $loginWa = $supportWhatsappUrl ?? 'https://wa.me/2348000000000';
            @endphp
            <div class="text-center mt-4 pt-3 border-top">
                <span class="text-muted" style="font-size: 0.82rem;">Need help logging in?</span>
                <a href="{{ $loginWa }}" target="_blank" class="d-inline-flex align-items-center gap-1 ms-1 text-success fw-semibold" style="font-size: 0.82rem; text-decoration: none;">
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

    /* ── Mock Card ── */
    .auth-mock-card {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.12);
        backdrop-filter: blur(12px);
        border-radius: 16px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }
    .auth-mock-pot small {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: rgba(255, 255, 255, 0.6);
    }
    .auth-mock-amt {
        font-size: 1.8rem;
        font-weight: 900;
        color: #22c55e;
        line-height: 1.1;
        margin-bottom: 1rem;
    }
    .auth-mock-stamps {
        display: flex;
        gap: 8px;
        margin-bottom: 0.75rem;
    }
    .auth-stamp {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.15);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.78rem;
        font-weight: 700;
        color: rgba(255, 255, 255, 0.5);
    }
    .auth-stamp.paid {
        background: #22c55e;
        border-color: #22c55e;
        color: white;
    }
    .auth-stamp.current {
        background: #f59e0b;
        border-color: #f59e0b;
        color: white;
    }
    .auth-stamp.mine {
        background: #3b82f6;
        border-color: #3b82f6;
        color: white;
    }

    /* ── Quote Card ── */
    .auth-quote-card {
        background: rgba(255, 255, 255, 0.04);
        border-left: 3px solid #22c55e;
        padding: 1rem 1.25rem;
        border-radius: 0 12px 12px 0;
        margin-bottom: 2rem;
    }
    .auth-quote-card p {
        font-size: 0.92rem;
        font-style: italic;
        color: rgba(255, 255, 255, 0.85);
        line-height: 1.55;
    }
    .auth-quote-avatar {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: #22c55e;
        color: white;
        font-size: 0.75rem;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .auth-trust-strip {
        display: flex;
        gap: 1.25rem;
        font-size: 0.82rem;
        color: rgba(255, 255, 255, 0.5);
    }

    /* ── Right Form Panel ── */
    .auth-form-panel {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 3rem 2rem;
        background: white;
    }
    .auth-form-container {
        width: 100%;
        max-width: 440px;
    }
    .auth-form-header {
        margin-bottom: 2rem;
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
        font-size: 0.95rem;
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
        margin-top: 1.75rem;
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
