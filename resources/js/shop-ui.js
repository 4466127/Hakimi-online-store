/*
 | رفتار کارت‌ها و کشف اجناس (۱۰ قوس ۱۴۰۵، الگو: علی‌بابا؛ با برند بازارک). هیچ محاسبه‌ی پول یا موجودی اینجا نیست:
 | قیمت‌ها و کارت‌ها همه از سرور فرمت‌شده می‌آید. سبد و تسویه همان فورم‌های قبلی است.
 |
 |  - $store.wishlist / $store.recent  علاقه‌مندی‌ها و بازدیدهای اخیر، فقط در همین دستگاه (localStorage)
 |  - productCard   عکس دوم کارت فقط وقتی موس می‌آید دانلود می‌شود (موبایل و انترنت کم: هیچ)
 |  - quickView     پنجره‌ی «نگاه سریع» با <dialog>؛ اگر نشد، صفحه‌ی جنس
 |  - gallery       ورق زدن عکس‌ها، کشیدن با انگشت، کلید جهت، بزرگ‌نمایی زیر موس
 |  - cardRow       کارت‌های علاقه‌مندی/بازدید اخیر از /products/cards
 |  - searchSuggest پیشنهاد جستجو هنگام نوشتن (متن ساده با x-text؛ هیچ HTML از بیرون)
 |  - toast         پیام کوتاه پایین صفحه
 */

/** خواندن/نوشتن امن localStorage (حالت خصوصی یا بسته: خالی و بی خطا). */
const storage = {
    read(key) {
        try {
            const value = JSON.parse(window.localStorage.getItem(key) || '[]');
            return Array.isArray(value) ? value : [];
        } catch (e) {
            return [];
        }
    },
    write(key, value) {
        try { window.localStorage.setItem(key, JSON.stringify(value)); } catch (e) { /* بی اثر */ }
    },
};

const faDigits = (value) => String(value).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);
const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const finePointer = () => window.matchMedia('(hover: hover) and (pointer: fine)').matches;
const saveData = () => {
    const conn = navigator.connection || {};
    return Boolean(conn.saveData) || ['slow-2g', '2g'].includes(conn.effectiveType);
};
const isRtl = () => (document.documentElement.getAttribute('dir') || 'ltr') === 'rtl';

/** متن‌های دری برای جاوااسکریپت (از فایل ترجمه؛ روی components/storefront/toast در data-bz-text). */
let texts = null;
const text = (key) => {
    if (texts === null) {
        try { texts = JSON.parse(document.querySelector('[data-bz-text]')?.dataset.bzText || '{}'); } catch (e) { texts = {}; }
    }
    return texts[key] || '';
};

/**
 * فهرست شناسه‌های جنس در دستگاه (تازه‌ترین اول؛ سقف دارد). $extra فقط تابع دارد
 * (getter با Object.assign کپی نمی‌شود؛ count در خود همین شیء است).
 */
const idList = (key, max, extra) => Object.assign({
    ids: [],
    init() {
        this.ids = storage.read(key).filter((id) => Number.isInteger(id) && id > 0).slice(0, max);
        // تب دیگر همین سایت تغییر داد
        window.addEventListener('storage', (event) => {
            if (event.key === key) { this.ids = storage.read(key).filter((id) => Number.isInteger(id) && id > 0).slice(0, max); }
        });
    },
    has(id) { return this.ids.includes(id); },
    get count() { return this.ids.length; },
    save() { storage.write(key, this.ids); },
    clear() { this.ids = []; this.save(); },
}, extra);

