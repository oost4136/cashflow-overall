@extends('layouts.public')

@section('title', 'Contact Us — CashFlow Circle')

@section('content')

{{-- ═══════════════════════════════════════════════════════
     CONTACT HERO
═══════════════════════════════════════════════════════ --}}
<section class="contact-hero">
    <div class="contact-hero-bg-dots"></div>
    <div class="container text-center position-relative" style="z-index: 2;">
        <div class="contact-badge mb-3">
            <i class="fas fa-headset me-2"></i> Fast, Friendly Support
        </div>
        <h1 class="contact-hero-title">
            We're Here For You.<br>
            <span class="contact-gradient-text">7 Days a Week.</span>
        </h1>
        <p class="contact-hero-sub mx-auto">
            Whether you want to set up an Ajo circle for your market association, need help with a payment, or have a question, our dedicated team is ready to assist.
        </p>

        {{-- Response Time Badges --}}
        <div class="contact-badges-strip">
            <div class="contact-badge-item">
                <i class="fab fa-whatsapp text-success"></i>
                <div>
                    <strong>WhatsApp Support</strong>
                    <span>Reply in &lt; 15 mins</span>
                </div>
            </div>
            <div class="contact-badge-item">
                <i class="fas fa-ticket-alt text-primary"></i>
                <div>
                    <strong>Support Tickets</strong>
                    <span>Resolved in &lt; 2 hours</span>
                </div>
            </div>
            <div class="contact-badge-item">
                <i class="fas fa-envelope text-warning"></i>
                <div>
                    <strong>Email Support</strong>
                    <span>Reply within 24 hours</span>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     CONTACT CHANNELS & FORM
