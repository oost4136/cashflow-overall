import 'bootstrap/dist/js/bootstrap.bundle.min.js';

/* ── 419 / CSRF Token Hardening ── */

// 1. Global fetch interceptor — catch 419 responses on AJAX calls
const _origFetch = window.fetch;
window.fetch = async function (...args) {
    const response = await _origFetch(...args);
    if (response.status === 419) {
        // Show a non-intrusive banner rather than silently failing
        show419Banner();
        // Return a rejected promise so callers can also handle it
        return Promise.reject(new Error('CSRF token mismatch (419). Please refresh the page.'));
    }
    return response;
};

function show419Banner() {
    if (document.getElementById('csrf-expired-banner')) return; // already showing

    const banner = document.createElement('div');
    banner.id = 'csrf-expired-banner';
    banner.style.cssText = [
        'position:fixed', 'top:0', 'left:0', 'right:0', 'z-index:99999',
        'background:linear-gradient(135deg,#b45309,#92400e)',
        'color:#fff', 'padding:0.85rem 1.5rem',
        'display:flex', 'align-items:center', 'justify-content:space-between',
        'gap:1rem', 'font-family:inherit', 'font-size:0.9rem',
        'box-shadow:0 4px 20px rgba(0,0,0,0.3)',
        'animation:slideDown 0.3s ease-out both',
    ].join(';');

    // Add keyframe once
    if (!document.getElementById('csrf-banner-style')) {
        const s = document.createElement('style');
        s.id = 'csrf-banner-style';
        s.textContent = '@keyframes slideDown{from{transform:translateY(-100%)}to{transform:translateY(0)}}';
        document.head.appendChild(s);
    }

    banner.innerHTML = `
        <span>⏳ Your session token expired. Please refresh to continue.</span>
        <button onclick="window.location.reload()" style="
            background:#fff; color:#92400e; border:none; padding:0.4rem 1rem;
            border-radius:8px; font-weight:600; cursor:pointer; white-space:nowrap;
            font-family:inherit; font-size:0.85rem;
        ">Refresh now</button>
    `;

    document.body.prepend(banner);
}

