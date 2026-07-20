const CACHE_NAME = 'cashly-v2';
const ASSETS_TO_CACHE = [
  '/',
  '/index.html',
  '/Finance.html',
  '/photos/icon.png',
  '/photos/logo.png'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(ASSETS_TO_CACHE))
  );
});


self.addEventListener('fetch', (event) => {
  event.respondWith(
    caches.match(event.request)
      .then((response) => response || fetch(event.request))
  );
});