═══════════════════════════════════════════════════════ --}}
<section class="contact-section">
    <div class="container">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert" style="border-radius: 12px;">
                <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="row g-5">
            {{-- Left Column: Direct Channels & WhatsApp Primary --}}
            <div class="col-lg-5">
                <div class="contact-tag">Direct Channels</div>
                <h2 class="contact-sec-title">Fastest Ways to Reach Us</h2>
                <p class="contact-sec-sub">
                    Choose the channel most convenient for you. For instant response, message us directly on WhatsApp.
                </p>

                {{-- WhatsApp Primary Card --}}
                @php
                    $contactWa = $supportWhatsappUrl ?? 'https://wa.me/2348000000000';
                @endphp
                <div class="contact-wa-card">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="contact-wa-icon">
                            <i class="fab fa-whatsapp"></i>
                        </div>
                        <div>
                            <span class="badge bg-success text-white px-2 py-1 mb-1" style="font-size:0.75rem;">Fastest Channel</span>
                            <h4 class="mb-0 text-white fw-bold">Chat on WhatsApp</h4>
                        </div>
                    </div>
                    <p class="text-white-50" style="font-size: 0.95rem; line-height: 1.6;">
                        Ideal for quick questions, payment confirmation screenshots, circle creation help, or assistance in Nigerian Pidgin, Yoruba, Hausa, or Igbo.
                    </p>
                    <a href="{{ $contactWa }}" target="_blank" class="contact-wa-btn">
                        <i class="fab fa-whatsapp me-2"></i> Open WhatsApp Chat
                    </a>
                </div>

                {{-- Other Channels --}}
                <div class="contact-info-list mt-4">
                    <div class="contact-info-item">
                        <div class="contact-info-icon" style="background: rgba(59, 130, 246, 0.12); color: #3b82f6;">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div>
                            <div class="contact-info-label">Email Inquiries</div>
                            <a href="mailto:support@cashflow.oyinoost.com.ng" class="contact-info-val">support@cashflow.oyinoost.com.ng</a>
                        </div>
                    </div>

                    <div class="contact-info-item">
                        <div class="contact-info-icon" style="background: rgba(234, 179, 8, 0.12); color: #eab308;">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div>
                            <div class="contact-info-label">Operating Hours</div>
                            <div class="contact-info-val">Monday – Saturday: 8:00 AM – 8:00 PM<br><small class="text-muted">Sunday: 12:00 PM – 6:00 PM</small></div>
                        </div>
                    </div>

                    <div class="contact-info-item">
                        <div class="contact-info-icon" style="background: rgba(34, 197, 94, 0.12); color: #22c55e;">
                            <i class="fas fa-location-dot"></i>
                        </div>
                        <div>
                            <div class="contact-info-label">Headquarters</div>
                            <div class="contact-info-val">Lagos, Nigeria • Operating nationwide</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Interactive Message Form --}}
            <div class="col-lg-7">
                <div class="contact-form-card">
                    <h3 class="contact-form-title">Send Us a Direct Message</h3>
                    <p class="contact-form-sub">
                        Fill out the form below and an agent will follow up with you by email or phone.
                    </p>

                    @if ($errors->any())
                        <div class="alert alert-danger mb-4" style="border-radius: 10px;">
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('support.submit') }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label class="contact-label" for="contact_name">Your Full Name <span class="text-danger">*</span></label>
                                    <input type="text" id="contact_name" name="name" class="form-control contact-input @error('name') is-invalid @enderror"
                                           value="{{ old('name', auth()->user()->name ?? '') }}" placeholder="e.g. Amina Bello" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label class="contact-label" for="contact_email">Email Address</label>
                                    <input type="email" id="contact_email" name="email" class="form-control contact-input @error('email') is-invalid @enderror"
                                           value="{{ old('email', auth()->user()->email ?? '') }}" placeholder="you@example.com">
                                </div>
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="contact-label" for="contact_subject">Subject / Category <span class="text-danger">*</span></label>
                            <select id="contact_subject" name="subject" class="form-select contact-input @error('subject') is-invalid @enderror" required>
                                <option value="">Select a subject...</option>
                                <option value="General Inquiry" {{ old('subject') == 'General Inquiry' ? 'selected' : '' }}>General Inquiry</option>
                                <option value="Circle Setup & Management" {{ old('subject') == 'Circle Setup & Management' ? 'selected' : '' }}>Circle Setup &amp; Management</option>
                                <option value="Wallet Funding & Deposit" {{ old('subject') == 'Wallet Funding & Deposit' ? 'selected' : '' }}>Wallet Funding &amp; Deposit</option>
                                <option value="Withdrawal & Payout Help" {{ old('subject') == 'Withdrawal & Payout Help' ? 'selected' : '' }}>Withdrawal &amp; Payout Help</option>
                                <option value="Account & Security" {{ old('subject') == 'Account & Security' ? 'selected' : '' }}>Account &amp; Security</option>
                                <option value="Other" {{ old('subject') == 'Other' ? 'selected' : '' }}>Other</option>
                            </select>
                        </div>

                        <div class="form-group mb-4">
                            <label class="contact-label" for="contact_message">How Can We Help You? <span class="text-danger">*</span></label>
                            <textarea id="contact_message" name="message" class="form-control contact-input @error('message') is-invalid @enderror"
                                      rows="5" placeholder="Please describe your question or issue in detail..." required>{{ old('message') }}</textarea>
                        </div>

                        <button type="submit" class="contact-submit-btn">
                            <i class="fas fa-paper-plane me-2"></i> Send Message
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection

