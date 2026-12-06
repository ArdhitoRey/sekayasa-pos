const CACHE_NAME = 'tandha-kasir-v9';
const urlsToCache = [
  '/pos?app=kasir',
  '/cs',
  '/manifest.json?v=5',
  '/dashboard?tab=cs_inbox&app=cs',
  '/manifest-cs.json?v=1',
  '/css/tandha.css?v=13',
  '/js/tandha-chatbot.js?v=4',
  '/assets/Logo%20Tandha.svg?v=5',
  '/tandha-icon-192.png?v=5',
  '/tandha-icon-512.png?v=5',
  '/tandha-maskable-192.png?v=5',
  '/tandha-maskable-512.png?v=5'
];

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME).then(cache => cache.addAll(urlsToCache)).catch(() => {})
  );
  self.skipWaiting();
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys => Promise.all(
      keys.filter(k => k !== CACHE_NAME).map(k => caches.delete(k))
    )).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', event => {
  if (event.request.method !== 'GET') return;
  const reqUrl = new URL(event.request.url);
  if (reqUrl.origin === self.location.origin && (
    reqUrl.pathname === '/pos' ||
    reqUrl.pathname === '/dashboard' ||
    reqUrl.pathname === '/cs' ||
    reqUrl.pathname === '/manifest.json' ||
    reqUrl.pathname === '/manifest-cs.json' ||
    reqUrl.pathname.endsWith('.css') ||
    reqUrl.pathname.endsWith('.js') ||
    reqUrl.pathname.endsWith('.png') ||
    reqUrl.pathname.endsWith('.svg')
  )) {
    event.respondWith(
      fetch(event.request).catch(() => caches.match(event.request, { ignoreSearch: true }))
    );
  }
});

self.addEventListener('notificationclick', event => {
  event.notification.close();
  const targetUrl = (event.notification && event.notification.data && event.notification.data.url)
    ? event.notification.data.url
    : '/dashboard?tab=cs_inbox&app=cs';
  event.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(clientList => {
      for (const client of clientList) {
        if (client.url.includes('/dashboard') && 'focus' in client) {
          client.focus();
          if ('navigate' in client) {
            return client.navigate(targetUrl).catch(() => client);
          }
          return client;
        }
      }
      return self.clients.openWindow(targetUrl);
    })
  );
});
