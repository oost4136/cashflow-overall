<footer class="pub-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-12">
                <div class="pub-footer-brand">
                    <div class="pub-footer-brand-icon"><i class="fas fa-coins"></i></div>
                    CashFlow Circle
                </div>
                <p style="font-size:0.875rem; line-height:1.7; color: rgba(255,255,255,0.5); max-width: 280px;">
                    Nigeria's trusted digital Ajo platform. Save together, collect the full pot when it's your turn. Simple, safe, and always on time.
                </p>
                @php
                    $footerWa = $supportWhatsappUrl ?? 'https://wa.me/2348000000000';
                @endphp
                <a href="{{ $footerWa }}" target="_blank" class="pub-wa-btn mt-3 d-inline-flex">
                    <i class="fab fa-whatsapp"></i> Chat with Us on WhatsApp
                </a>
            </div>
            <div class="col-6 col-md-3 col-lg-2 offset-lg-1">
                <h6>Product</h6>
                <a href="{{ route('tour.index') }}">App Tour</a>
                <a href="{{ route('home') }}#features">Features</a>
                <a href="{{ route('home') }}#how-it-works">How It Works</a>
                <a href="{{ route('pricing') }}">Pricing</a>
                <a href="{{ route('circles.index') }}">Browse Circles</a>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <h6>Company</h6>
                <a href="{{ route('about') }}">About Us</a>
                <a href="{{ route('contact') }}">Contact</a>
                <a href="{{ route('support') }}">Support & FAQ</a>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <h6>Legal</h6>
                <a href="{{ route('privacy') }}">Privacy Policy</a>
                <a href="{{ route('terms') }}">Terms of Service</a>
                <a href="{{ route('rules') }}">Circle Rules</a>
            </div>
        </div>

        <hr class="pub-footer-divider">

        <div class="pub-footer-bottom">
            <div style="font-size:0.8rem; color: rgba(255,255,255,0.35);">
                &copy; {{ date('Y') }} CashFlow Circle. All rights reserved. Nigerian-owned &amp; operated.
            </div>
            <div class="pub-footer-trust">
                <span><i class="fas fa-shield-alt"></i> SSL Secured</span>
                <span><i class="fas fa-flag"></i> Nigerian-Owned</span>
                <span><i class="fas fa-lock"></i> Funds Protected</span>
            </div>
        </div>
    </div>
</footer>
