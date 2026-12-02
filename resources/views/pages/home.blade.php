@extends('layouts.public')

@section('title', 'CashFlow Circle — Nigeria\'s Smartest Ajo Platform')

@section('content')

{{-- ═══════════════════════════════════════════════════════
     HERO SECTION
═══════════════════════════════════════════════════════ --}}
<section class="lp-hero">
    <div class="lp-hero-bg-dots"></div>
    <div class="container lp-hero-inner">
        <div class="lp-hero-text">
            <div class="lp-hero-badge">
                <i class="fas fa-shield-alt"></i> Nigeria's Most Trusted Ajo Platform
            </div>
            <h1 class="lp-hero-title">
                Save Together,<br>
                <span class="lp-gradient-text">Collect the Full Pot</span>
            </h1>
            <p class="lp-hero-sub">
                Join a circle of trusted members. Drop your share every round,
                and collect the whole lump sum when it's your turn. Simple as your neighbourhood Ajo — but faster, safer, and always on time.
            </p>
            <div class="lp-hero-btns">
                @auth
                    <a href="{{ route('dashboard') }}" class="lp-btn-primary">
                        Go to My Dashboard <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                @else
                    <a href="{{ route('register') }}" class="lp-btn-primary">
                        Start Saving Free <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                    <a href="#how-it-works" class="lp-btn-ghost">
                        <i class="fas fa-play-circle me-2"></i> See How It Works
                    </a>
                @endauth
            </div>
            <p class="lp-hero-note"><i class="fas fa-check-circle text-success me-1"></i> Free to join · No hidden fees · Cancel anytime</p>
        </div>

        <div class="lp-hero-visual" aria-hidden="true">
            <div class="lp-phone-card lp-phone-card--main">
                <div class="lp-pcard-top">
                    <small class="text-muted">Wallet Balance</small>
                    <span class="lp-pcard-bal">₦125,000.00</span>
                    <small style="color:#22c55e;"><i class="fas fa-lock me-1"></i>₦50,000 safe in Ajo</small>
                </div>
                <div class="lp-pcard-btn">PAY ₦5,000 NOW</div>
                <div class="lp-pcard-stamps">
                    <span class="lp-pcard-stamp paid"><i class="fas fa-check"></i></span>
                    <span class="lp-pcard-stamp paid"><i class="fas fa-check"></i></span>
                    <span class="lp-pcard-stamp paid"><i class="fas fa-check"></i></span>
                    <span class="lp-pcard-stamp current"></span>
                    <span class="lp-pcard-stamp"></span>
                    <span class="lp-pcard-stamp"></span>
                    <span class="lp-pcard-stamp mine"><i class="fas fa-gift"></i></span>
                    <span class="lp-pcard-stamp"></span>
                </div>
                <small class="text-muted" style="font-size:0.7rem;">Your Digital Ajo Card • Round 4 of 8</small>
            </div>

            <div class="lp-float-badge lp-float-badge--paid">
                <i class="fas fa-check-circle"></i>
                <div>
                    <strong>Payout Sent!</strong>
                    <small>₦80,000 → Mama Bisi</small>
                </div>
            </div>

            <div class="lp-float-badge lp-float-badge--notif">
                <i class="fas fa-bell"></i>
                <div>
                    <strong>Your turn in 2 rounds!</strong>
                    <small>Keep paying 💪</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Stats Strip --}}
    <div class="lp-stats-strip">
        <div class="container">
            <div class="lp-stats-inner">
                <div class="lp-stat">
                    <span class="lp-stat-num" data-target="2500">0</span><span class="lp-stat-plus">+</span>
                    <span class="lp-stat-label">Active Members</span>
                </div>
                <div class="lp-stat-divider"></div>
                <div class="lp-stat">
                    <span class="lp-stat-prefix">₦</span><span class="lp-stat-num" data-target="50">0</span><span class="lp-stat-plus">M+</span>
                    <span class="lp-stat-label">Saved Together</span>
                </div>
                <div class="lp-stat-divider"></div>
                <div class="lp-stat">
                    <span class="lp-stat-num" data-target="100">0</span><span class="lp-stat-plus">%</span>
                    <span class="lp-stat-label">Payout Success Rate</span>
                </div>
                <div class="lp-stat-divider"></div>
                <div class="lp-stat">
                    <span class="lp-stat-num" data-target="120">0</span><span class="lp-stat-plus">+</span>
                    <span class="lp-stat-label">Active Circles</span>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     TRUST MARQUEE STRIP