@push('styles')
<style>
    /* ── Contact Styles ── */
    .contact-hero {
        background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
        color: white;
        padding: 5rem 1rem 4rem;
        position: relative;
        overflow: hidden;
    }
    .contact-hero-bg-dots {
        position: absolute;
        inset: 0;
        background-image: radial-gradient(rgba(34, 197, 94, 0.12) 1px, transparent 1px);
        background-size: 24px 24px;
        opacity: 0.7;
    }
    .contact-badge {
        display: inline-flex;
        align-items: center;
        background: rgba(34, 197, 94, 0.15);
        border: 1px solid rgba(34, 197, 94, 0.3);
        color: #4ade80;
        padding: 6px 16px;
        border-radius: 999px;
        font-size: 0.85rem;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }
    .contact-hero-title {
        font-size: 2.75rem;
        font-weight: 900;
        line-height: 1.2;
        letter-spacing: -0.03em;
        margin-bottom: 1.25rem;
    }
    .contact-gradient-text {
        background: linear-gradient(135deg, #4ade80, #22c55e, #10b981);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .contact-hero-sub {
        font-size: 1.15rem;
        color: rgba(255, 255, 255, 0.75);
        max-width: 660px;
        line-height: 1.7;
        margin-bottom: 2.5rem;
    }

    /* ── Response Badges Strip ── */
    .contact-badges-strip {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 1.5rem;
    }
    .contact-badge-item {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(8px);
        padding: 0.75rem 1.25rem;
        border-radius: 12px;
        display: flex;
        align-items: center;
        gap: 12px;
        text-align: left;
    }
    .contact-badge-item i {
        font-size: 1.4rem;
    }
    .contact-badge-item strong {
        display: block;
        font-size: 0.88rem;
        color: #ffffff;
    }
    .contact-badge-item span {
        display: block;
        font-size: 0.78rem;
        color: rgba(255, 255, 255, 0.6);
    }

    /* ── Section & Layout ── */
    .contact-section {
        padding: 5rem 0;
        background: #f8fafc;
    }
    .contact-tag {
        display: inline-block;
        font-size: 0.8rem;
        font-weight: 800;
        color: #16a34a;
        background: rgba(34, 197, 94, 0.1);
        padding: 4px 12px;
        border-radius: 6px;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-bottom: 0.75rem;
    }
    .contact-sec-title {
        font-size: 2.15rem;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        line-height: 1.25;
        margin-bottom: 0.75rem;
    }
    .contact-sec-sub {
        font-size: 1.05rem;
        color: #64748b;
        line-height: 1.65;
        margin-bottom: 2rem;
    }

    /* ── WhatsApp Card ── */
    .contact-wa-card {
        background: linear-gradient(135deg, #064e3b 0%, #065f46 100%);
        border-radius: 20px;
        padding: 2rem;
        border: 1px solid rgba(34, 197, 94, 0.3);
        box-shadow: 0 12px 30px rgba(6, 78, 59, 0.25);
    }
    .contact-wa-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: #25D366;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
    }
    .contact-wa-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        background: #25D366;
        color: white !important;
        font-weight: 700;
        font-size: 1rem;
        padding: 12px 24px;
        border-radius: 12px;
        text-decoration: none;
        transition: all 0.2s;
        margin-top: 0.5rem;
    }
    .contact-wa-btn:hover {
        background: #1ebe5c;
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(37, 211, 102, 0.4);
    }

    /* ── Channels List ── */
    .contact-info-list {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }
    .contact-info-item {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        background: white;
        padding: 1.25rem 1.5rem;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
    }
    .contact-info-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }
    .contact-info-label {
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        color: #94a3b8;
        letter-spacing: 0.04em;
        margin-bottom: 0.2rem;
    }
    .contact-info-val {
        font-size: 0.95rem;
        font-weight: 600;
        color: #0f172a;
        text-decoration: none;
    }
    a.contact-info-val:hover {
        color: #16a34a;
        text-decoration: underline;
    }

    /* ── Form Card ── */
    .contact-form-card {
        background: white;
        border-radius: 20px;
        padding: 2.75rem 2.5rem;
        border: 1px solid #e2e8f0;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
    }
    .contact-form-title {
        font-size: 1.5rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 0.4rem;
    }
    .contact-form-sub {
        font-size: 0.95rem;
        color: #64748b;
        margin-bottom: 2rem;
    }
    .contact-label {
        font-size: 0.88rem;
        font-weight: 700;
        color: #334155;
        margin-bottom: 0.4rem;
        display: block;
    }
    .contact-input {
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        padding: 11px 16px;
        font-size: 0.95rem;
        font-family: 'Outfit', sans-serif;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .contact-input:focus {
        border-color: #22c55e;
        box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.15);
        outline: none;
    }
    .contact-submit-btn {
        background: linear-gradient(135deg, #22c55e, #16a34a);
        color: white;
        border: none;
        padding: 13px 32px;
        border-radius: 10px;
        font-weight: 700;
        font-size: 1rem;
        font-family: 'Outfit', sans-serif;
        cursor: pointer;
        width: 100%;
        transition: all 0.2s;
        box-shadow: 0 4px 16px rgba(34, 197, 94, 0.35);
    }
    .contact-submit-btn:hover {
        background: linear-gradient(135deg, #16a34a, #15803d);
        transform: translateY(-2px);
        box-shadow: 0 6px 22px rgba(34, 197, 94, 0.45);
    }

    @media (max-width: 991px) {
        .contact-hero-title { font-size: 2.2rem; }
    }
    @media (max-width: 576px) {
        .contact-hero-title { font-size: 1.85rem; }
        .contact-badges-strip { flex-direction: column; }
        .contact-form-card { padding: 2rem 1.5rem; }
    }
</style>
@endpush
