const CACHE_NAME = 'mnas-booking-pwa-v4';

const ASSETS_TO_CACHE = [
    './',
    './index.php',
    './index.html',
    './services.html',
    './about.html',
    './contact.html',
    './style.css',
    './script.js',
    './logo.png',
    './icon-192.svg',
    './icon-512.svg',
    './manifest.json',
    './m-nas-booking-logo.svg',
    'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css',
    'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap'
];

// Install: Cache critical assets individually with error tolerance
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(async (cache) => {
            const cachePromises = ASSETS_TO_CACHE.map(async (asset) => {
                try {
                    await cache.add(asset);
                } catch (err) {
                    console.warn(`[SW] Could not precache: ${asset}`, err);
                }
            });
            await Promise.all(cachePromises);
            return self.skipWaiting();
        })
    );
});

// Activate: Clean up previous cache versions
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.map((key) => {
                    if (key !== CACHE_NAME) {
                        return caches.delete(key);
                    }
                })
            );
        }).then(() => self.clients.claim())
    );
});

// Fetch: Network-first for dynamic requests, cache-fallback for offline reliability
self.addEventListener('fetch', (event) => {
    const request = event.request;

    // Do not cache non-GET requests or admin/backend POST scripts
    if (request.method !== 'GET' || request.url.includes('/admin/') || request.url.includes('save_')) {
        return;
    }

    event.respondWith(
        fetch(request)
            .then((networkResponse) => {
                // If valid response, clone into cache
                if (networkResponse && networkResponse.status === 200 && networkResponse.type === 'basic') {
                    const responseToCache = networkResponse.clone();
                    caches.open(CACHE_NAME).then((cache) => {
                        cache.put(request, responseToCache);
                    });
                }
                return networkResponse;
            })
            .catch(() => {
                // If offline, serve from cache
                return caches.match(request);
            })
    );
});