═══════════════════════════════════════════════════════ --}}
<div class="lp-trust-strip">
    <div class="lp-marquee">
        <div class="lp-marquee-track">
            <span>🛒 Oshodi Market Traders</span>
            <span>🏪 Suya Sellers, Kano</span>
            <span>👩‍🍳 Mama Put Owners, Lagos</span>
            <span>🚗 Okada Riders, Ibadan</span>
            <span>💇 Hair Salon Groups, Abuja</span>
            <span>🐄 Cattle Traders, Sokoto</span>
            <span>👗 Fashion Designers, Enugu</span>
            <span>🏗️ Artisans, Port Harcourt</span>
            <span>🛒 Oshodi Market Traders</span>
            <span>🏪 Suya Sellers, Kano</span>
            <span>👩‍🍳 Mama Put Owners, Lagos</span>
            <span>🚗 Okada Riders, Ibadan</span>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════
     HOW IT WORKS
═══════════════════════════════════════════════════════ --}}
<section class="lp-section lp-how" id="how-it-works">
    <div class="container">
        <div class="lp-section-head">
            <div class="lp-section-tag">Simple Process</div>
            <h2 class="lp-section-title">How Ajo Works in 4 Steps</h2>
            <p class="lp-section-sub">Just like the Ajo you know — but automatic, safe, and always on time.</p>
        </div>

        <div class="lp-steps">
            <div class="lp-step">
                <div class="lp-step-num">1</div>
                <div class="lp-step-icon"><i class="fas fa-user-plus"></i></div>
                <h5>Create Account</h5>
                <p>Sign up free in 2 minutes. Just your name, phone, and email — that's all.</p>
            </div>
            <div class="lp-step-arrow"><i class="fas fa-chevron-right"></i></div>
            <div class="lp-step">
                <div class="lp-step-num">2</div>
                <div class="lp-step-icon"><i class="fas fa-users"></i></div>
                <h5>Join an Ajo Circle</h5>
                <p>Browse open circles. Pick daily, weekly or monthly — at any amount that suits you.</p>
            </div>
            <div class="lp-step-arrow"><i class="fas fa-chevron-right"></i></div>
            <div class="lp-step">
                <div class="lp-step-num">3</div>
                <div class="lp-step-icon"><i class="fas fa-hand-holding-usd"></i></div>
                <h5>Drop Your Payment</h5>
                <p>Pay from your wallet every round. One tap and you're done. No chasing, no wahala.</p>
            </div>
            <div class="lp-step-arrow"><i class="fas fa-chevron-right"></i></div>
            <div class="lp-step">
                <div class="lp-step-num">4</div>
                <div class="lp-step-icon"><i class="fas fa-piggy-bank"></i></div>
                <h5>Collect Your Money</h5>
                <p>When your round comes, the full pot drops straight to your bank. Simple!</p>
            </div>
        </div>

        <div class="text-center mt-5">
            @guest
            <a href="{{ route('register') }}" class="lp-btn-primary lp-btn-lg">
                Join Free Today <i class="fas fa-arrow-right ms-2"></i>
            </a>
            @endguest
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     FEATURES
═══════════════════════════════════════════════════════ --}}
<section class="lp-section lp-features" id="features">
    <div class="container">
        <div class="lp-section-head">
            <div class="lp-section-tag">Why CashFlow Circle?</div>
            <h2 class="lp-section-title">Built for the Way Nigerians Save</h2>
            <p class="lp-section-sub">Everything that makes Ajo work — and none of the painful parts.</p>
        </div>
        <div class="lp-features-grid">
            <div class="lp-feat-card">
                <div class="lp-feat-icon" style="background:#dcfce7;color:#15803d;"><i class="fas fa-robot"></i></div>
                <h5>Automatic Deductions</h5>
                <p>No more chasing members for money. Payments are scheduled and deducted automatically.</p>
            </div>
            <div class="lp-feat-card">
                <div class="lp-feat-icon" style="background:#dbeafe;color:#1d4ed8;"><i class="fas fa-eye"></i></div>
                <h5>Full Transparency</h5>
                <p>Every contribution and payout is recorded in a ledger every member can see. No secrets.</p>
            </div>
            <div class="lp-feat-card">
                <div class="lp-feat-icon" style="background:#fef3c7;color:#b45309;"><i class="fas fa-bolt"></i></div>
                <h5>Instant Bank Payout</h5>
                <p>When your turn comes, the full amount goes straight to your bank account. No delays.</p>
            </div>
            <div class="lp-feat-card">
                <div class="lp-feat-icon" style="background:#ede9fe;color:#6d28d9;"><i class="fas fa-layer-group"></i></div>
                <h5>Hold Multiple Hands</h5>
                <p>Put in 2 or 3 hands in one circle to collect a bigger payout when your turn comes.</p>
            </div>
            <div class="lp-feat-card">
                <div class="lp-feat-icon" style="background:#fce7f3;color:#be185d;"><i class="fab fa-whatsapp"></i></div>
                <h5>WhatsApp Support</h5>
                <p>Chat with the admin directly on WhatsApp. One tap and your problem is solved fast.</p>
            </div>
            <div class="lp-feat-card">
                <div class="lp-feat-icon" style="background:#ecfeff;color:#0e7490;"><i class="fas fa-mobile-alt"></i></div>
                <h5>Works on Any Phone</h5>
                <p>Optimised for all phones — Android, iPhone, or basic smartphones. Add to home screen.</p>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     TESTIMONIALS
