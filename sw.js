// Service worker: caches the static app shell so pages open offline.
// It never caches or answers backend/ requests (user data and sessions), and ignores non-GET requests.
const CACHE = 'smart-study-shell-v1';
const SHELL = [
  'index.html', 'schedule.html', 'chapters.html', 'quiz.html', 'login.html', 'register.html',
  'offline.html', 'manifest.webmanifest', 'assets/style.css', 'assets/app.js', 'assets/chapters.js',
  'assets/demo-backend.js', 'assets/quiz-utils.js', 'assets/quiz.js', 'assets/review.js',
  'assets/schedule.js', 'assets/sm2.js', 'assets/threads.js', 'assets/icon-192.png', 'assets/icon-512.png',
  'assets/favicon.png'
];

function isCacheable(url, method, origin) {
  if (method !== 'GET') return false;
  if (url.origin !== origin) return false;
  return !/\/backend\//.test(url.pathname);
}

if (typeof self !== 'undefined' && self.addEventListener) {
  self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((c) => c.addAll(SHELL)).then(() => self.skipWaiting()));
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
    const url = new URL(req.url);
    if (!isCacheable(url, req.method, self.location.origin)) return; // let the network handle it
    event.respondWith(
      fetch(req)
        .then((res) => {
          if (res.ok) { const copy = res.clone(); caches.open(CACHE).then((c) => c.put(req, copy)); }
          return res;
        })
        .catch(() => caches.match(req, { ignoreSearch: true }).then((hit) => hit || (req.mode === 'navigate' ? caches.match('offline.html') : Response.error())))
    );
  });
}

if (typeof module !== 'undefined') module.exports = { isCacheable, SHELL };
