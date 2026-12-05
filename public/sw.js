/* WAYGO service worker.
 *
 * Static assets (css, js, fonts, images) are served cache-first and refreshed in the
 * background, which is what makes a weak connection usable on a phone.
 *
 * Pages are never cached: they carry a session and a CSRF token, so a cached page could
 * show another user's data or a stale form. The only page that is cached is the offline
 * fallback, which is static and carries nothing personal.
 */
const CACHE = 'waygo-static-v2';
const OFFLINE_URL = '/offline.html';
const STATIC = /\.(?:css|js|woff2|png|svg|webp|jpg|ico)(?:\?.*)?$/;

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE)
      .then((cache) => cache.addAll([OFFLINE_URL]))
      .catch(() => {})
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // A page load: try the network, fall back to the offline page when it fails.
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() => caches.open(CACHE).then((cache) => cache.match(OFFLINE_URL)))
    );
    return;
  }

  if (!STATIC.test(url.pathname + url.search)) return;

  event.respondWith(
    caches.open(CACHE).then((cache) =>
      cache.match(req).then((hit) => {
        const net = fetch(req)
          .then((res) => {
            if (res && res.ok) cache.put(req, res.clone());
            return res;
          })
          .catch(() => hit);
        return hit || net;
      })
    )
  );
});