export default function registerShopUi(Alpine) {
    // $fa(12) ← «۱۲» (شمار علاقه‌مندی‌ها در سربرگ و …)
    Alpine.magic('fa', () => faDigits);

    Alpine.store('wishlist', idList('bz:wishlist', 100, {
        toggle(id) {
            const adding = !this.has(id);
            this.ids = adding ? [id, ...this.ids].slice(0, 100) : this.ids.filter((x) => x !== id);
            this.save();
            window.dispatchEvent(new CustomEvent('bz-toast', {
                detail: adding
                    ? { text: text('wishlistAdded'), link: text('wishlistUrl'), linkText: text('wishlistView') }
                    : { text: text('wishlistRemoved') },
            }));
        },
    }));

    Alpine.store('recent', idList('bz:recent', 20, {
        add(id) {
            if (!Number.isInteger(id) || id <= 0) { return; }
            this.ids = [id, ...this.ids.filter((x) => x !== id)].slice(0, 20);
            this.save();
        },
    }));

    /* کارت جنس: عکس دوم فقط با موس (کمپیوتر)، نه در موبایل و نه با «صرفه‌جویی داده» */
    Alpine.data('productCard', (id) => ({
        id,
        hoverReady: false,
        loadHover() {
            const img = this.$refs.hover;
            if (!img || img.getAttribute('src') || !finePointer() || saveData()) { return; }
            img.addEventListener('load', () => { this.hoverReady = true; }, { once: true });
            if (img.dataset.srcset) { img.srcset = img.dataset.srcset; }
            img.src = img.dataset.src;
        },
    }));

    /* پنجره‌ی «نگاه سریع» */
    Alpine.data('quickView', () => ({
        loading: false,
        failed: false,
        page: '#',
        controller: null,
        lastFocus: null,

        async open(detail) {
            const dialog = this.$refs.dialog;
            if (!detail || !detail.url) { return; }
            if (typeof dialog.showModal !== 'function') {
                window.location.href = detail.page;
                return;
            }
            this.page = detail.page;
            this.failed = false;
            this.loading = true;
            this.$refs.body.innerHTML = '';
            this.lastFocus = document.activeElement;
            dialog.showModal();
            document.documentElement.style.overflow = 'hidden';

            this.controller?.abort();
            this.controller = new AbortController();
            try {
                const response = await fetch(detail.url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                    credentials: 'same-origin',
                    signal: this.controller.signal,
                });
                if (!response.ok) { throw new Error(String(response.status)); }
                const html = await response.text();
                if (!dialog.open) { return; }
                // HTML از سرور خود سایت (Blade، همه‌چیز escape شده)؛ Alpine بخش تازه را خودش راه می‌اندازد
                this.$refs.body.innerHTML = html;
                this.loading = false;
                this.$nextTick(() => dialog.querySelector('#quick-view-title a')?.focus({ preventScroll: true }));
            } catch (e) {
                if (e.name === 'AbortError') { return; }
                this.loading = false;
                this.failed = true;
            }
        },

        close() { this.$refs.dialog.close(); },

        /** کلیک روی پس‌زمینه‌ی تیره (بیرون از جعبه) */
        backdrop(event) {
            if (event.target === this.$refs.dialog) { this.close(); }
        },

        reset() {
            this.controller?.abort();
            this.$refs.body.innerHTML = '';
            this.loading = false;
            this.failed = false;
            document.documentElement.style.overflow = '';
            this.lastFocus?.focus?.({ preventScroll: true });
        },
    }));

    /* گالری عکس جنس */
    Alpine.data('gallery', (count) => ({
        i: 0,
        count,
        zoom: false,
        origin: '50% 50%',
        zoomable: false,
        rtl: isRtl(),
        startX: null,
        startY: null,

        init() { this.zoomable = finePointer(); },
        fa(n) { return faDigits(n); },
        go(n) { if (this.count > 0) { this.i = (n + this.count) % this.count; } },
        next() { this.go(this.i + 1); },
        prev() { this.go(this.i - 1); },
        hoverThumb(n) { if (finePointer()) { this.go(n); } },

        touchStart(event) {
            const t = event.touches[0];
            this.startX = t.clientX;
            this.startY = t.clientY;
        },
        touchEnd(event) {
            if (this.startX === null || this.count < 2) { return; }
            const t = event.changedTouches[0];
            const dx = t.clientX - this.startX;
            const dy = t.clientY - this.startY;
            this.startX = null;
            if (Math.abs(dx) < 40 || Math.abs(dx) < Math.abs(dy)) { return; }
            // راست‌چین: عکس بعدی از چپ می‌آید (کشیدن به راست = بعدی)
            ((dx < 0) !== this.rtl) ? this.next() : this.prev();
        },

        /** بزرگ‌نمایی زیر موس (فقط کمپیوتر). نسخه‌ی بزرگ عکس با sizes تازه خودکار گرفته می‌شود. */
        zoomMove(event) {
            if (!this.zoomable || event.target.closest('button')) { this.zoom = false; return; }
            const rect = event.currentTarget.getBoundingClientRect();
            const x = Math.min(100, Math.max(0, ((event.clientX - rect.left) / rect.width) * 100));
            const y = Math.min(100, Math.max(0, ((event.clientY - rect.top) / rect.height) * 100));
            this.origin = `${x.toFixed(1)}% ${y.toFixed(1)}%`;
            this.zoom = true;
        },
        zoomOut() { this.zoom = false; },
    }));

    /*
     | ردیف یا شبکه‌ی کارت از فهرست دستگاه (علاقه‌مندی‌ها یا بازدیدهای اخیر).
     | cfg.list: 'wishlist' | 'recent'، cfg.exclude: جنسِ باز، cfg.url: /products/cards، cfg.live: با تغییر فهرست دوباره
     */
    Alpine.data('cardRow', (cfg) => ({
        filled: false,
        loading: true,
        lastKey: null,

        init() {
            this.load();
            if (cfg.live) {
                this.$watch(() => Alpine.store(cfg.list).ids.join(','), () => this.load());
            }
        },

        ids() {
            return Alpine.store(cfg.list).ids.filter((id) => id !== cfg.exclude).slice(0, 24);
        },

        async load() {
            const ids = this.ids();
            const key = ids.join(',');
            if (key === this.lastKey) { return; }
            this.lastKey = key;
            if (ids.length === 0) {
                this.$refs.list.innerHTML = '';
                this.filled = false;
                this.loading = false;
                return;
            }
            try {
                const response = await fetch(`${cfg.url}?ids=${encodeURIComponent(key)}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                    credentials: 'same-origin',
                });
                const html = response.ok ? (await response.text()).trim() : '';
                if (key !== this.lastKey) { return; }
                this.$refs.list.innerHTML = html;
                this.filled = html !== '';
            } catch (e) {
                this.filled = false;
            }
            this.loading = false;
        },

        clear() {
            Alpine.store(cfg.list).clear();
            this.load();
        },
    }));

    /*
     | پیشنهاد جستجو هنگام نوشتن (سربرگ). cfg.url: /search/suggest
     | جستجوهای اخیر در همین دستگاه. کلیدها: بالا/پایین، Enter، Esc.
     */
    Alpine.data('searchSuggest', (cfg) => ({
        q: cfg.initial || '',
        open: false,
        active: -1,
        products: [],
        categories: [],
        all: null,
        recent: [],
        loading: false,
        controller: null,
        top: null,

        init() {
            this.recent = storage.read('bz:searches').filter((s) => typeof s === 'string').slice(0, 6);
        },

        cfgHeading(kind) { return (cfg.headings && cfg.headings[kind]) || ''; },
        allLabel() { return (cfg.allText || '').replace('__Q__', this.q.trim()); },

        /** همه‌ی گزینه‌های قابل انتخاب با کیبورد، به ترتیب دیده شدن. */
        get items() {
            if (this.q.trim().length < 2) {
                return this.recent.map((term) => ({ kind: 'recent', label: term, url: `${cfg.searchUrl}?q=${encodeURIComponent(term)}` }));
            }
            return [
                ...this.categories.map((c) => ({ kind: 'category', label: c.name, url: c.url })),
                ...this.products.map((p) => ({ kind: 'product', label: p.name, url: p.url, image: p.image, price: p.price })),
            ];
        },

        place() {
            // موبایل: پنجره‌ی پیشنهاد تمام‌عرض زیر سربرگ
            if (window.innerWidth < 768 && this.$refs.input) {
                this.top = Math.round(this.$refs.input.getBoundingClientRect().bottom + 8);
            } else {
                this.top = null;
            }
        },

        focus() {
            this.place();
            this.open = this.items.length > 0;
        },

        async fetch() {
            const term = this.q.trim();
            this.active = -1;
            if (term.length < 2) {
                this.products = [];
                this.categories = [];
                this.all = null;
                this.open = this.items.length > 0;
                return;
            }
            this.controller?.abort();
            this.controller = new AbortController();
            this.loading = true;
            try {
                const response = await fetch(`${cfg.url}?q=${encodeURIComponent(term)}`, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    signal: this.controller.signal,
                });
                if (!response.ok) { throw new Error(String(response.status)); }
                const data = await response.json();
                if (term !== this.q.trim()) { return; }
                this.products = Array.isArray(data.products) ? data.products : [];
                this.categories = Array.isArray(data.categories) ? data.categories : [];
                this.all = data.all || null;
                this.place();
                this.open = true;
            } catch (e) {
                if (e.name !== 'AbortError') { this.open = false; }
            }
            this.loading = false;
        },

        move(step) {
            const count = this.items.length;
            if (!this.open || count === 0) { this.focus(); return; }
            this.active = (this.active + step + count) % count;
            this.$nextTick(() => document.getElementById(`bz-suggest-${this.active}`)?.scrollIntoView({ block: 'nearest' }));
        },

        /** Enter: اگر گزینه‌ای با کیبورد انتخاب شده، همان؛ وگرنه فورم جستجو فرستاده می‌شود. */
        enter(event) {
            const item = this.items[this.active];
            if (this.open && item) {
                event.preventDefault();
                if (item.kind === 'recent') { this.remember(item.label); }
                window.location.href = item.url;
            }
        },

        remember(term) {
            const clean = (term || this.q).trim().slice(0, 100);
            if (clean.length < 2) { return; }
            this.recent = [clean, ...this.recent.filter((t) => t !== clean)].slice(0, 6);
            storage.write('bz:searches', this.recent);
        },

        clearRecent() {
            this.recent = [];
            storage.write('bz:searches', []);
            this.open = false;
            this.$refs.input?.focus();
        },

        close() {
            this.open = false;
            this.active = -1;
        },
    }));

    /* پیام کوتاه پایین صفحه */
    Alpine.data('toast', () => ({
        open: false,
        text: '',
        link: '',
        linkText: '',
        timer: null,
        show(detail) {
            this.text = detail.text || '';
            this.link = detail.link || '';
            this.linkText = detail.linkText || '';
            this.open = this.text !== '';
            clearTimeout(this.timer);
            this.timer = setTimeout(() => { this.open = false; }, reducedMotion() ? 5000 : 3000);
        },
    }));
}
