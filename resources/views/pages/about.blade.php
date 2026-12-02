@extends('layouts.public')

@section('title', 'About Us — CashFlow Circle')

@section('content')

{{-- ═══════════════════════════════════════════════════════
     ABOUT HERO SECTION
═══════════════════════════════════════════════════════ --}}
<section class="about-hero">
    <div class="about-hero-bg-dots"></div>
    <div class="container text-center position-relative" style="z-index: 2;">
        <div class="about-badge mb-3">
            <i class="fas fa-coins me-2"></i> About CashFlow Circle
        </div>
        <h1 class="about-hero-title">
            Digitising Community Savings<br>
            <span class="about-gradient-text">For Every Nigerian</span>
        </h1>
        <p class="about-hero-sub mx-auto">
            We are transforming <em>Ajo, Esusu, and Adashe</em> — the trusted rotating savings systems that have powered Nigerian families and businesses for generations — into a safe, automated, and thumb-friendly digital experience.
        </p>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     STATS BANNER
═══════════════════════════════════════════════════════ --}}
<section class="about-stats-section">
    <div class="container">
        <div class="about-stats-grid">
            <div class="about-stat-card">
                <div class="about-stat-number">2,500+</div>
                <div class="about-stat-label">Active Members</div>
                <small class="about-stat-sub">Traders, artisans &amp; professionals</small>
            </div>
            <div class="about-stat-card">
                <div class="about-stat-number">₦50M+</div>
                <div class="about-stat-label">Saved Together</div>
                <small class="about-stat-sub">Across rotating circles</small>
            </div>
            <div class="about-stat-card">
                <div class="about-stat-number">100%</div>
                <div class="about-stat-label">Payout Success Rate</div>
                <small class="about-stat-sub">Every scheduled collection paid</small>
            </div>
            <div class="about-stat-card">
                <div class="about-stat-number">36 States</div>
                <div class="about-stat-label">Nationwide Reach</div>
                <small class="about-stat-sub">Works on any smartphone</small>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     ORIGIN STORY SECTION
═══════════════════════════════════════════════════════ --}}
<section class="about-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="about-tag">Why We Built CashFlow</div>
                <h2 class="about-sec-title">
                    "We grew up watching our mothers run Ajo notebooks.<br>
                    <span class="about-gradient-text">We digitised it.</span>"
                </h2>
                <div class="about-story-p">
                    <p>
                        For decades, rotating savings clubs (<em>Ajo</em> in the West, <em>Esusu</em> in the East, <em>Adashe</em> in the North) have provided the working capital that built Nigeria's markets. It provided lump-sum funds for school fees, inventory restocks, and life milestones when traditional banks looked the other way.
                    </p>
                    <p>
                        Yet, anyone who has participated knows the heartbreak: paper ledger notebooks ruined by rain, group leaders traveling without notice, arguments over whose turn it is to collect, and members defaulting after taking their lump sum.
                    </p>
                    <p>
                        <strong>CashFlow Circle was built to keep the soul of community savings while eliminating the stress.</strong> We replaced faded exercise books with tamper-evident digital receipts, replaced manual chasing with automated bank debits, and locked escrow to guarantee that every single hand is paid on time.
                    </p>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="about-story-card">
                    <div class="about-card-glow"></div>
                    <div class="about-quote-icon"><i class="fas fa-quote-left"></i></div>
                    <blockquote class="about-quote-text">
                        "Traditional banking is built on individual isolation. Nigerian community savings is built on collective solidarity. When technology protects that solidarity, everyone prospers."
                    </blockquote>
                    <div class="d-flex align-items-center gap-3 mt-4">
                        <div class="about-avatar">
                            <i class="fas fa-shield-halved"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-white">The CashFlow Circle Promise</div>
                            <div style="font-size: 0.85rem; color: rgba(255,255,255,0.6);">Transparent • Automated • Safe</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     CORE VALUES
═══════════════════════════════════════════════════════ --}}
<section class="about-section about-values-bg">
    <div class="container">
        <div class="text-center mb-5">
            <div class="about-tag mx-auto">Our Principles</div>
            <h2 class="about-sec-title">What Guides Every Line of Code</h2>
            <p class="about-sec-sub mx-auto">Three non-negotiable pillars protecting your hard-earned sweat.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="about-value-card">
                    <div class="about-value-icon" style="background: rgba(34, 197, 94, 0.12); color: #22c55e;">
                        <i class="fas fa-eye"></i>
                    </div>
                    <h4>Radical Transparency</h4>
                    <p>
                        No closed doors. Every drop, every missed deadline, and every collection turn is openly visible in your circle's digital stamp ledger. You always know who paid and whose turn is next.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="about-value-card">
                    <div class="about-value-icon" style="background: rgba(59, 130, 246, 0.12); color: #3b82f6;">
                        <i class="fas fa-robot"></i>
                    </div>
                    <h4>Discipline by Automation</h4>
                    <p>
                        No awkward phone calls and no debt collectors. Scheduled deductions debit connected wallets automatically, and smart SMS/WhatsApp reminders keep everybody disciplined.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="about-value-card">
                    <div class="about-value-icon" style="background: rgba(234, 179, 8, 0.12); color: #eab308;">
                        <i class="fas fa-lock"></i>
                    </div>
                    <h4>Escrow Protection</h4>
                    <p>
                        Your money never sits in an individual's personal pocket. Funds are locked securely in licensed bank escrow until cycle completion, with strict multi-factor administrative review.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     LEADERSHIP & TEAM
