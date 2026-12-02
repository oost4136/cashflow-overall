@extends('layouts.public')

@section('title', 'Pricing — CashFlow Circle')

@section('content')

{{-- ═══════════════════════════════════════════════════════
     PRICING HERO
═══════════════════════════════════════════════════════ --}}
<section class="pricing-hero">
    <div class="pricing-hero-bg-dots"></div>
    <div class="container text-center position-relative" style="z-index: 2;">
        <div class="pricing-badge mb-3">
            <i class="fas fa-tags me-2"></i> Transparent &amp; Fair
        </div>
        <h1 class="pricing-hero-title">
            Honest Pricing.<br>
            <span class="pricing-gradient-text">Zero Surprises.</span>
        </h1>
        <p class="pricing-hero-sub mx-auto">
            No registration fees, no monthly account maintenance, and no hidden deductions. You always see exactly what you pay and what you collect before you commit.
        </p>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     3-COLUMN PRICING CARDS
═══════════════════════════════════════════════════════ --}}
<section class="pricing-section">
    <div class="container">
        <div class="row g-4 justify-content-center">
            {{-- Card 1: Joining --}}
            <div class="col-lg-4 col-md-6">
                <div class="pricing-card">
                    <div class="pricing-card-header">
                        <div class="pricing-plan-icon" style="background: rgba(34, 197, 94, 0.12); color: #22c55e;">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <h3 class="pricing-plan-name">Joining &amp; Membership</h3>
                        <p class="pricing-plan-desc">Create your account and start exploring savings circles.</p>
                        <div class="pricing-price-box">
                            <span class="pricing-price-currency">₦</span>
                            <span class="pricing-price-amount">0</span>
                            <span class="pricing-price-period">/ forever</span>
                        </div>
                    </div>
                    <hr class="pricing-card-divider">
                    <ul class="pricing-feature-list">
                        <li><i class="fas fa-check-circle text-success"></i> Free account creation in 2 minutes</li>
                        <li><i class="fas fa-check-circle text-success"></i> Dedicated Kuda Virtual Bank Account</li>
                        <li><i class="fas fa-check-circle text-success"></i> Join unlimited public &amp; private circles</li>
                        <li><i class="fas fa-check-circle text-success"></i> Zero monthly account maintenance fees</li>
                        <li><i class="fas fa-check-circle text-success"></i> WhatsApp &amp; in-app customer support</li>
                    </ul>
                    <a href="{{ route('register') }}" class="pricing-btn pricing-btn-outline w-100 mt-auto">
                        Get Started Free
                    </a>
                </div>
            </div>

            {{-- Card 2: Circle Contributions (Featured) --}}
            <div class="col-lg-4 col-md-6">
                <div class="pricing-card pricing-card-featured">
                    <div class="pricing-featured-tag">Most Popular</div>
                    <div class="pricing-card-header">
                        <div class="pricing-plan-icon" style="background: rgba(34, 197, 94, 0.2); color: #22c55e;">
                            <i class="fas fa-coins"></i>
                        </div>
                        <h3 class="pricing-plan-name">Circle Contributions</h3>
                        <p class="pricing-plan-desc">What you drop is what your group saves. The full pot goes to the winner.</p>
                        <div class="pricing-price-box">
                            <span class="pricing-price-amount">0%</span>
                            <span class="pricing-price-period">platform cut</span>
                        </div>
                    </div>
                    <hr class="pricing-card-divider">
                    <ul class="pricing-feature-list">
                        <li><i class="fas fa-check-circle text-success"></i> <strong>100% of member drops</strong> go to the pot</li>
                        <li><i class="fas fa-check-circle text-success"></i> CashFlow takes 0% cut from your savings</li>
                        <li><i class="fas fa-check-circle text-success"></i> Automated scheduled deductions</li>
                        <li><i class="fas fa-check-circle text-success"></i> Transparent real-time digital Ajo stamp card</li>
                        <li><i class="fas fa-check-circle text-success"></i> Optional circle commission set by group rules</li>
                    </ul>
                    <a href="{{ route('circles.index') }}" class="pricing-btn pricing-btn-primary w-100 mt-auto">
                        Browse Active Circles
                    </a>
                </div>
            </div>

            {{-- Card 3: Bank Cashout --}}
            <div class="col-lg-4 col-md-6">
                <div class="pricing-card">
                    <div class="pricing-card-header">
                        <div class="pricing-plan-icon" style="background: rgba(59, 130, 246, 0.12); color: #3b82f6;">
                            <i class="fas fa-building-columns"></i>
                        </div>
                        <h3 class="pricing-plan-name">Bank Withdrawals</h3>
                        <p class="pricing-plan-desc">Send your collection directly to your commercial bank account.</p>
                        <div class="pricing-price-box">
                            <span class="pricing-price-amount">Minimal</span>
                            <span class="pricing-price-period">fee on cashout</span>
                        </div>
                    </div>
                    <hr class="pricing-card-divider">
                    <ul class="pricing-feature-list">
                        <li><i class="fas fa-check-circle text-success"></i> Instant transfers to OPay, PalmPay, GTB, Zenith</li>
                        <li><i class="fas fa-check-circle text-success"></i> Exact fee clearly shown <strong>before</strong> confirmation</li>
                        <li><i class="fas fa-check-circle text-success"></i> Zero surprise deductions upon landing</li>
                        <li><i class="fas fa-check-circle text-success"></i> Multi-level fraud and identity protection</li>
                        <li><i class="fas fa-check-circle text-success"></i> Instant SMS / WhatsApp transfer receipt</li>
                    </ul>
                    <a href="{{ route('register') }}" class="pricing-btn pricing-btn-outline w-100 mt-auto">
                        Join &amp; Save Today
                    </a>
                </div>
            </div>
        </div>

        {{-- Transparency Note Card --}}
        <div class="row justify-content-center mt-5">
            <div class="col-lg-10">
                <div class="pricing-notice-card">
                    <div class="d-flex align-items-center gap-3">
                        <div class="pricing-notice-icon">
                            <i class="fas fa-shield-halved"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1 text-white">Our 100% Financial Transparency Guarantee</h5>
                            <p class="mb-0 text-white-50" style="font-size: 0.95rem;">
                                If a circle rule requires a default penalty for a late drop or a small organizer commission, it is visibly shown in the circle rules <strong>before</strong> you join. CashFlow Circle will never add an unannounced fee to your transactions.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     PRICING FAQ ACCORDION
