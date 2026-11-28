/*
 | service worker بازارک (اپ وب / PWA؛ ۷ قوس ۱۴۰۵).
 |
 | کار کوچک و امن: فقط وقتی انترنت قطع است و مشتری صفحه‌ای را باز می‌کند، به‌جای خطای مرورگر
 | صفحه‌ی «انترنت وصل نیست» را نشان می‌دهد. هیچ صفحه، قیمت یا سبدی cache نمی‌شود (قیمت و موجودی
 | همیشه تازه از سرور می‌آید). فقط درخواست‌های GET باز کردن صفحه (navigate) دیده می‌شود.
 |
 | تغییر این فایل: عدد VERSION را بالا ببرید تا cache قدیمی پاک شود.
 */
const VERSION = 'bz-offline-v1';
const OFFLINE_URL = '/offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(VERSION).then((cache) => cache.addAll([OFFLINE_URL, '/images/brand/bazarak-icon.svg'])));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key.startsWith('bz-') && key !== VERSION).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET' || request.mode !== 'navigate') {
        return;   // بقیه‌ی درخواست‌ها مستقیم به سرور می‌رود
    }
    event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));
});