═══════════════════════════════════════════════════════ --}}
<section class="lp-section lp-testi">
    <div class="container">
        <div class="lp-section-head">
            <div class="lp-section-tag">Real Members</div>
            <h2 class="lp-section-title">What Our Members Say</h2>
        </div>
        <div class="lp-testi-grid">
            <div class="lp-testi-card">
                <div class="lp-testi-stars">★★★★★</div>
                <p>"Before I use CashFlow, my Ajo person use to carry our money. Now everything is on my phone. When my turn reach, the money enter my account by morning. I tell all my market friends!"</p>
                <div class="lp-testi-author">
                    <div class="lp-testi-avatar" style="background:linear-gradient(135deg,#f59e0b,#d97706);">M</div>
                    <div>
                        <strong>Mama Chidi</strong>
                        <small>Trader · Oshodi Market, Lagos</small>
                    </div>
                </div>
            </div>
            <div class="lp-testi-card lp-testi-card--featured">
                <div class="lp-testi-stars">★★★★★</div>
                <p>"I was skeptical at first — how can I trust an app with my Ajo money? But after my first collection of ₦80,000, I never looked back. The record of every payment is there for all to see."</p>
                <div class="lp-testi-author">
                    <div class="lp-testi-avatar" style="background:linear-gradient(135deg,#22c55e,#15803d);">E</div>
                    <div>
                        <strong>Emeka Okafor</strong>
                        <small>Mechanic · Nnewi, Anambra</small>
                    </div>
                </div>
            </div>
            <div class="lp-testi-card">
                <div class="lp-testi-stars">★★★★★</div>
                <p>"Our salon group of 12 ladies been running Ajo for 3 years with a notebook. Since we moved to CashFlow, not one fight about money! The system handles everything automatically."</p>
                <div class="lp-testi-author">
                    <div class="lp-testi-avatar" style="background:linear-gradient(135deg,#8b5cf6,#6d28d9);">F</div>
                    <div>
                        <strong>Fatima Aliyu</strong>
                        <small>Salon Owner · Wuse, Abuja</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     PRICING TEASER
═══════════════════════════════════════════════════════ --}}
<section class="lp-section lp-pricing-teaser">
    <div class="container">
        <div class="lp-pricing-box">
            <div class="lp-section-tag mb-3">Simple Pricing</div>
            <h2 class="lp-section-title mb-2">Honest Pricing. No Wahala.</h2>
            <p class="lp-section-sub mb-4">You always know what things cost before you commit.</p>
            <div class="lp-pricing-pills">
                <div class="lp-ppill">
                    <i class="fas fa-gift"></i>
                    <div>
                        <strong>Joining</strong>
                        <span>Free forever</span>
                    </div>
                </div>
                <div class="lp-ppill">
                    <i class="fas fa-coins"></i>
                    <div>
                        <strong>Contributions</strong>
                        <span>100% yours</span>
                    </div>
                </div>
                <div class="lp-ppill">
                    <i class="fas fa-university"></i>
                    <div>
                        <strong>Cashout</strong>
                        <span>Small % fee</span>
                    </div>
                </div>
            </div>
            <a href="{{ route('pricing') }}" class="lp-btn-ghost mt-4">See Full Pricing Details →</a>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     FINAL CTA
