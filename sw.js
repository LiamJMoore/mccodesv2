/* LMCodes: the game's helper in the browser. It makes the game installable, shows a page of its own when there is no
   connection, keeps the game's own scripts and styles, and shows notifications.
   It never stores game pages: what a player sees always comes fresh from the server. */
const SHELL = 'mcc-shell-3', PARTS = 'mcc-parts-1';
const KEPT = ['offline.html', 'images/app-icon.svg', 'fonts/big-shoulders-display-latin-900-normal.woff2', 'fonts/big-shoulders-display-latin-700-normal.woff2', 'fonts/barlow-latin-400-normal.woff2', 'fonts/barlow-latin-500-normal.woff2',
    'fonts/barlow-latin-600-normal.woff2', 'fonts/barlow-latin-700-normal.woff2'];
const HOME = new URL('./', self.location.href);

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(SHELL).then((cache) => cache.addAll(KEPT)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        await Promise.all(keys.filter((k) => k.startsWith('mcc-') && k !== SHELL && k !== PARTS).map((k) => caches.delete(k)));
        if (self.registration.navigationPreload) { await self.registration.navigationPreload.enable(); }        // the page is asked for while this wakes up
        await self.clients.claim();
    })());
});

/** A script or stylesheet whose address changes when it does (pack.php?v=..., css/page/gym.css?1766...): once fetched, it is kept until then. */
async function part(request, url) {
    const cache = await caches.open(PARTS), had = await cache.match(request);
    if (had) { return had; }
    const got = await fetch(request);
    if (got.ok && !/no-store/.test(got.headers.get('Cache-Control') || '')) {
        const copy = got.clone(), pack = url.pathname.endsWith('/pack.php'), kind = pack ? (url.search.includes('f=css') ? 'css' : 'js') : '';
        for (const old of await cache.keys()) {                 // the same thing at an older address
            const o = new URL(old.url);
            if (o.pathname === url.pathname && o.search !== url.search && (!pack || (o.search.includes('f=css') ? 'css' : 'js') === kind)) { await cache.delete(old); }
        }
        await cache.put(request, copy);
    }
    return got;
}
self.addEventListener('fetch', (event) => {
    const r = event.request, url = new URL(r.url);
    if (r.mode === 'navigate') {
        // a page that was asked for in full: fresh, or the offline page
        event.respondWith((async () => {
            try { return (await event.preloadResponse) || await fetch(r); } catch (e) { return (await caches.match('offline.html')) || Response.error(); }
        })());
        return;
    }
    if (r.method !== 'GET' || url.origin !== HOME.origin || !url.pathname.startsWith(HOME.pathname)) { return; }
    if (r.destination === 'font') { event.respondWith(caches.match(r).then((kept) => kept || fetch(r))); return; }
    if ((r.destination === 'script' || r.destination === 'style') && (/\/pack\.php$/.test(url.pathname) || /\/(?:js|css)\/[a-z0-9_/-]+\.(?:js|css)$/.test(url.pathname) && /^\?\d+$/.test(url.search))) {
        event.respondWith(part(r, url).catch(() => fetch(r)));
    }
});

// ---- notifications (engine/mods/Push.php)
self.addEventListener('push', (event) => {
    event.waitUntil((async () => {
        let d = {};
        try { d = event.data.json(); } catch (e) { /* an empty tap on the shoulder */ }
        const windows = await self.clients.matchAll({ type: 'window' });
        const looking = windows.find((w) => w.focused);
        if (looking) { looking.postMessage({ said: d.t }); return; }                 // they are playing: a line in the game will do
        if (self.navigator.setAppBadge && d.n > 0) { await self.navigator.setAppBadge(d.n).catch(() => {}); }
        await self.registration.showNotification(String(d.t || 'Something happened').slice(0, 120), {
            body: String(d.b || '').slice(0, 400), icon: 'images/app-192.png', badge: 'images/app-badge.png', tag: 'mcc-news', renotify: true, data: { go: d.u }
        });
    })());
});
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const asked = (event.notification.data || {}).go, go = typeof asked === 'string' && /^[a-z_]+\.php(\?[a-z]+=\d+)?$/i.test(asked) ? asked : 'index.php';
    event.waitUntil((async () => {
        const open = (await self.clients.matchAll({ type: 'window' })).find((w) => w.url.startsWith(HOME.href) && !/\/(login|register)\.php/.test(w.url));
        if (open) { await open.focus(); open.postMessage({ go: go }); return; }
        await self.clients.openWindow(new URL(go, HOME).href);
    })());
});