═══════════════════════════════════════════════════════ --}}
<section class="about-section">
    <div class="container">
        <div class="text-center mb-5">
            <div class="about-tag mx-auto">Our Leadership</div>
            <h2 class="about-sec-title">Built by Savers, for Savers</h2>
            <p class="about-sec-sub mx-auto">A passionate team of Nigerian fintech operators and grassroots community leaders.</p>
        </div>

        <div class="row g-4 justify-content-center">
            <div class="col-lg-4 col-md-6">
                <div class="about-team-card">
                    <div class="about-team-img-wrapper">
                        <div class="about-team-placeholder-icon">
                            <i class="fas fa-user-tie"></i>
                        </div>
                    </div>
                    <h5 class="about-team-name">Babatunde Adeleke</h5>
                    <div class="about-team-role">Founder &amp; Chief Executive</div>
                    <p class="about-team-bio">
                        Former fintech infrastructure engineer passionate about financial inclusion for market women and artisans across West Africa.
                    </p>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="about-team-card">
                    <div class="about-team-img-wrapper">
                        <div class="about-team-placeholder-icon" style="color: #22c55e;">
                            <i class="fas fa-user-shield"></i>
                        </div>
                    </div>
                    <h5 class="about-team-name">Halima Danjuma</h5>
                    <div class="about-team-role">Head of Trust &amp; Community Operations</div>
                    <p class="about-team-bio">
                        10+ years managing microfinance groups and cooperative savings schemes in Kano, Kaduna, and Abuja.
                    </p>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="about-team-card">
                    <div class="about-team-img-wrapper">
                        <div class="about-team-placeholder-icon" style="color: #3b82f6;">
                            <i class="fas fa-laptop-code"></i>
                        </div>
                    </div>
                    <h5 class="about-team-name">Chiemeka Obi</h5>
                    <div class="about-team-role">Lead Systems Architect</div>
                    <p class="about-team-bio">
                        Specialist in secure high-concurrency payment ledger engines and resilient fintech API integrations.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     CTA SECTION
═══════════════════════════════════════════════════════ --}}
<section class="about-cta-section">
    <div class="container text-center position-relative" style="z-index: 2;">
        <h2 class="about-cta-title">Ready to Start or Join an Ajo Circle?</h2>
        <p class="about-cta-sub mx-auto">
            Open your account in under 2 minutes. Free to join, no monthly maintenance, and 100% peace of mind.
        </p>
        <div class="d-flex flex-wrap justify-content-center gap-3 mt-4">
            <a href="{{ route('register') }}" class="pub-btn-green" style="padding: 12px 32px; font-size: 1.05rem;">
                Start Saving Free <i class="fas fa-arrow-right ms-2"></i>
            </a>
            @php
                $aboutWa = $supportWhatsappUrl ?? 'https://wa.me/2348000000000';
            @endphp
            <a href="{{ $aboutWa }}" target="_blank" class="pub-wa-btn" style="padding: 12px 28px; font-size: 1.05rem;">
                <i class="fab fa-whatsapp"></i> Chat with Our Team
            </a>
        </div>
    </div>
</section>

@endsection

