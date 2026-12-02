<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="CashFlow Circle - Save Together, Grow Together. Join a circle of trusted members and watch your savings grow.">
    <meta name="theme-color" content="#2563eb">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="CashFlow Circle">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    @auth
    <meta name="vapid-public-key" content="{{ config('services.vapid.public_key') }}">
    @endauth
    <title>@yield('title', 'CashFlow Circle')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
    @auth
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
    <div class="sidebar" id="sidebar">
        <div class="brand d-flex justify-content-between align-items-center">
            <span><i class="fas fa-coins"></i> CashFlow</span>
            <button class="hamburger d-md-none" onclick="closeSidebar()" style="color: var(--text-muted); font-size: 1rem;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        @if(!auth()->user()->isAdmin())
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="fas fa-home"></i> Home (My Ajo)
        </a>
        <a href="{{ route('wallet.index') }}" class="{{ request()->routeIs('wallet.*') ? 'active' : '' }}">
            <i class="fas fa-wallet"></i> My Wallet &amp; Bank
        </a>
        <a href="{{ route('circles.index') }}" class="{{ request()->routeIs('circles.*') ? 'active' : '' }}">
            <i class="fas fa-users"></i> Join an Ajo Circle
        </a>
        <a href="{{ route('rules') }}" class="{{ request()->routeIs('rules') ? 'active' : '' }}">
            <i class="fas fa-book-open"></i> How Ajo Works
        </a>
        <a href="{{ $supportWhatsappUrl }}" target="_blank" style="color: #25D366; font-weight: 600;">
            <i class="fab fa-whatsapp"></i> Chat on WhatsApp
        </a>
        @else
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="fas fa-home"></i> Dashboard
        </a>
        <a href="{{ route('wallet.index') }}" class="{{ request()->routeIs('wallet.*') && !request()->routeIs('wallet.bank-accounts*') ? 'active' : '' }}">
            <i class="fas fa-wallet"></i> My Wallet
        </a>
        <a href="{{ route('wallet.bank-accounts') }}" class="{{ request()->routeIs('wallet.bank-accounts*') ? 'active' : '' }}">
            <i class="fas fa-university"></i> Bank Account
        </a>
        <a href="{{ route('circles.my') }}" class="{{ request()->routeIs('circles.my') ? 'active' : '' }}">
            <i class="fas fa-users"></i> My Circles
        </a>
        <a href="{{ route('circles.index') }}" class="{{ request()->routeIs('circles.index') ? 'active' : '' }}">
            <i class="fas fa-search"></i> Find a Circle
        </a>
        <a href="{{ route('contributions.index') }}" class="{{ request()->routeIs('contributions.*') ? 'active' : '' }}">
            <i class="fas fa-history"></i> My Payments
        </a>
        <a href="{{ route('contributions.upcoming') }}" class="{{ request()->routeIs('contributions.upcoming') ? 'active' : '' }}">
            <i class="fas fa-clock"></i> When I Pay Next
        </a>

        <div class="sidebar-divider"></div>
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <i class="fas fa-cog"></i> Admin Panel
        </a>
        <a href="{{ route('admin.circles.index') }}" class="{{ request()->routeIs('admin.circles.*') ? 'active' : '' }}">
            <i class="fas fa-circle"></i> Manage Circles
        </a>
        <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
            <i class="fas fa-users-cog"></i> Manage Users
        </a>
        <a href="{{ route('admin.funding-requests.index') }}" class="{{ request()->routeIs('admin.funding-requests.*') ? 'active' : '' }}">
            <i class="fas fa-hand-holding-usd"></i> Funding Requests
            @php $pendingFunding = \App\Models\FundingRequest::where('status', 'pending')->count(); @endphp
            @if($pendingFunding > 0)
                <span class="position-absolute translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">
                    {{ $pendingFunding > 9 ? '9+' : $pendingFunding }}
                </span>
            @endif
        </a>
        <a href="{{ route('admin.withdrawal-requests.index') }}" class="{{ request()->routeIs('admin.withdrawal-requests.*') ? 'active' : '' }}">
            <i class="fas fa-money-bill-transfer"></i> Withdrawals
            @php $pendingWithdrawals = \App\Models\WithdrawalRequest::whereIn('status', ['pending', 'approved'])->count(); @endphp
            @if($pendingWithdrawals > 0)
                <span class="position-absolute translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">
                    {{ $pendingWithdrawals > 9 ? '9+' : $pendingWithdrawals }}
                </span>
            @endif
        </a>
        <a href="{{ route('admin.payment-accounts.index') }}" class="{{ request()->routeIs('admin.payment-accounts.*') ? 'active' : '' }}">
            <i class="fas fa-university"></i> Payment Accounts
        </a>
        <a href="{{ route('admin.circles.create') }}" class="{{ request()->routeIs('admin.circles.create') ? 'active' : '' }}">
            <i class="fas fa-plus-circle"></i> Create Circle
        </a>
        <a href="{{ route('admin.activities') }}" class="{{ request()->routeIs('admin.activities') ? 'active' : '' }}">
            <i class="fas fa-history"></i> Activity Log
        </a>
        <a href="{{ route('admin.tickets') }}" class="{{ request()->routeIs('admin.tickets*') ? 'active' : '' }}">
            <i class="fas fa-ticket-alt"></i> Support Tickets
        </a>
        <a href="{{ route('admin.content.index') }}" class="{{ request()->routeIs('admin.content.*') ? 'active' : '' }}">
            <i class="fas fa-edit"></i> Content
        </a>
        <a href="{{ route('admin.settings') }}" class="{{ request()->routeIs('admin.settings*') ? 'active' : '' }}">
            <i class="fas fa-sliders-h"></i> Settings
        </a>
        @endif

        <div class="sidebar-divider"></div>
        <a href="{{ route('profile.show') }}"><i class="fas fa-user"></i> Profile</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="sidebar-logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </button>
        </form>
    </div>
    @endauth

    <div class="main-content @auth has-sidebar @endauth mobile-safe-bottom">
        @auth
        <div class="topbar">
            <div class="d-flex align-items-center gap-2">
                <button class="hamburger" onclick="openSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <strong class="d-none d-sm-inline">Welcome, {{ auth()->user()->name }}</strong>
                <strong class="d-sm-none">Hi, {{ explode(' ', auth()->user()->name)[0] }}</strong>
            </div>
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('notifications.index') }}" class="btn btn-outline-secondary btn-sm position-relative">
                    <i class="fas fa-bell"></i>
                    @php $unreadCount = auth()->user()->unreadNotifications->count(); @endphp
                    @if($unreadCount > 0)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                            {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                        </span>
                    @endif
                </a>
                <a href="{{ route('profile.show') }}" class="text-decoration-none">
                    @if(auth()->user()->getAvatarUrl())
                        <img src="{{ auth()->user()->getAvatarUrl() }}" alt="Profile" class="rounded-circle" style="width: 32px; height: 32px; object-fit: cover;">
                    @else
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center avatar-circle">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                    @endif
                </a>
                <a href="{{ route('wallet.fund') }}" class="btn btn-success btn-sm">
                    <i class="fas fa-plus"></i> <span class="btn-label">Add Money</span>
                </a>
            </div>
        </div>
        @endauth

        <div class="page-enter">
            @yield('content')
        </div>
    </div>

    <div class="toast-container" id="toastContainer"></div>

    @if(session('success'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            window.showToast('success', '{{ addslashes(session("success")) }}');
        });
    </script>
    @endif

    @if(session('error'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            window.showToast('error', '{{ addslashes(session("error")) }}');
        });
    </script>
    @endif

    @auth
    <div id="pwa-install-banner" class="floating-banner d-none">
        <div class="floating-banner-body">
            <div class="floating-banner-icon"><i class="fas fa-download"></i></div>
            <div class="floating-banner-text">
                <strong>Add CashFlow to Home Screen</strong>
                <small>Get the full app experience with push notifications</small>
            </div>
            <button onclick="installPwaApp()" class="btn btn-primary btn-sm">Install</button>
            <button onclick="dismissInstallBanner()" class="floating-banner-close">&times;</button>
        </div>
    </div>

    @if(auth()->user()->role === 'member')
    <div id="push-prompt" class="floating-banner d-none">
        <div class="floating-banner-body">
            <div class="floating-banner-icon"><i class="fas fa-bell"></i></div>
            <div class="floating-banner-text">
                <strong>Enable Notifications</strong>
                <small>Get alerts when your payment is due or payout arrives</small>
            </div>
            <button onclick="promptPushPermission()" class="btn btn-primary btn-sm">Enable</button>
            <button onclick="document.getElementById('push-prompt').classList.add('d-none');localStorage.setItem('cf_push_dismissed','1');" class="floating-banner-close">&times;</button>
        </div>
    </div>
    @endif
    @endauth

    <button class="scroll-top-btn" id="scrollTopBtn" onclick="window.scrollTo({top:0,behavior:'smooth'})">
        <i class="fas fa-chevron-up"></i>
    </button>

    @auth
    @if(!auth()->user()->isAdmin())
    <nav class="bottom-nav d-lg-none">
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="fas fa-home"></i>
            <span>My Ajo</span>
        </a>
        <a href="{{ route('wallet.index') }}" class="{{ request()->routeIs('wallet.*') ? 'active' : '' }}">
            <i class="fas fa-wallet"></i>
            <span>Wallet</span>
        </a>
        <a href="{{ route('circles.index') }}" class="{{ request()->routeIs('circles.*') ? 'active' : '' }}">
            <i class="fas fa-users"></i>
            <span>Join Ajo</span>
        </a>
        <a href="{{ $supportWhatsappUrl }}" target="_blank" style="color: #25D366;">
            <i class="fab fa-whatsapp"></i>
            <span>Help</span>
        </a>
    </nav>

    <a href="{{ $supportWhatsappUrl }}" target="_blank" class="floating-whatsapp-btn" title="Need help? Chat on WhatsApp">
        <i class="fab fa-whatsapp"></i>
        <span class="d-none d-md-inline ms-1">Need Help?</span>
    </a>
    @endif
    @endauth

    <script>
        function openSidebar() {
            document.getElementById('sidebar').classList.add('open');
            document.getElementById('sidebarOverlay').classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        function closeSidebar() {
            document.getElementById('sidebar').classList.remove('open');
            document.getElementById('sidebarOverlay').classList.remove('active');
            document.body.style.overflow = '';
        }
        function initCountdowns() {
            document.querySelectorAll('.countdown-display').forEach(function(el) {
                var due = new Date(el.dataset.due).getTime();
                var now = Date.now();
                var diff = due - now;

                el.classList.add('countdown-ready');

                if (diff <= 0) {
                    renderElapsed(el);
                    return;
                }

                var days = Math.floor(diff / 86400000);
                var hours = Math.floor((diff % 86400000) / 3600000);
                var mins = Math.floor((diff % 3600000) / 60000);
                var secs = Math.floor((diff % 60000) / 1000);

                var parts = [];
                if (days > 0) parts.push(days + 'd');
                if (hours > 0 || days > 0) parts.push(hours + 'h');
                parts.push(mins + 'm');
                parts.push(secs + 's');

                el.textContent = parts.join(' ');
            });
        }
        function tickCountdowns() {
            document.querySelectorAll('.countdown-display.countdown-ready').forEach(function(el) {
                var due = new Date(el.dataset.due).getTime();
                var now = Date.now();
                var diff = due - now;

                if (diff <= 0) {
                    renderElapsed(el);
                    return;
                }

                var days = Math.floor(diff / 86400000);
                var hours = Math.floor((diff % 86400000) / 3600000);
                var mins = Math.floor((diff % 3600000) / 60000);
                var secs = Math.floor((diff % 60000) / 1000);

                var parts = [];
                if (days > 0) parts.push(days + 'd');
                if (hours > 0 || days > 0) parts.push(hours + 'h');
                parts.push(mins + 'm');
                parts.push(secs + 's');

                el.textContent = parts.join(' ');
            });
        }
        function renderElapsed(el) {
            if (el.dataset.kind === 'start') {
                el.innerHTML = '<span class="text-success fw-bold">Running</span>';
            } else {
                el.innerHTML = '<span class="text-danger fw-bold">Overdue</span>';
                var card = el.closest('.card');
                if (card) card.classList.add('border-danger');
            }
        }

        var scrollTopBtn = document.getElementById('scrollTopBtn');
        if (scrollTopBtn) {
            window.addEventListener('scroll', function() {
                if (window.scrollY > 300) {
                    scrollTopBtn.classList.add('visible');
                } else {
                    scrollTopBtn.classList.remove('visible');
                }
            }, { passive: true });
        }

        document.addEventListener('DOMContentLoaded', function() {
            initCountdowns();
            setInterval(tickCountdowns, 1000);
        });
    </script>
    @auth
    <script>
        (function () {
            var POLL_MS = 45000;
            var alarmCtx = null;
            var lastAlertId = localStorage.getItem('cf_last_alert_id') || null;
            var firstRun = true;

            function getAudioContext() {
                if (!alarmCtx) {
                    var Ctx = window.AudioContext || window.webkitAudioContext;
                    if (!Ctx) return null;
                    alarmCtx = new Ctx();
                }
                return alarmCtx;
            }

            ['click', 'touchstart', 'keydown'].forEach(function (ev) {
                document.addEventListener(ev, function () {
                    var ctx = getAudioContext();
                    if (ctx && ctx.state === 'suspended') ctx.resume();
                }, { passive: true });
            });

            function beep() {
                var ctx = getAudioContext();
                if (!ctx) return;
                if (ctx.state === 'suspended') ctx.resume();
                try {
                    var now = ctx.currentTime;
                    [0, 0.4, 0.8].forEach(function (offset, index) {
                        var osc = ctx.createOscillator();
                        var gain = ctx.createGain();
                        osc.type = 'square';
                        osc.frequency.value = index % 2 === 0 ? 880 : 660;
                        gain.gain.setValueAtTime(0.0001, now + offset);
                        gain.gain.exponentialRampToValueAtTime(0.3, now + offset + 0.02);
                        gain.gain.exponentialRampToValueAtTime(0.0001, now + offset + 0.28);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(now + offset);
                        osc.stop(now + offset + 0.3);
                    });
                } catch (e) {}
            }

            function updateBadge(count) {
                var anchor = document.querySelector('.topbar a[href*="notifications"]');
                if (!anchor) return;
                var badge = anchor.querySelector('.badge');
                if (count > 0) {
                    if (!badge) {
                        badge = document.createElement('span');
                        badge.className = 'position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger';
                        badge.style.fontSize = '0.65rem';
                        anchor.appendChild(badge);
                    }
                    badge.textContent = count > 9 ? '9+' : count;
                } else if (badge) {
                    badge.remove();
                }
            }

            function showNotification(message) {
                if (!('Notification' in window)) return;
                if (Notification.permission === 'granted') {
                    try {
                        new Notification('CashFlow Circle', { body: message, icon: '/favicon.ico' });
                    } catch (e) {}
                } else if (Notification.permission === 'default') {
                    Notification.requestPermission();
                }
            }

            function check() {
                fetch('/notifications/unread', {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                })
                .then(function (res) { return res.ok ? res.json() : null; })
                .then(function (data) {
                    if (!data) return;
                    updateBadge(data.count || 0);
                    if (!data.alert) {
                        localStorage.setItem('cf_last_alert_id', '');
                        return;
                    }
                    if (data.alert.id === lastAlertId) return;
                    lastAlertId = data.alert.id;
                    localStorage.setItem('cf_last_alert_id', data.alert.id);
                    if (firstRun) return;
                    beep();
                    showNotification(data.alert.message || 'You have a payment alert.');
                })
                .finally(function () { firstRun = false; });
            }

            document.addEventListener('DOMContentLoaded', function () {
                setTimeout(check, 1500);
                setInterval(check, POLL_MS);
            });
        })();
    </script>
    @endauth
    @auth
    @if(auth()->user()->role === 'member')
    <script>
        (function () {
            if (!('serviceWorker' in navigator) || !('PushManager' in window)) return;
            if (localStorage.getItem('cf_push_dismissed')) return;

            navigator.serviceWorker.ready.then(function (reg) {
                return reg.pushManager.getSubscription();
            }).then(function (sub) {
                if (!sub) {
                    document.getElementById('push-prompt')?.classList.remove('d-none');
                }
            });
        })();
    </script>
    @endif
    @endauth
    @stack('scripts')
</body>
</html>
