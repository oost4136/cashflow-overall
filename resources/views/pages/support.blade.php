@extends('layouts.public')

@section('title', 'Help & Support — CashFlow Circle')

@section('content')

{{-- ═══════════════════════════════════════════════════════
     SUPPORT HERO
═══════════════════════════════════════════════════════ --}}
<section class="support-hero">
    <div class="support-hero-bg-dots"></div>
    <div class="container text-center position-relative" style="z-index: 2;">
        <div class="support-badge mb-3">
            <i class="fas fa-life-ring me-2"></i> Help Center &amp; FAQs
        </div>
        <h1 class="support-hero-title">
            How Can We Help You Today?
        </h1>
        <p class="support-hero-sub mx-auto">
            Find quick answers to common questions about Ajo circles, funding your wallet, collection schedules, and escrow safety.
        </p>

        {{-- WhatsApp Quick Banner --}}
        @php
            $supportWa = $supportWhatsappUrl ?? 'https://wa.me/2348000000000';
        @endphp
        <div class="support-wa-banner mt-4 mx-auto">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3 text-start">
                    <div class="support-wa-icon"><i class="fab fa-whatsapp"></i></div>
                    <div>
                        <div class="fw-bold text-white">Need immediate human help?</div>
                        <div style="font-size: 0.85rem; color: rgba(255,255,255,0.75);">Chat with our Lagos support desk directly on WhatsApp.</div>
                    </div>
                </div>
                <a href="{{ $supportWa }}" target="_blank" class="pub-wa-btn" style="padding: 9px 20px; font-size: 0.9rem;">
                    <i class="fab fa-whatsapp"></i> Open Chat
                </a>
            </div>
        </div>

        @auth
            <div class="mt-3">
                <a href="{{ route('support.tickets') }}" class="support-tickets-link">
                    <i class="fas fa-ticket-alt me-1"></i> View My Existing Support Tickets &rarr;
                </a>
            </div>
        @endauth
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     FAQ SECTION (10+ QUESTIONS)
═══════════════════════════════════════════════════════ --}}
<section class="support-section">
    <div class="container">
        <div class="text-center mb-5">
            <div class="support-tag mx-auto">Common Answers</div>
            <h2 class="support-sec-title">Frequently Asked Questions</h2>
            <p class="support-sec-sub mx-auto">Clear, honest answers in plain language. No financial grammar.</p>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="support-accordion" id="supportAccordion">

                    {{-- FAQ 1 --}}
                    <div class="support-faq-card active">
                        <button class="support-faq-btn" onclick="toggleSupportFaq(this)">
                            <span class="d-flex align-items-center gap-3">
                                <span class="support-q-num">01</span>
                                <span>What exactly is CashFlow Circle, and how does it work?</span>
                            </span>
                            <i class="fas fa-chevron-down support-faq-arrow"></i>
                        </button>
                        <div class="support-faq-answer">
                            <p>
                                CashFlow Circle is the digital version of traditional Nigerian community savings — known as <strong>Ajo</strong> in Yoruba, <strong>Esusu</strong> in Igbo, and <strong>Adashe</strong> in Hausa.
                            </p>
                            <p>
                                A group of members form or join a circle with a set contribution amount (e.g., ₦5,000 every week for 10 weeks). Every week, all members drop their ₦5,000. One member collects the total pot (₦50,000). The next week, another member collects, until every single member has taken their turn.
                            </p>
                        </div>
                    </div>

                    {{-- FAQ 2 --}}
                    <div class="support-faq-card">
                        <button class="support-faq-btn" onclick="toggleSupportFaq(this)">
                            <span class="d-flex align-items-center gap-3">
                                <span class="support-q-num">02</span>
                                <span>How do I put money in my CashFlow wallet?</span>
                            </span>
                            <i class="fas fa-chevron-down support-faq-arrow"></i>
                        </button>
                        <div class="support-faq-answer">
                            <p>
                                When you create your account, you are automatically assigned a personal <strong>Kuda Virtual Bank Account</strong> in your name.
                            </p>
                            <p class="mb-0">
                                Simply open your bank mobile app (OPay, PalmPay, GTBank, Access, Zenith, etc.) and transfer money to that account number. Your CashFlow wallet is credited automatically in seconds! You can also do a direct bank transfer to our company account and send the confirmation receipt on WhatsApp.
                            </p>
                        </div>
                    </div>

                    {{-- FAQ 3 --}}
                    <div class="support-faq-card">
                        <button class="support-faq-btn" onclick="toggleSupportFaq(this)">
                            <span class="d-flex align-items-center gap-3">
                                <span class="support-q-num">03</span>
                                <span>What if a member fails to pay when their drop is due?</span>
                            </span>
                            <i class="fas fa-chevron-down support-faq-arrow"></i>
                        </button>
                        <div class="support-faq-answer">
                            <p>
                                Our automated system sends friendly reminders via SMS, WhatsApp, and email before and on the payment date.
                            </p>
                            <p class="mb-0">
                                If a member misses the cycle deadline, the circle's predefined penalty is applied to their account. If a defaulter cannot complete their drop, our emergency reserve or circle admin replaces the hand so that the collecting member still receives their full lump sum on time.
                            </p>
                        </div>
                    </div>

                    {{-- FAQ 4 --}}
                    <div class="support-faq-card">
                        <button class="support-faq-btn" onclick="toggleSupportFaq(this)">
                            <span class="d-flex align-items-center gap-3">
                                <span class="support-q-num">04</span>
                                <span>Can I take more than one Hand (Slot) in the same circle?</span>
                            </span>
                            <i class="fas fa-chevron-down support-faq-arrow"></i>
                        </button>
                        <div class="support-faq-answer">
                            <p class="mb-0">
                                <strong>Yes!</strong> If your cash flow permits, you can hold 2 or more "Hands" in a single circle. For example, in a ₦10,000/week circle, holding 2 hands means you drop ₦20,000 every week and you will collect two separate full pots during the rotation.
                            </p>
                        </div>
                    </div>

                    {{-- FAQ 5 --}}
                    <div class="support-faq-card">
                        <button class="support-faq-btn" onclick="toggleSupportFaq(this)">
                            <span class="d-flex align-items-center gap-3">
                                <span class="support-q-num">05</span>
                                <span>When will I collect my lump sum payout?</span>
                            </span>
                            <i class="fas fa-chevron-down support-faq-arrow"></i>
                        </button>
                        <div class="support-faq-answer">
                            <p class="mb-0">
                                When you join a circle, you choose or are assigned a position number (e.g. Turn #3). On your dashboard and on the circle's "Digital Ajo Card", you will see a live countdown showing exactly how many rounds are left before your collection. Once your round arrives, the funds land instantly in your available wallet!
                            </p>
                        </div>
                    </div>

                    {{-- FAQ 6 --}}
                    <div class="support-faq-card">
                        <button class="support-faq-btn" onclick="toggleSupportFaq(this)">
                            <span class="d-flex align-items-center gap-3">
                                <span class="support-q-num">06</span>
                                <span>How do I withdraw my collection to my real bank account?</span>
                            </span>
                            <i class="fas fa-chevron-down support-faq-arrow"></i>
                        </button>
                        <div class="support-faq-answer">
                            <p class="mb-0">
                                Go to <strong>Wallet &rarr; Cashout / Withdraw</strong>. Enter your bank details (or select your saved bank account), choose your withdrawal amount, and tap confirm. Withdrawals are processed swiftly and sent directly to your Nigerian commercial bank or fintech account.
                            </p>
                        </div>
                    </div>

                    {{-- FAQ 7 --}}
                    <div class="support-faq-card">
                        <button class="support-faq-btn" onclick="toggleSupportFaq(this)">
                            <span class="d-flex align-items-center gap-3">
                                <span class="support-q-num">07</span>
                                <span>Is my money safe? Who holds the funds?</span>
                            </span>
                            <i class="fas fa-chevron-down support-faq-arrow"></i>
                        </button>
                        <div class="support-faq-answer">
                            <p class="mb-0">
                                <strong>Your money is completely safe.</strong> Funds are held in licensed financial institution escrow (Kuda Microfinance Bank / CBN regulated partners). No group leader or member can run away with the money box, and all transactions are cryptographically recorded in tamper-proof ledgers.
                            </p>
                        </div>
                    </div>

                    {{-- FAQ 8 --}}
                    <div class="support-faq-card">
                        <button class="support-faq-btn" onclick="toggleSupportFaq(this)">
                            <span class="d-flex align-items-center gap-3">
                                <span class="support-q-num">08</span>
                                <span>Can I leave a circle before all rounds finish?</span>
                            </span>
                            <i class="fas fa-chevron-down support-faq-arrow"></i>
                        </button>
                        <div class="support-faq-answer">
                            <p class="mb-0">
                                If the circle has not yet started, you can leave freely anytime. Once a circle is active, members who have already collected their payout cannot exit until the cycle completes (to protect remaining members). If you have an emergency before your collection turn, you can request an admin member swap.
                            </p>
                        </div>
                    </div>

                    {{-- FAQ 9 --}}
                    <div class="support-faq-card">
                        <button class="support-faq-btn" onclick="toggleSupportFaq(this)">
                            <span class="d-flex align-items-center gap-3">
                                <span class="support-q-num">09</span>
                                <span>What happens if the internet goes off on my phone?</span>
                            </span>
                            <i class="fas fa-chevron-down support-faq-arrow"></i>
                        </button>
                        <div class="support-faq-answer">
                            <p class="mb-0">
                                CashFlow Circle is built as a lightweight Progressive Web App (PWA). It saves on phone storage and works even on weak 2G/3G networks. When you reconnect, your card and receipts sync automatically.
                            </p>
                        </div>
                    </div>

                    {{-- FAQ 10 --}}
                    <div class="support-faq-card">
                        <button class="support-faq-btn" onclick="toggleSupportFaq(this)">
                            <span class="d-flex align-items-center gap-3">
                                <span class="support-q-num">10</span>
                                <span>How do I create a private circle for my family or market union?</span>
                            </span>
                            <i class="fas fa-chevron-down support-faq-arrow"></i>
                        </button>
                        <div class="support-faq-answer">
                            <p class="mb-0">
                                Circle organizers and verified cooperative leaders can create custom circles with customized cycle frequencies (Daily, Weekly, Biweekly, Monthly, or Custom days). Reach out to our support desk on WhatsApp to get your group onboarded with dedicated community rules.
                            </p>
                        </div>
                    </div>

                    {{-- Extra Dynamic FAQs from Database Settings if configured --}}
                    @if (!empty($faqs))
                        @foreach ($faqs as $idx => $faq)
                            <div class="support-faq-card">
                                <button class="support-faq-btn" onclick="toggleSupportFaq(this)">
                                    <span class="d-flex align-items-center gap-3">
                                        <span class="support-q-num">{{ sprintf('%02d', 11 + $idx) }}</span>
                                        <span>{{ $faq['question'] }}</span>
                                    </span>
                                    <i class="fas fa-chevron-down support-faq-arrow"></i>
                                </button>
                                <div class="support-faq-answer">
                                    <p class="mb-0">{{ $faq['answer'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    @endif

                </div>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     SECONDARY CONTACT / TICKET FORM
═══════════════════════════════════════════════════════ --}}
<section class="support-section support-form-bg">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="support-form-container">
                    <div class="text-center mb-4">
                        <div class="support-tag mx-auto">Still Need Assistance?</div>
                        <h3 class="fw-bold" style="color: #0f172a;">Submit a Support Ticket</h3>
                        <p class="text-muted" style="font-size: 0.95rem;">
                            Leave a detailed inquiry and our technical desk will review it.
                        </p>
                    </div>

                    @if (session('success'))
                        <div class="alert alert-success mb-4" style="border-radius: 10px;">
                            <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('support.submit') }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-bold" style="font-size:0.88rem; color:#334155;">Your Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control support-input"
                                           value="{{ old('name', auth()->user()->name ?? '') }}" placeholder="Enter your full name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-bold" style="font-size:0.88rem; color:#334155;">Email Address</label>
                                    <input type="email" name="email" class="form-control support-input"
                                           value="{{ old('email', auth()->user()->email ?? '') }}" placeholder="you@example.com">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold" style="font-size:0.88rem; color:#334155;">Subject / Topic <span class="text-danger">*</span></label>
                            <select name="subject" class="form-select support-input" required>
                                <option value="">Select subject...</option>
                                <option value="General Inquiry">General Inquiry</option>
                                <option value="Circle Issue">Circle Issue</option>
                                <option value="Payment Problem">Payment Problem</option>
                                <option value="Withdrawal Inquiry">Withdrawal Inquiry</option>
                                <option value="Account Issue">Account Issue</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold" style="font-size:0.88rem; color:#334155;">Message <span class="text-danger">*</span></label>
                            <textarea name="message" class="form-control support-input" rows="4"
                                      placeholder="Describe your question or issue in detail..." required>{{ old('message') }}</textarea>
                        </div>

                        <button type="submit" class="pub-btn-green w-100" style="padding: 13px; font-size: 1rem; border: none;">
                            <i class="fas fa-paper-plane me-2"></i> Submit Support Request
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
    /* ── Support Styles ── */
    .support-hero {
        background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
        color: white;
        padding: 5rem 1rem 4rem;
        position: relative;
        overflow: hidden;
    }
    .support-hero-bg-dots {
        position: absolute;
        inset: 0;
        background-image: radial-gradient(rgba(34, 197, 94, 0.12) 1px, transparent 1px);
        background-size: 24px 24px;
        opacity: 0.7;
    }
    .support-badge {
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
    .support-hero-title {
        font-size: 2.75rem;
        font-weight: 900;
        line-height: 1.2;
        letter-spacing: -0.03em;
        margin-bottom: 1rem;
    }
    .support-hero-sub {
        font-size: 1.15rem;
        color: rgba(255, 255, 255, 0.75);
        max-width: 620px;
        line-height: 1.7;
    }
    .support-wa-banner {
        background: rgba(37, 211, 102, 0.15);
        border: 1px solid rgba(37, 211, 102, 0.35);
        border-radius: 16px;
        padding: 1.25rem 1.75rem;
        max-width: 660px;
    }
    .support-wa-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: #25D366;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        flex-shrink: 0;
    }
    .support-tickets-link {
        display: inline-block;
        color: #4ade80;
        font-size: 0.9rem;
        font-weight: 600;
        text-decoration: none;
    }
    .support-tickets-link:hover {
        text-decoration: underline;
    }

    /* ── Section & Accordion ── */
    .support-section {
        padding: 5rem 0;
    }
    .support-tag {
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
    .support-sec-title {
        font-size: 2.15rem;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        line-height: 1.25;
        margin-bottom: 0.75rem;
    }
    .support-sec-sub {
        font-size: 1.05rem;
        color: #64748b;
        max-width: 580px;
    }

    .support-accordion {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    .support-faq-card {
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .support-faq-card.active {
        border-color: #22c55e;
        box-shadow: 0 4px 16px rgba(34, 197, 94, 0.08);
    }
    .support-faq-btn {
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
    .support-faq-btn:hover {
        color: #16a34a;
    }
    .support-q-num {
        font-size: 0.85rem;
        font-weight: 800;
        color: #16a34a;
        background: rgba(34, 197, 94, 0.1);
        padding: 4px 8px;
        border-radius: 6px;
    }
    .support-faq-arrow {
        font-size: 0.85rem;
        color: #94a3b8;
        transition: transform 0.25s;
        flex-shrink: 0;
    }
    .support-faq-card.active .support-faq-arrow {
        transform: rotate(180deg);
        color: #22c55e;
    }
    .support-faq-answer {
        display: none;
        padding: 0 1.5rem 1.35rem 3.75rem;
        color: #475569;
        font-size: 0.98rem;
        line-height: 1.7;
    }
    .support-faq-card.active .support-faq-answer {
        display: block;
    }

    /* ── Form Container ── */
    .support-form-bg {
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
    }
    .support-form-container {
        background: white;
        border-radius: 20px;
        padding: 3rem 2.5rem;
        border: 1px solid #e2e8f0;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.04);
    }
    .support-input {
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        padding: 11px 16px;
        font-size: 0.95rem;
        font-family: 'Outfit', sans-serif;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .support-input:focus {
        border-color: #22c55e;
        box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.15);
        outline: none;
    }

    @media (max-width: 768px) {
        .support-hero-title { font-size: 2.1rem; }
        .support-faq-answer { padding-left: 1.5rem; }
        .support-form-container { padding: 2rem 1.5rem; }
    }
</style>
@endpush

@push('scripts')
<script>
    function toggleSupportFaq(btn) {
        var card = btn.closest('.support-faq-card');
        var wasActive = card.classList.contains('active');
        document.querySelectorAll('.support-faq-card').forEach(function(el) {
            el.classList.remove('active');
        });
        if (!wasActive) {
            card.classList.add('active');
        }
    }
</script>
@endpush