@push('styles')
<style>
    /* ── About Page Styles ── */
    .about-hero {
        background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
        color: white;
        padding: 5rem 1rem 4rem;
        position: relative;
        overflow: hidden;
    }
    .about-hero-bg-dots {
        position: absolute;
        inset: 0;
        background-image: radial-gradient(rgba(34, 197, 94, 0.12) 1px, transparent 1px);
        background-size: 24px 24px;
        opacity: 0.7;
    }
    .about-badge {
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
    .about-hero-title {
        font-size: 2.75rem;
        font-weight: 900;
        line-height: 1.2;
        letter-spacing: -0.03em;
        margin-bottom: 1.25rem;
    }
    .about-gradient-text {
        background: linear-gradient(135deg, #4ade80, #22c55e, #10b981);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .about-hero-sub {
        font-size: 1.15rem;
        color: rgba(255, 255, 255, 0.75);
        max-width: 680px;
        line-height: 1.7;
    }

    /* ── Stats Strip ── */
    .about-stats-section {
        background: #0b1120;
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        padding: 2.5rem 0;
    }
    .about-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1.5rem;
    }
    .about-stat-card {
        text-align: center;
        padding: 1rem;
    }
    .about-stat-number {
        font-size: 2.25rem;
        font-weight: 900;
        color: #22c55e;
        letter-spacing: -0.02em;
        line-height: 1;
        margin-bottom: 0.4rem;
    }
    .about-stat-label {
        font-size: 0.95rem;
        font-weight: 700;
        color: #ffffff;
        margin-bottom: 0.2rem;
    }
    .about-stat-sub {
        font-size: 0.8rem;
        color: rgba(255, 255, 255, 0.45);
    }

    /* ── Section Standard ── */
    .about-section {
        padding: 5rem 0;
    }
    .about-tag {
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
    .about-sec-title {
        font-size: 2.15rem;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        line-height: 1.25;
        margin-bottom: 1rem;
    }
    .about-sec-sub {
        font-size: 1.05rem;
        color: #64748b;
        max-width: 600px;
        line-height: 1.6;
    }
    .about-story-p p {
        font-size: 1.05rem;
        color: #334155;
        line-height: 1.75;
        margin-bottom: 1.25rem;
    }

    /* ── Story Card ── */
    .about-story-card {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        border-radius: 20px;
        padding: 3rem 2.5rem;
        color: white;
        position: relative;
        box-shadow: 0 20px 40px rgba(15, 23, 42, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.08);
        overflow: hidden;
    }
    .about-card-glow {
        position: absolute;
        top: -40px;
        right: -40px;
        width: 140px;
        height: 140px;
        background: radial-gradient(circle, rgba(34, 197, 94, 0.35) 0%, transparent 70%);
    }
    .about-quote-icon {
        font-size: 2.5rem;
        color: #22c55e;
        opacity: 0.5;
        margin-bottom: 1rem;
    }
    .about-quote-text {
        font-size: 1.2rem;
        line-height: 1.7;
        font-style: italic;
        color: rgba(255, 255, 255, 0.9);
        margin: 0;
    }
    .about-avatar {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: rgba(34, 197, 94, 0.2);
        color: #4ade80;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
    }

    /* ── Values ── */
    .about-values-bg {
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
    }
    .about-value-card {
        background: white;
        border-radius: 16px;
        padding: 2.25rem 2rem;
        border: 1px solid #e2e8f0;
        height: 100%;
        transition: transform 0.25s, box-shadow 0.25s;
    }
    .about-value-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px rgba(0, 0, 0, 0.06);
    }
    .about-value-icon {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        margin-bottom: 1.25rem;
    }
    .about-value-card h4 {
        font-size: 1.25rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 0.75rem;
    }
    .about-value-card p {
        font-size: 0.95rem;
        color: #64748b;
        line-height: 1.65;
        margin: 0;
    }

    /* ── Team ── */
    .about-team-card {
        background: white;
        border-radius: 16px;
        padding: 2rem;
        border: 1px solid #e2e8f0;
        text-align: center;
        transition: transform 0.25s, box-shadow 0.25s;
    }
    .about-team-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px rgba(0, 0, 0, 0.06);
    }
    .about-team-img-wrapper {
        width: 84px;
        height: 84px;
        border-radius: 50%;
        background: #f1f5f9;
        margin: 0 auto 1.25rem;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 3px solid #e2e8f0;
    }
    .about-team-placeholder-icon {
        font-size: 2rem;
        color: #0f172a;
    }
    .about-team-name {
        font-size: 1.15rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 0.25rem;
    }
    .about-team-role {
        font-size: 0.85rem;
        font-weight: 700;
        color: #16a34a;
        margin-bottom: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .about-team-bio {
        font-size: 0.875rem;
        color: #64748b;
        line-height: 1.6;
        margin: 0;
    }

    /* ── CTA ── */
    .about-cta-section {
        background: linear-gradient(135deg, #0f172a 0%, #111827 100%);
        color: white;
        padding: 5rem 1rem;
        position: relative;
    }
    .about-cta-title {
        font-size: 2.25rem;
        font-weight: 900;
        letter-spacing: -0.02em;
        margin-bottom: 0.75rem;
    }
    .about-cta-sub {
        font-size: 1.1rem;
        color: rgba(255, 255, 255, 0.75);
        max-width: 580px;
    }

    @media (max-width: 991px) {
        .about-stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        .about-hero-title {
            font-size: 2.2rem;
        }
    }
    @media (max-width: 576px) {
        .about-stats-grid {
            grid-template-columns: 1fr;
        }
        .about-hero-title {
            font-size: 1.85rem;
        }
        .about-story-card {
            padding: 2rem 1.5rem;
        }
    }
</style>
@endpush