═══════════════════════════════════════════════════════ --}}
<section class="pricing-section pricing-faq-bg">
    <div class="container">
        <div class="text-center mb-5">
            <div class="pricing-tag mx-auto">Got Questions?</div>
            <h2 class="pricing-sec-title">Frequently Asked Pricing Questions</h2>
            <p class="pricing-sec-sub mx-auto">Everything you need to know about fees, collections, and withdrawals.</p>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="pricing-accordion" id="pricingFaqAccordion">
                    {{-- FAQ 1 --}}
                    <div class="pricing-faq-item">
                        <button class="pricing-faq-btn" onclick="togglePricingFaq(this)">
                            <span>Does CashFlow Circle charge monthly account maintenance fees?</span>
                            <i class="fas fa-chevron-down pricing-faq-arrow"></i>
                        </button>
                        <div class="pricing-faq-answer">
                            <p>
                                <strong>No, never.</strong> Creating an account, maintaining your balance, and holding a wallet on CashFlow Circle is 100% free. There are no monthly maintenance charges, SMS card charges, or dormancy fees.
                            </p>
                        </div>
                    </div>

                    {{-- FAQ 2 --}}
                    <div class="pricing-faq-item">
                        <button class="pricing-faq-btn" onclick="togglePricingFaq(this)">
                            <span>How does CashFlow Circle make money if joining is free?</span>
                            <i class="fas fa-chevron-down pricing-faq-arrow"></i>
                        </button>
                        <div class="pricing-faq-answer">
                            <p>
                                We earn a tiny transaction handling fee only when you cash out funds from your digital wallet to an external commercial bank account. We do not touch your circle drops or take a percentage of your contributions.
                            </p>
                        </div>
                    </div>

                    {{-- FAQ 3 --}}
                    <div class="pricing-faq-item">
                        <button class="pricing-faq-btn" onclick="togglePricingFaq(this)">
                            <span>What happens if a member drops their contribution late?</span>
                            <i class="fas fa-chevron-down pricing-faq-arrow"></i>
                        </button>
                        <div class="pricing-faq-answer">
                            <p>
                                Each circle defines its own penalty rule before launch (either None, a Flat Naira amount like ₦500, or a Percentage like 5%). If a member misses the cycle deadline, the automated system applies that penalty to protect punctual members. This fee goes to the circle pool or compensation fund according to circle rules, not to us.
                            </p>
                        </div>
                    </div>

                    {{-- FAQ 4 --}}
                    <div class="pricing-faq-item">
                        <button class="pricing-faq-btn" onclick="togglePricingFaq(this)">
                            <span>Are there charges when I fund my CashFlow wallet?</span>
                            <i class="fas fa-chevron-down pricing-faq-arrow"></i>
                        </button>
                        <div class="pricing-faq-answer">
                            <p>
                                Funding via your personal dedicated Kuda virtual bank account is completely free from our end. Your originating bank (e.g. GTBank, Zenith, OPay) may only charge their standard interbank transfer fee (typically ₦10 to ₦25, or ₦0 for apps like OPay/PalmPay).
                            </p>
                        </div>
                    </div>

                    {{-- FAQ 5 --}}
                    <div class="pricing-faq-item">
                        <button class="pricing-faq-btn" onclick="togglePricingFaq(this)">
                            <span>Can an organizer set a commission on circle collections?</span>
                            <i class="fas fa-chevron-down pricing-faq-arrow"></i>
                        </button>
                        <div class="pricing-faq-answer">
                            <p>
                                Yes. Some community group managers set a modest commission (e.g., flat ₦1,000 or 2%) to cover group administrative work. If a circle has a commission, it is clearly highlighted on the circle details page before you click "Join Circle". You always have 100% control over which circles you enter.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     CTA STRIP
