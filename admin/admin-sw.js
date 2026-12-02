const CACHE_NAME = 'm-nas-admin-shell-v4';
const APP_SHELL = [
  '/admin/',
  '/admin/admin.css',
  '/admin/admin-pwa.css',
  '/admin/admin.js',
  '/admin/admin-accounts.js',
  '/admin/admin-pwa.js',
  '/admin/admin-manifest.json',
  '/admin/admin-icon.svg',
  '/m-nas-booking-logo.svg'
];
self.addEventListener('install', event => {
  event.waitUntil(caches.open(CACHE_NAME).then(cache => cache.addAll(APP_SHELL)));
  self.skipWaiting();
});
self.addEventListener('activate', event => {
  event.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(key => key.startsWith('m-nas-admin-shell-') && key !== CACHE_NAME).map(key => caches.delete(key)))));
  self.clients.claim();
});
self.addEventListener('fetch', event => {
  const request = event.request;
  const url = new URL(request.url);
  if (request.method !== 'GET' || url.origin !== self.location.origin || url.pathname.startsWith('/api/')) return;
  if (request.mode === 'navigate') return;
  event.respondWith(caches.match(request).then(cached => cached || fetch(request)));
});