═══════════════════════════════════════════════════════ --}}
<section class="lp-cta">
    <div class="lp-cta-dots"></div>
    <div class="container text-center">
        <div class="lp-cta-inner">
            <h2 class="lp-cta-title">Ready to Start Your Ajo Circle?</h2>
            <p class="lp-cta-sub">Join thousands of Nigerians saving smart, collecting fast, and building real wealth together.</p>
            <div class="lp-cta-btns">
                @guest
                    <a href="{{ route('register') }}" class="lp-btn-primary lp-btn-lg">
                        Create Free Account <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                @else
                    <a href="{{ route('circles.index') }}" class="lp-btn-primary lp-btn-lg">
                        Browse Circles <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                @endguest
                @php $wa = $supportWhatsappUrl ?? 'https://wa.me/2348000000000'; @endphp
                <a href="{{ $wa }}" target="_blank" class="lp-cta-wa">
                    <i class="fab fa-whatsapp"></i> Chat on WhatsApp
                </a>
            </div>
        </div>
    </div>
</section>

@endsection

@push('styles')
<style>
/* ─── Home Page Styles ─── */
:root {
    --lp-navy: #0f172a;
    --lp-navy-2: #1e293b;
    --lp-green: #22c55e;
    --lp-green-d: #15803d;
    --lp-gold: #f59e0b;
}

