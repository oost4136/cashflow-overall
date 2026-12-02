<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="CashFlow Circle — Nigeria's smartest Ajo platform. Save together, collect the full pot when it's your turn. Trusted by market traders and families across Nigeria.">
    <meta name="theme-color" content="#0f172a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="CashFlow Circle">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <title>@yield('title', 'CashFlow Circle')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    <style>
        /* ── Public Site Global Overrides ── */
        body { font-family: 'Outfit', sans-serif; }

        /* ── Navbar ── */
        .pub-navbar {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255,255,255,0.07);
            padding: 0;
            transition: box-shadow 0.3s;
        }
        .pub-navbar.scrolled { box-shadow: 0 4px 32px rgba(0,0,0,0.35); }
        .pub-navbar-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 0;
        }
        .pub-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            font-size: 1.25rem;
            font-weight: 800;
            color: #ffffff;
            letter-spacing: -0.02em;
        }
        .pub-brand-icon {
            width: 36px; height: 36px;
            background: linear-gradient(135deg, #22c55e, #16a34a);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1rem; color: white;
        }
        .pub-nav-links {
            display: flex;
            align-items: center;
            gap: 2rem;
            list-style: none;
            margin: 0; padding: 0;
        }
        .pub-nav-links a {
            color: rgba(255,255,255,0.75);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: color 0.2s;
        }
        .pub-nav-links a:hover { color: #22c55e; }
        .pub-nav-cta {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .pub-btn-outline {
            color: rgba(255,255,255,0.85);
            border: 1px solid rgba(255,255,255,0.25);
            background: transparent;
            padding: 8px 20px;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
            font-family: 'Outfit', sans-serif;
        }
        .pub-btn-outline:hover {
            background: rgba(255,255,255,0.1);
            color: white;
            border-color: rgba(255,255,255,0.4);
        }
        .pub-btn-green {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: white;
            padding: 8px 22px;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.2s;
            box-shadow: 0 2px 12px rgba(34,197,94,0.35);
        }
        .pub-btn-green:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 20px rgba(34,197,94,0.45);
            color: white;
        }

        /* ── Mobile hamburger ── */
        .pub-hamburger {
            display: none;
            flex-direction: column;
            gap: 5px;
            background: none;
            border: none;
            cursor: pointer;
            padding: 4px;
        }
        .pub-hamburger span {
            display: block;
            width: 24px; height: 2px;
            background: #fff;
            border-radius: 2px;
            transition: all 0.3s;
        }
        .pub-hamburger.open span:nth-child(1) { transform: translateY(7px) rotate(45deg); }
        .pub-hamburger.open span:nth-child(2) { opacity: 0; transform: scaleX(0); }
        .pub-hamburger.open span:nth-child(3) { transform: translateY(-7px) rotate(-45deg); }

        /* ── Mobile menu overlay ── */
        .pub-mobile-menu {
            position: fixed;
            inset: 0;
            z-index: 999;
            background: rgba(15, 23, 42, 0.98);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2rem;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s;
        }
        .pub-mobile-menu.open { opacity: 1; pointer-events: all; }
        .pub-mobile-menu a {
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
            text-decoration: none;
            transition: color 0.2s;
        }
        .pub-mobile-menu a:hover { color: #22c55e; }
        .pub-mobile-menu-cta {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            align-items: center;
            margin-top: 1rem;
        }
        .pub-mobile-menu-cta a { font-size: 1.1rem !important; }
        .pub-mobile-menu-cta .pub-btn-green { padding: 14px 40px; font-size: 1rem; }

        @media (max-width: 768px) {
            .pub-nav-links, .pub-nav-cta { display: none; }
            .pub-hamburger { display: flex; }
        }

        /* ── Footer dark ── */
        .pub-footer {
            background: #0a0f1e;
            color: rgba(255,255,255,0.65);
            padding: 4rem 0 2rem;
            margin-top: 0;
        }
        .pub-footer-brand {
            font-size: 1.2rem;
            font-weight: 800;
            color: white;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 0.75rem;
        }
        .pub-footer-brand-icon {
            width: 32px; height: 32px;
            background: linear-gradient(135deg, #22c55e, #16a34a);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.85rem; color: white;
        }
        .pub-footer h6 {
            color: white;
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-bottom: 1rem;
        }
        .pub-footer a {
            display: block;
            color: rgba(255,255,255,0.55);
            text-decoration: none;
            font-size: 0.875rem;
            margin-bottom: 0.6rem;
            transition: color 0.2s;
        }
        .pub-footer a:hover { color: #22c55e; }
        .pub-footer-divider {
            border-color: rgba(255,255,255,0.08);
            margin: 2.5rem 0 1.5rem;
        }
        .pub-footer-bottom {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            font-size: 0.8rem;
        }
        .pub-footer-trust {
            display: flex;
            align-items: center;
            gap: 1.25rem;
        }
        .pub-footer-trust span {
            display: flex;
            align-items: center;
            gap: 6px;
            color: rgba(255,255,255,0.45);
            font-size: 0.78rem;
        }
        .pub-footer-trust i { color: #22c55e; }
        .pub-wa-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #25D366;
            color: white !important;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.9rem;
            text-decoration: none;
            transition: all 0.2s;
        }
        .pub-wa-btn:hover { background: #1ebe5c; transform: translateY(-1px); color: white !important; }
    </style>
</head>
<body>

    {{-- Mobile Menu Overlay --}}
    <div class="pub-mobile-menu" id="pubMobileMenu">
        <a href="{{ route('home') }}#how-it-works" onclick="closeMobileMenu()">How It Works</a>
        <a href="{{ route('about') }}" onclick="closeMobileMenu()">About Us</a>
        <a href="{{ route('pricing') }}" onclick="closeMobileMenu()">Pricing</a>
        <a href="{{ route('support') }}" onclick="closeMobileMenu()">Support</a>
        <div class="pub-mobile-menu-cta">
            @auth
                <a href="{{ route('dashboard') }}" class="pub-btn-green" onclick="closeMobileMenu()">Go to Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="pub-btn-outline" onclick="closeMobileMenu()" style="font-size:1.1rem;">Sign In</a>
                <a href="{{ route('register') }}" class="pub-btn-green" onclick="closeMobileMenu()">Start Saving Free →</a>
            @endauth
        </div>
    </div>

    {{-- Navbar --}}
    <nav class="pub-navbar" id="pubNavbar">
        <div class="container">
            <div class="pub-navbar-inner">
                <a href="{{ route('home') }}" class="pub-brand">
                    <div class="pub-brand-icon"><i class="fas fa-coins"></i></div>
                    CashFlow Circle
                </a>
                <ul class="pub-nav-links">
                    <li><a href="{{ route('home') }}#how-it-works">How It Works</a></li>
                    <li><a href="{{ route('about') }}">About</a></li>
                    <li><a href="{{ route('pricing') }}">Pricing</a></li>
                    <li><a href="{{ route('support') }}">Support</a></li>
                </ul>
                <div class="pub-nav-cta">
                    @auth
                        <a href="{{ route('dashboard') }}" class="pub-btn-green">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="pub-btn-outline">Sign In</a>
                        <a href="{{ route('register') }}" class="pub-btn-green">Get Started</a>
                    @endauth
                </div>
                <button class="pub-hamburger" id="pubHamburger" onclick="toggleMobileMenu()" aria-label="Menu">
                    <span></span><span></span><span></span>
                </button>
            </div>
        </div>
    </nav>

    <main>
        @if (session('success'))
            <div class="container mt-3">
                <div class="alert alert-success mb-0"><i class="fas fa-check-circle me-2"></i>{{ session('success') }}</div>
            </div>
        @endif
        @yield('content')
    </main>

    @include('partials.public-footer')

    <script>
        function toggleMobileMenu() {
            var menu = document.getElementById('pubMobileMenu');
            var btn = document.getElementById('pubHamburger');
            menu.classList.toggle('open');
            btn.classList.toggle('open');
            document.body.style.overflow = menu.classList.contains('open') ? 'hidden' : '';
        }
        function closeMobileMenu() {
            document.getElementById('pubMobileMenu').classList.remove('open');
            document.getElementById('pubHamburger').classList.remove('open');
            document.body.style.overflow = '';
        }
        window.addEventListener('scroll', function() {
            var nav = document.getElementById('pubNavbar');
            if (nav) nav.classList.toggle('scrolled', window.scrollY > 20);
        });
    </script>
    @stack('scripts')
</body>
</html>
