/*
 | «افزودن بازارک به صفحه‌ی موبایل» (اپ وب / PWA؛ ۷ قوس ۱۴۰۵، خواست صاحب پروژه).
 |
 | - Chrome، Edge و Samsung Internet رویداد `beforeinstallprompt` می‌دهند؛ آن را نگه می‌داریم و با
 |   زدن دکمه، پنجره‌ی نصب خود مرورگر باز می‌شود. آیکون بازارک در صفحه‌ی موبایل می‌نشیند.
 | - Safari آیفون این رویداد را ندارد: راهنمای قدم‌به‌قدم (Share ← Add to Home Screen) نشان داده می‌شود.
 |   مرورگری که پنجره‌ی نصب نداد (یا سایت روی http است) هم همین راهنما را می‌بیند.
 | - اگر سایت همین حالا مثل اپ باز است (display-mode: standalone)، دکمه‌ها پنهان است.
 | - service worker (`/sw.js`) فقط روی https یا localhost ثبت می‌شود؛ کارش فقط صفحه‌ی «انترنت وصل نیست» است.
 */
const state = { deferred: null };

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    state.deferred = event;
    window.dispatchEvent(new CustomEvent('bz-installable'));
});

window.addEventListener('appinstalled', () => {
    state.deferred = null;
    window.dispatchEvent(new CustomEvent('bz-installed'));
});

if ('serviceWorker' in navigator && (location.protocol === 'https:' || ['localhost', '127.0.0.1'].includes(location.hostname))) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => { /* بی سرویس‌ورکر هم سایت کار می‌کند */ });
    });
}

function detectPlatform() {
    const ua = navigator.userAgent || '';
    if (/iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)) {
        return 'ios';
    }

    return /android/i.test(ua) ? 'android' : 'desktop';
}

/**
 * @param {string|null} dismissKey  اگر داده شود (کارت شناور)، «×» آن را برای همیشه در همین مرورگر می‌بندد
 */
export default (dismissKey = null) => ({
    installed: false,
    canPrompt: false,
    help: false,
    dismissed: false,
    platform: 'desktop',

    init() {
        this.installed = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        this.platform = detectPlatform();
        this.canPrompt = state.deferred !== null;
        if (dismissKey) {
            try { this.dismissed = window.localStorage.getItem(dismissKey) === '1'; } catch (e) { this.dismissed = false; }
        }
        window.addEventListener('bz-installable', () => { this.canPrompt = true; });
        window.addEventListener('bz-installed', () => { this.installed = true; this.help = false; });
    },

    get visible() {
        return ! this.installed && ! this.dismissed;
    },

    async install() {
        const event = state.deferred;
        if (event) {
            state.deferred = null;
            this.canPrompt = false;
            event.prompt();
            try {
                const choice = await event.userChoice;
                if (choice.outcome === 'accepted') {
                    this.installed = true;
                }
            } catch (e) { /* بی اثر */ }

            return;
        }
        this.help = true;
    },

    dismiss() {
        this.dismissed = true;
        if (dismissKey) {
            try { window.localStorage.setItem(dismissKey, '1'); } catch (e) { /* بی اثر */ }
        }
    },
});
