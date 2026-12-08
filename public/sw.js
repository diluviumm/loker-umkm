/* Service worker Info Loker UMKM (F21 PWA).
 * Strategi: build assets (hashed) cache-first; halaman publik network-first
 * dengan fallback cache; dokumen privat & area auth TIDAK pernah di-cache.
 */
const CACHE = 'lokerumkm-v1';

const NEVER_CACHE = [
    '/admin', '/usaha', '/pelamar', '/saya', '/notifikasi', '/dokumen',
    '/verify-email', '/reset-password', '/lupa-password', '/payment',
    '/api', '/login', '/daftar', '/logout',
];

self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

function isNeverCache(url) {
    return NEVER_CACHE.some((prefix) => url.pathname === prefix || url.pathname.startsWith(prefix + '/'));
}

self.addEventListener('fetch', (event) => {
    const req = event.request;

    if (req.method !== 'GET') return;

    const url = new URL(req.url);

    if (url.origin !== self.location.origin) return; // tile/ping lintas origin: jangan sentuh
    if (isNeverCache(url)) return;

    // Build assets (hash di nama file) → cache-first.
    if (url.pathname.startsWith('/build/')) {
        event.respondWith(
            caches.match(req).then((cached) => cached || fetch(req).then((res) => {
                const copy = res.clone();
                caches.open(CACHE).then((c) => c.put(req, copy));
                return res;
            }))
        );
        return;
    }

    // Gambar/statik publik → stale-while-revalidate.
    if (url.pathname.startsWith('/images/') || /\.(png|jpe?g|webp|svg|ico|css|js|woff2?)$/.test(url.pathname)) {
        event.respondWith(
            caches.match(req).then((cached) => {
                const network = fetch(req).then((res) => {
                    if (res.ok) {
                        const copy = res.clone();
                        caches.open(CACHE).then((c) => c.put(req, copy));
                    }
                    return res;
                }).catch(() => cached);
                return cached || network;
            })
        );
        return;
    }

    // Navigasi halaman publik → network-first, fallback cache saat offline.
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).then((res) => {
                const copy = res.clone();
                caches.open(CACHE).then((c) => c.put(req, copy));
                return res;
            }).catch(() => caches.match(req).then((cached) => cached || caches.match('/')))
        );
    }
});
