const CACHE_NAME = 'sehpatify-static-v2';

self.addEventListener('install', () => self.skipWaiting());

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    const url = new URL(req.url);

    // درخواست‌های غیر GET، API، استریم صوتی و Partial هرگز کش نشوند
    if (
        req.method !== 'GET' ||
        url.origin !== self.location.origin ||
        url.pathname.startsWith('/api/') ||
        url.pathname.startsWith('/admin') ||
        url.pathname.startsWith('/auth') ||
        req.headers.get('X-Partial') === '1'
    ) {
        return;
    }

    // فقط فایل‌های استاتیک (فونت، عکس لوگو، CSS و JS) کش شوند
    const isStatic = /\.(woff2?|ttf|png|jpg|jpeg|webp|svg|css|js)$/i.test(url.pathname);
    if (!isStatic) return;

    event.respondWith(
        caches.match(req).then((cached) => {
            const networkFetch = fetch(req).then((res) => {
                if (res && res.ok) {
                    const copy = res.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(req, copy));
                }
                return res;
            }).catch(() => cached);

            return cached || networkFetch;
        })
    );
});