═══════════════════════════════════════════════════════ --}}
<section class="pricing-cta-section">
    <div class="container text-center position-relative" style="z-index: 2;">
        <h2 class="pricing-cta-title">Ready to Save with Total Peace of Mind?</h2>
        <p class="pricing-cta-sub mx-auto">
            Join thousands of market traders and smart savers. Create your free account in 2 minutes.
        </p>
        <div class="d-flex flex-wrap justify-content-center gap-3 mt-4">
            <a href="{{ route('register') }}" class="pub-btn-green" style="padding: 12px 32px; font-size: 1.05rem;">
                Start Free Today <i class="fas fa-arrow-right ms-2"></i>
            </a>
            <a href="{{ route('circles.index') }}" class="pub-btn-outline" style="padding: 12px 28px; font-size: 1.05rem;">
                Browse Circles
            </a>
        </div>
    </div>
</section>

@endsection

@push('styles')
<style>
    /* ── Pricing Styles ── */
    .pricing-hero {
        background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
        color: white;
        padding: 5rem 1rem 4rem;
        position: relative;
        overflow: hidden;
    }
    .pricing-hero-bg-dots {
        position: absolute;
        inset: 0;
        background-image: radial-gradient(rgba(34, 197, 94, 0.12) 1px, transparent 1px);
        background-size: 24px 24px;
        opacity: 0.7;
    }
    .pricing-badge {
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
    .pricing-hero-title {
        font-size: 2.75rem;
        font-weight: 900;
        line-height: 1.2;
        letter-spacing: -0.03em;
        margin-bottom: 1.25rem;
    }
    .pricing-gradient-text {
        background: linear-gradient(135deg, #4ade80, #22c55e, #10b981);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .pricing-hero-sub {
        font-size: 1.15rem;
        color: rgba(255, 255, 255, 0.75);
        max-width: 660px;
        line-height: 1.7;
    }

    /* ── Cards Section ── */
    .pricing-section {
        padding: 5rem 0;
    }
    .pricing-card {
        background: white;
        border-radius: 20px;
        border: 1px solid #e2e8f0;
        padding: 2.5rem 2rem;
        display: flex;
        flex-direction: column;
        height: 100%;
        position: relative;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
        transition: transform 0.25s, box-shadow 0.25s;
    }
    .pricing-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 16px 36px rgba(0, 0, 0, 0.08);
    }
    .pricing-card-featured {
        border: 2px solid #22c55e;
        box-shadow: 0 10px 30px rgba(34, 197, 94, 0.15);
    }
    .pricing-featured-tag {
        position: absolute;
        top: -14px;
        left: 50%;
        transform: translateX(-50%);
        background: linear-gradient(135deg, #22c55e, #16a34a);
        color: white;
        font-size: 0.75rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        padding: 4px 14px;
        border-radius: 999px;
    }
    .pricing-plan-icon {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        margin-bottom: 1.25rem;
    }
    .pricing-plan-name {
        font-size: 1.35rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 0.4rem;
    }
    .pricing-plan-desc {
        font-size: 0.9rem;
        color: #64748b;
        margin-bottom: 1.25rem;
        min-height: 42px;
        line-height: 1.5;
    }
    .pricing-price-box {
        display: flex;
        align-items: baseline;
        gap: 4px;
        margin-bottom: 0.5rem;
    }
    .pricing-price-currency {
        font-size: 1.5rem;
        font-weight: 800;
        color: #0f172a;
    }
    .pricing-price-amount {
        font-size: 2.75rem;
        font-weight: 900;
        color: #0f172a;
        letter-spacing: -0.03em;
        line-height: 1;
    }
    .pricing-price-period {
        font-size: 0.9rem;
        font-weight: 600;
        color: #64748b;
    }
    .pricing-card-divider {
        border-color: #f1f5f9;
        margin: 1.5rem 0;
    }
    .pricing-feature-list {
        list-style: none;
        padding: 0;
        margin: 0 0 2rem 0;
        display: flex;
        flex-direction: column;
        gap: 0.85rem;
    }
    .pricing-feature-list li {
        font-size: 0.92rem;
        color: #334155;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        line-height: 1.5;
    }
    .pricing-feature-list li i {
        margin-top: 3px;
        font-size: 1rem;
        flex-shrink: 0;
    }

    /* ── Buttons ── */
    .pricing-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 12px 24px;
        border-radius: 10px;
        font-weight: 700;
        font-size: 0.95rem;
        text-decoration: none;
        transition: all 0.2s;
    }
    .pricing-btn-primary {
        background: linear-gradient(135deg, #22c55e, #16a34a);
        color: white;
        box-shadow: 0 4px 16px rgba(34, 197, 94, 0.35);
    }
    .pricing-btn-primary:hover {
        background: linear-gradient(135deg, #16a34a, #15803d);
        transform: translateY(-2px);
        color: white;
    }
    .pricing-btn-outline {
        border: 1.5px solid #0f172a;
        color: #0f172a;
        background: transparent;
    }
    .pricing-btn-outline:hover {
        background: #0f172a;
        color: white;
        transform: translateY(-2px);
    }

    /* ── Notice Card ── */
    .pricing-notice-card {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        border-radius: 16px;
        padding: 2rem;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }
    .pricing-notice-icon {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        background: rgba(34, 197, 94, 0.15);
        color: #4ade80;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        flex-shrink: 0;
    }

    /* ── FAQ ── */
    .pricing-faq-bg {
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
    }
    .pricing-tag {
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
    .pricing-sec-title {
        font-size: 2.15rem;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        line-height: 1.25;
        margin-bottom: 0.75rem;
    }
    .pricing-sec-sub {
        font-size: 1.05rem;
        color: #64748b;
        max-width: 580px;
    }
    .pricing-accordion {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    .pricing-faq-item {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        transition: border-color 0.2s;
    }
    .pricing-faq-item.active {
        border-color: #22c55e;
    }
    .pricing-faq-btn {
        width: 100%;
        text-align: left;
        background: none;
        border: none;
        padding: 1.35rem 1.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        font-size: 1.05rem;
        font-weight: 700;
        color: #0f172a;
        cursor: pointer;
        font-family: 'Outfit', sans-serif;
    }
    .pricing-faq-btn:hover {
        color: #16a34a;
    }
    .pricing-faq-arrow {
        font-size: 0.85rem;
        color: #94a3b8;
        transition: transform 0.25s;
        flex-shrink: 0;
    }
    .pricing-faq-item.active .pricing-faq-arrow {
        transform: rotate(180deg);
        color: #22c55e;
    }
    .pricing-faq-answer {
        display: none;
        padding: 0 1.5rem 1.35rem;
        color: #475569;
        font-size: 0.98rem;
        line-height: 1.7;
    }
    .pricing-faq-item.active .pricing-faq-answer {
        display: block;
    }

    /* ── CTA Strip ── */
    .pricing-cta-section {
        background: linear-gradient(135deg, #0f172a 0%, #111827 100%);
        color: white;
        padding: 5rem 1rem;
    }
    .pricing-cta-title {
        font-size: 2.25rem;
        font-weight: 900;
        letter-spacing: -0.02em;
        margin-bottom: 0.75rem;
    }
    .pricing-cta-sub {
        font-size: 1.1rem;
        color: rgba(255, 255, 255, 0.75);
        max-width: 580px;
    }

    @media (max-width: 991px) {
        .pricing-hero-title { font-size: 2.2rem; }
    }
    @media (max-width: 576px) {
        .pricing-hero-title { font-size: 1.85rem; }
        .pricing-card { padding: 2rem 1.5rem; }
    }
</style>
@endpush

@push('scripts')
<script>
    function togglePricingFaq(btn) {
        var item = btn.closest('.pricing-faq-item');
        var wasActive = item.classList.contains('active');
        document.querySelectorAll('.pricing-faq-item').forEach(function(el) {
            el.classList.remove('active');
        });
        if (!wasActive) {
            item.classList.add('active');
        }
    }
</script>
@endpush