/* Hero */
.lp-hero {
    background: linear-gradient(145deg, #0f172a 0%, #1a2744 60%, #0f2918 100%);
    color: white;
    padding: 5rem 0 0;
    position: relative;
    overflow: hidden;
}
.lp-hero-bg-dots {
    position: absolute; inset: 0;
    background-image: radial-gradient(rgba(34,197,94,0.12) 1px, transparent 1px);
    background-size: 32px 32px;
    pointer-events: none;
}
.lp-hero-inner {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 4rem;
    align-items: center;
    padding-bottom: 4rem;
}
.lp-hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(34,197,94,0.15);
    color: #4ade80;
    border: 1px solid rgba(34,197,94,0.3);
    padding: 6px 16px;
    border-radius: 999px;
    font-size: 0.8rem;
    font-weight: 600;
    margin-bottom: 1.25rem;
}
.lp-hero-title {
    font-size: clamp(2.4rem, 5vw, 3.8rem);
    font-weight: 900;
    line-height: 1.1;
    margin-bottom: 1.25rem;
    letter-spacing: -0.02em;
}
.lp-gradient-text {
    background: linear-gradient(135deg, #22c55e, #4ade80, #86efac);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}
.lp-hero-sub {
    color: rgba(255,255,255,0.72);
    font-size: 1.05rem;
    line-height: 1.7;
    max-width: 520px;
    margin-bottom: 2rem;
}
.lp-hero-btns {
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
    margin-bottom: 1rem;
}
.lp-hero-note {
    color: rgba(255,255,255,0.45);
    font-size: 0.82rem;
    margin: 0;
}

/* Buttons */
.lp-btn-primary {
    display: inline-flex;
    align-items: center;
    background: linear-gradient(135deg, #22c55e, #16a34a);
    color: white !important;
    padding: 14px 28px;
    border-radius: 12px;
    font-size: 1rem;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.25s;
    box-shadow: 0 4px 20px rgba(34,197,94,0.35);
    border: none;
    font-family: 'Outfit', sans-serif;
}
.lp-btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 30px rgba(34,197,94,0.45);
}
.lp-btn-primary.lp-btn-lg { padding: 16px 36px; font-size: 1.1rem; border-radius: 14px; }
.lp-btn-ghost {
    display: inline-flex;
    align-items: center;
    background: rgba(255,255,255,0.08);
    color: white !important;
    padding: 14px 28px;
    border-radius: 12px;
    font-size: 1rem;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.25s;
    border: 1px solid rgba(255,255,255,0.15);
    font-family: 'Outfit', sans-serif;
}
.lp-btn-ghost:hover { background: rgba(255,255,255,0.14); color: white !important; }

/* Hero Visual */
.lp-hero-visual {
    position: relative;
    height: 420px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.lp-phone-card {
    background: white;
    border-radius: 22px;
    padding: 1.5rem;
    width: 280px;
    box-shadow: 0 24px 60px rgba(0,0,0,0.5);
    animation: heroFloat 3.5s ease-in-out infinite;
    position: relative;
    z-index: 2;
}
.lp-pcard-top { margin-bottom: 1rem; }
.lp-pcard-top small { display: block; color: #64748b; font-size: 0.75rem; margin-bottom: 2px; }
.lp-pcard-bal {
    display: block;
    font-size: 1.6rem;
    font-weight: 900;
    color: #0f172a;
    margin-bottom: 2px;
}
.lp-pcard-btn {
    background: linear-gradient(135deg, #22c55e, #15803d);
    color: white;
    border-radius: 10px;
    padding: 10px;
    text-align: center;
    font-weight: 800;
    font-size: 0.9rem;
    margin-bottom: 1rem;
    cursor: pointer;
}
.lp-pcard-stamps {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    margin-bottom: 0.5rem;
}
.lp-pcard-stamp {
    width: 28px; height: 28px;
    border-radius: 50%;
    background: #e2e8f0;
    display: flex; align-items: center; justify-content: center;
    font-size: 0.7rem;
    color: white;
}
.lp-pcard-stamp.paid { background: #22c55e; }
.lp-pcard-stamp.current { background: #f59e0b; border: 2px solid #d97706; animation: pulse 1.5s infinite; }
.lp-pcard-stamp.mine { background: linear-gradient(135deg, #6366f1, #4f46e5); }

/* Float badges */
.lp-float-badge {
    position: absolute;
    background: white;
    border-radius: 14px;
    padding: 10px 14px;
    display: flex;
    align-items: center;
    gap: 10px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.2);
    font-size: 0.78rem;
    z-index: 3;
    animation: heroFloat 4s ease-in-out infinite;
}
.lp-float-badge i { font-size: 1.2rem; }
.lp-float-badge strong { display: block; font-size: 0.8rem; color: #0f172a; }
.lp-float-badge small { color: #64748b; }
.lp-float-badge--paid { top: 30px; right: -20px; animation-delay: 0.5s; }
.lp-float-badge--paid i { color: #22c55e; }
.lp-float-badge--notif { bottom: 50px; left: -20px; animation-delay: 1.2s; }
.lp-float-badge--notif i { color: #f59e0b; }

@keyframes heroFloat {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}
@keyframes pulse {
    0%, 100% { box-shadow: 0 0 0 0 rgba(245,158,11,0.4); }
    50% { box-shadow: 0 0 0 6px rgba(245,158,11,0); }
}

/* Stats Strip */
.lp-stats-strip {
    background: rgba(0,0,0,0.4);
    border-top: 1px solid rgba(255,255,255,0.08);
    padding: 1.25rem 0;
}
.lp-stats-inner {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 3rem;
    flex-wrap: wrap;
}
.lp-stat { text-align: center; }
.lp-stat-num {
    font-size: 1.8rem;
    font-weight: 900;
    color: white;
    line-height: 1;
}
.lp-stat-prefix, .lp-stat-plus {
    font-size: 1.4rem;
    font-weight: 800;
    color: #22c55e;
}
.lp-stat-label {
    display: block;
    font-size: 0.75rem;
    color: rgba(255,255,255,0.5);
    margin-top: 4px;
}
.lp-stat-divider {
    width: 1px; height: 36px;
    background: rgba(255,255,255,0.12);
}

/* Trust Marquee */
.lp-trust-strip {
    background: #f0fdf4;
    border-top: 1px solid #dcfce7;
    border-bottom: 1px solid #dcfce7;
    padding: 0.8rem 0;
    overflow: hidden;
}
.lp-marquee { overflow: hidden; white-space: nowrap; }
.lp-marquee-track {
    display: inline-flex;
    gap: 3rem;
    animation: marquee 28s linear infinite;
}
.lp-marquee-track span {
    font-size: 0.82rem;
    font-weight: 600;
    color: #15803d;
    white-space: nowrap;
}
@keyframes marquee {
    from { transform: translateX(0); }
    to { transform: translateX(-50%); }
}

/* Sections */
.lp-section { padding: 5rem 0; }
.lp-section-head { text-align: center; margin-bottom: 3.5rem; }
.lp-section-tag {
    display: inline-block;
    background: #dcfce7;
    color: #15803d;
    border: 1px solid #bbf7d0;
    padding: 4px 14px;
    border-radius: 999px;
    font-size: 0.78rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    margin-bottom: 0.75rem;
}
.lp-section-title {
    font-size: clamp(1.8rem, 3vw, 2.6rem);
    font-weight: 900;
    color: #0f172a;
    margin-bottom: 0.5rem;
    letter-spacing: -0.02em;
}
.lp-section-sub {
    color: #64748b;
    font-size: 1.05rem;
    max-width: 560px;
    margin: 0 auto;
}

/* How It Works */
.lp-how { background: #f8fafc; }
.lp-steps {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
    justify-content: center;
    flex-wrap: wrap;
}
.lp-step {
    flex: 1;
    min-width: 160px;
    max-width: 220px;
    text-align: center;
    padding: 1.5rem 1rem;
}
.lp-step-num {
    width: 40px; height: 40px;
    background: #0f172a;
    color: white;
    border-radius: 50%;
    font-size: 1rem;
    font-weight: 900;
    display: inline-flex; align-items: center; justify-content: center;
    margin: 0 auto 0.75rem;
}
.lp-step-icon {
    width: 60px; height: 60px;
    background: linear-gradient(135deg, #dcfce7, #bbf7d0);
    border-radius: 16px;
    font-size: 1.5rem;
    color: #15803d;
    display: inline-flex; align-items: center; justify-content: center;
    margin: 0 auto 1rem;
    box-shadow: 0 4px 14px rgba(34,197,94,0.2);
}
.lp-step h5 { font-size: 1rem; font-weight: 800; color: #0f172a; margin-bottom: 0.5rem; }
.lp-step p { font-size: 0.85rem; color: #64748b; line-height: 1.6; margin: 0; }
.lp-step-arrow {
    color: #cbd5e1;
    font-size: 1.5rem;
    padding-top: 4rem;
    flex-shrink: 0;
}

/* Features */
.lp-features { background: white; }
.lp-features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 1.5rem;
}
.lp-feat-card {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    padding: 1.75rem;
    transition: transform 0.25s, box-shadow 0.25s;
}
.lp-feat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 16px 40px rgba(15,23,42,0.1);
}
.lp-feat-icon {
    width: 52px; height: 52px;
    border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.3rem;
    margin-bottom: 1rem;
}
.lp-feat-card h5 { font-size: 1rem; font-weight: 800; color: #0f172a; margin-bottom: 0.5rem; }
.lp-feat-card p { font-size: 0.875rem; color: #64748b; line-height: 1.65; margin: 0; }

/* Testimonials */
.lp-testi { background: #0f172a; }
.lp-testi .lp-section-tag { background: rgba(34,197,94,0.15); color: #4ade80; border-color: rgba(34,197,94,0.25); }
.lp-testi .lp-section-title { color: white; }
.lp-testi .lp-section-sub { color: rgba(255,255,255,0.55); }
.lp-testi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1.5rem;
}
.lp-testi-card {
    background: rgba(255,255,255,0.05);
    border: 1px solid rgba(255,255,255,0.08);
    border-radius: 20px;
    padding: 2rem;
    transition: transform 0.25s;
}
.lp-testi-card:hover { transform: translateY(-4px); }
.lp-testi-card--featured {
    background: linear-gradient(135deg, rgba(34,197,94,0.12), rgba(21,128,61,0.08));
    border-color: rgba(34,197,94,0.25);
}
.lp-testi-stars { color: #f59e0b; font-size: 1rem; margin-bottom: 1rem; }
.lp-testi-card p {
    color: rgba(255,255,255,0.78);
    font-size: 0.9rem;
    line-height: 1.7;
    margin-bottom: 1.5rem;
    font-style: italic;
}
.lp-testi-author { display: flex; align-items: center; gap: 12px; }
.lp-testi-avatar {
    width: 44px; height: 44px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.1rem;
    font-weight: 800;
    color: white;
    flex-shrink: 0;
}
.lp-testi-author strong { display: block; color: white; font-size: 0.9rem; }
.lp-testi-author small { color: rgba(255,255,255,0.45); font-size: 0.78rem; }

/* Pricing Teaser */
.lp-pricing-teaser { background: #f0fdf4; }
.lp-pricing-box {
    text-align: center;
    max-width: 700px;
    margin: 0 auto;
}
.lp-pricing-pills {
    display: flex;
    justify-content: center;
    gap: 1rem;
    flex-wrap: wrap;
    margin-top: 1.5rem;
}
.lp-ppill {
    display: flex;
    align-items: center;
    gap: 12px;
    background: white;
    border: 1px solid #bbf7d0;
    border-radius: 14px;
    padding: 1rem 1.5rem;
    min-width: 160px;
    box-shadow: 0 2px 8px rgba(34,197,94,0.08);
}
.lp-ppill i { font-size: 1.4rem; color: #22c55e; }
.lp-ppill strong { display: block; color: #0f172a; font-size: 0.9rem; font-weight: 700; }
.lp-ppill span { color: #64748b; font-size: 0.8rem; }

/* Final CTA */
.lp-cta {
    background: linear-gradient(135deg, #0f172a 0%, #082014 100%);
    padding: 6rem 0;
    position: relative;
    overflow: hidden;
}
.lp-cta-dots {
    position: absolute; inset: 0;
    background-image: radial-gradient(rgba(34,197,94,0.08) 1px, transparent 1px);
    background-size: 28px 28px;
    pointer-events: none;
}
.lp-cta-inner { position: relative; z-index: 1; }
.lp-cta-title {
    font-size: clamp(2rem, 4vw, 3rem);
    font-weight: 900;
    color: white;
    margin-bottom: 1rem;
    letter-spacing: -0.02em;
}
.lp-cta-sub {
    color: rgba(255,255,255,0.6);
    font-size: 1.1rem;
    max-width: 560px;
    margin: 0 auto 2.5rem;
}
.lp-cta-btns {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 1.25rem;
    flex-wrap: wrap;
}
.lp-cta-wa {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #25D366;
    color: white !important;
    padding: 14px 28px;
    border-radius: 12px;
    font-size: 1rem;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.25s;
}
.lp-cta-wa:hover { background: #1ebe5c; transform: translateY(-2px); color: white !important; }

/* ── Responsive ── */
@media (max-width: 991px) {
    .lp-hero-inner { grid-template-columns: 1fr; gap: 2rem; }
    .lp-hero-visual { display: none; }
    .lp-hero { text-align: center; }
    .lp-hero-sub, .lp-hero-title { max-width: 100%; }
    .lp-hero-btns { justify-content: center; }
    .lp-hero-note { text-align: center; }
    .lp-stats-inner { gap: 1.5rem; }
    .lp-step-arrow { display: none; }
    .lp-steps { gap: 2rem; }
    .lp-hero { padding: 3.5rem 0 0; }
    .lp-section { padding: 3.5rem 0; }
}
@media (max-width: 576px) {
    .lp-hero-title { font-size: 2rem; }
    .lp-stat-num { font-size: 1.4rem; }
    .lp-stat-prefix, .lp-stat-plus { font-size: 1.1rem; }
    .lp-pricing-pills { flex-direction: column; align-items: center; }
    .lp-ppill { min-width: 240px; }
}
</style>
@endpush

@push('scripts')
<script>
// Animated counter
document.addEventListener('DOMContentLoaded', function () {
    var counters = document.querySelectorAll('.lp-stat-num[data-target]');
    var started = false;
    function runCounters() {
        if (started) return; started = true;
        counters.forEach(function(el) {
            var target = parseInt(el.dataset.target, 10);
            var duration = 1800;
            var step = target / (duration / 16);
            var current = 0;
            var timer = setInterval(function() {
                current = Math.min(current + step, target);
                el.textContent = Math.floor(current).toLocaleString('en-NG');
                if (current >= target) clearInterval(timer);
            }, 16);
        });
    }
    // Intersection observer
    var stripEl = document.querySelector('.lp-stats-strip');
    if (stripEl && 'IntersectionObserver' in window) {
        var obs = new IntersectionObserver(function(entries) {
            if (entries[0].isIntersecting) { runCounters(); obs.disconnect(); }
        }, { threshold: 0.3 });
        obs.observe(stripEl);
    } else { runCounters(); }
});
</script>
@endpush
