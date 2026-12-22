/* MCCodes engine v3: makes the game installable on a phone or desktop, and shows a friendly page when offline.
   It never stores game pages: what a player sees always comes fresh from the server. */
const SHELL = 'mcc-shell-2';
const KEPT = ['offline.html', 'images/app-icon.svg', 'fonts/big-shoulders-display-latin-900-normal.woff2', 'fonts/barlow-latin-400-normal.woff2', 'fonts/barlow-latin-600-normal.woff2'];
self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(SHELL).then((cache) => cache.addAll(KEPT)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', (event) => {
    event.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== SHELL).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', (event) => {
    // only whole-page loads, and the offline page's own fonts; everything else is left alone
    if (event.request.mode !== 'navigate') {
        if (event.request.destination === 'font') { event.respondWith(fetch(event.request).catch(() => caches.match(event.request).then((kept) => kept || Response.error()))); }
        return;
    }
    event.respondWith(fetch(event.request).catch(() => caches.match('offline.html')));
});