// 2. Tab-visibility CSRF refresh — when user returns after 30+ min of inactivity,
//    silently fetch a fresh CSRF token from the server and update the meta tag.
(function () {
    let hiddenAt = null;
    const STALE_MS = 30 * 60 * 1000; // 30 minutes

    document.addEventListener('visibilitychange', async () => {
        if (document.hidden) {
            hiddenAt = Date.now();
            return;
        }

        // Tab became visible again
        if (!hiddenAt || (Date.now() - hiddenAt) < STALE_MS) return;
        hiddenAt = null;

        try {
            // Fetch a lightweight endpoint to get a fresh CSRF cookie & token
            const res = await _origFetch('/csrf-refresh', {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (res.ok) {
                const data = await res.json();
                if (data.token) {
                    // Update the meta tag so subsequent forms & fetch calls use fresh token
                    const meta = document.querySelector('meta[name="csrf-token"]');
                    if (meta) meta.setAttribute('content', data.token);
                    console.debug('[CashFlow] CSRF token refreshed after idle.');
                }
            }
        } catch {
            // Silently ignore — worst case user gets a 419 handled by the interceptor above
        }
    });
})();

/* ── Toast Notifications ── */
window.showToast = function (type, message, title) {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const icons = { success: 'fa-check-circle', error: 'fa-times-circle', info: 'fa-info-circle' };
    const defaultTitles = { success: 'Success', error: 'Error', info: 'Info' };

    const el = document.createElement('div');
    el.className = 'toast-item toast-' + type;
    el.innerHTML =
        '<i class="fas ' + (icons[type] || icons.info) + ' toast-icon"></i>' +
        '<div class="toast-body">' +
            '<strong>' + (title || defaultTitles[type] || '') + '</strong>' +
            '<span>' + message + '</span>' +
        '</div>' +
        '<button class="toast-close" onclick="dismissToast(this)">&times;</button>';

    container.appendChild(el);

    setTimeout(function () {
        el.style.animation = 'toastSlideOut 0.3s ease-in forwards';
        setTimeout(function () { el.remove(); }, 300);
    }, 4000);
};

window.dismissToast = function (btn) {
    var el = btn.closest('.toast-item');
    if (el) {
        el.style.animation = 'toastSlideOut 0.3s ease-in forwards';
        setTimeout(function () { el.remove(); }, 300);
    }
};

/* ── Password Toggle ── */
window.togglePassword = function (fieldId, btn) {
    var input = document.getElementById(fieldId);
    if (!input) return;
    var icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
};

/* ── Service Worker ── */
if ('serviceWorker' in navigator) {
    let deferredPrompt;
    let registration;

    window.addEventListener('load', async () => {
        registration = await navigator.serviceWorker.register('/sw.js').catch((error) => {
            console.warn('Service worker registration failed:', error);
        });

        if (!registration) return;

        registration.addEventListener('updatefound', () => {
            const newWorker = registration.installing;
            if (!newWorker) return;

            newWorker.addEventListener('statechange', () => {
                if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                    showToast('info', 'A new version is available.', 'Update Available');
                    const btn = document.createElement('button');
                    btn.textContent = 'Refresh';
                    btn.className = 'btn btn-primary btn-sm mt-2';
                    btn.style.cssText = 'font-size:0.8rem; padding:4px 12px;';
                    btn.onclick = () => newWorker.postMessage({ type: 'SKIP_WAITING' });
                    var lastToast = document.querySelector('#toastContainer .toast-item:last-child .toast-body');
                    if (lastToast) lastToast.appendChild(btn);
                }
            });
        });
    });

    navigator.serviceWorker.addEventListener('controllerchange', () => {
        window.location.reload();
    });

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;

        if (localStorage.getItem('cf_install_dismissed')) return;

        const banner = document.getElementById('pwa-install-banner');
        if (banner) banner.classList.remove('d-none');
    });

    window.installPwaApp = async function () {
        if (!deferredPrompt) return;
        deferredPrompt.prompt();
        const { outcome } = await deferredPrompt.userChoice;
        deferredPrompt = null;
        document.getElementById('pwa-install-banner')?.classList.add('d-none');
        localStorage.setItem('cf_install_dismissed', '1');
    };

    window.dismissInstallBanner = function () {
        document.getElementById('pwa-install-banner')?.classList.add('d-none');
        localStorage.setItem('cf_install_dismissed', '1');
    };

    window.promptPushPermission = async function () {
        if (!('serviceWorker' in navigator) || !('PushManager' in window)) return;
        const sw = await navigator.serviceWorker.ready;
        const existing = await sw.pushManager.getSubscription();
        if (existing) {
            document.getElementById('push-prompt')?.classList.add('d-none');
            return;
        }

        try {
            const permission = await Notification.requestPermission();
            if (permission !== 'granted') return;

            const vapidMeta = document.querySelector('meta[name="vapid-public-key"]');
            if (!vapidMeta) return;
            const vapidKey = vapidMeta.content;

            const sub = await sw.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(vapidKey),
            });

            const key = sub.getKey('p256dh');
            const auth = sub.getKey('auth');

            await fetch('/push/subscribe', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    endpoint: sub.endpoint,
                    p256dh: btoa(String.fromCharCode.apply(null, new Uint8Array(key))),
                    auth: btoa(String.fromCharCode.apply(null, new Uint8Array(auth))),
                }),
                credentials: 'same-origin',
            });

            document.getElementById('push-prompt')?.classList.add('d-none');
            showToast('success', 'Notifications enabled!', 'All Set');
        } catch (e) {
            console.warn('Push subscription failed:', e);
        }
    };

    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }
}
