/* LMCodes: asking whether to tell the player when the game is closed. The browser's own question comes only after they
   have pressed our button. Ours comes once, at a moment when the answer is worth something: they have just started
   waiting for something that takes a while. "No thanks" is kept for two months, and the second time for good. */
(function () {
    'use strict';
    var MCC = window.MCC, KEY = 'mcc-ask', LONG = 480;           // seconds something must still take before it is worth offering
    if (!MCC) { return; }
    var can = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window && window.isSecureContext;

    function form(data) {
        return fetch('push.php', data ? { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams(data).toString() } : { credentials: 'same-origin' })
            .then(function (r) { return r.json(); });
    }
    function bytes(text) { var raw = atob(text.replace(/-/g, '+').replace(/_/g, '/')); return Uint8Array.from(raw, function (c) { return c.charCodeAt(0); }); }
    function ready() { return Promise.race([navigator.serviceWorker.ready, new Promise(function (ok, no) { setTimeout(function () { no(new Error('The game\u2019s helper is not running. Reload the page and try again.')); }, 6000); })]); }
    function now() { return can ? ready().then(function (r) { return r.pushManager.getSubscription(); }) : Promise.resolve(null); }

    /** Ask the browser, and tell the server where this phone is. Rejects with a sentence for the player. */
    function on() {
        if (!can) { return Promise.reject(new Error('This browser cannot do it.')); }
        return Notification.requestPermission().then(function (said) {
            if (said !== 'granted') { throw new Error('Your browser said no. You can change that in its settings for this site.'); }
            return Promise.all([form(), ready()]);
        }).then(function (got) {
            if (!got[0].ok) { throw new Error(got[0].why); }
            return got[1].pushManager.getSubscription().then(function (sub) {
                return sub || got[1].pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: bytes(got[0].key) });
            }).then(function (sub) { return save(sub, got[0].tk); });
        });
    }
    function save(sub, tk) {
        var s = sub.toJSON(), zone = '';
        try { zone = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) { /* the server takes UTC */ }
        return form({ 'do': 'on', tk: tk, endpoint: s.endpoint, p256dh: s.keys.p256dh, auth: s.keys.auth, zone: zone }).then(function (d) {
            if (!d.ok) { return sub.unsubscribe().then(function () { throw new Error(d.why); }); }
            try { localStorage.setItem('mcc-push', s.endpoint); } catch (e) { /* asked again later, no harm */ }
        });
    }
    function off() {
        return now().then(function (sub) {
            if (!sub) { return null; }
            return form().then(function (d) { return form({ 'do': 'off', tk: d.tk, endpoint: sub.endpoint }); }).then(function () { return sub.unsubscribe(); });
        });
    }
    function test() { return now().then(function (sub) { if (!sub) { throw new Error('Turn it on first.'); } return form().then(function (d) { return form({ 'do': 'test', tk: d.tk, endpoint: sub.endpoint }); }); }).then(function (d) { if (!d.ok) { throw new Error(d.why); } }); }

    // a browser may change a phone's address by itself: keep the server's note right
    if (can && Notification.permission === 'granted') {
        setTimeout(function () {
            var had = '';
            try { had = localStorage.getItem('mcc-push') || ''; } catch (e) { return; }
            if (had) { now().then(function (sub) { if (sub && sub.endpoint !== had) { return form().then(function (d) { return save(sub, d.tk); }); } }).catch(function () { /* next time */ }); }
        }, 8000);
    }

    // ---- the offer
    function answers() { try { return JSON.parse(localStorage.getItem(KEY) || '{}') || {}; } catch (e) { return { no: 9 }; } }
    function no() { var a = answers(); try { localStorage.setItem(KEY, JSON.stringify({ no: (a.no || 0) + 1, at: Date.now() })); } catch (e) { /* private window */ } }
    var WAIT = { hospital: 'until you are out of hospital', jail: 'until you are out of jail', trip: 'until you get there', invest: 'until your money is ready', barrel: 'until the barrel is ready', course: 'until the course is done' };
    var before = null;
    try { before = JSON.parse(sessionStorage.getItem('mcc-waits') || 'null'); } catch (e) { /* the first answer sets it */ }
    function offer(c, left) {
        var place = document.querySelector('.page');
        if (!place || document.querySelector('.push-ask')) { return; }
        var box = document.createElement('section'), p = document.createElement('p'), yes = document.createElement('button'), nope = document.createElement('button');
        box.className = 'push-ask'; box.setAttribute('aria-label', 'Notifications');
        p.innerHTML = '<b></b><span></span>';
        var m = Math.round(left / 60);
        p.firstChild.textContent = (m < 90 ? m + ' minutes' : m < 2880 ? Math.round(m / 60) + ' hours' : Math.round(m / 1440) + ' days') + ' ' + WAIT[c.key] + '.';
        p.lastChild.textContent = ' You can close the game. Want a tap on the shoulder when it is time, or if somebody comes for you? A few a day at most, never at night.';
        yes.type = nope.type = 'button'; yes.textContent = 'Tell me'; nope.textContent = 'No thanks'; nope.className = 'ghost';
        yes.addEventListener('click', function () {
            yes.disabled = true;
            on().then(function () { box.remove(); MCC.note('Done. Preferences, This phone, has the details.'); }, function (e) { box.remove(); no(); MCC.note(e.message); });
        });
        nope.addEventListener('click', function () { no(); box.remove(); });
        box.append(p, yes, nope);
        place.before(box);
    }
    document.addEventListener('mcc:live', function (e) {
        var d = e.detail;
        if (!d || !d.clocks) { return; }
        var keys = d.clocks.map(function (c) { return c.key + (c.key === 'hospital' || c.key === 'jail' ? '' : c.at); }), had = before;
        before = keys;
        try { sessionStorage.setItem('mcc-waits', JSON.stringify(keys)); } catch (x) { /* private window */ }
        if (!can || Notification.permission !== 'default' || had === null) { return; }
        var a = answers();
        if ((a.no || 0) >= 2 || a.at && Date.now() - a.at < 60 * 864e5) { return; }
        var c = d.clocks.filter(function (x, i) { return WAIT[x.key] && had.indexOf(keys[i]) < 0 && x.at - d.now > LONG; })[0];           // it began just now
        if (c) { offer(c, c.at - d.now); }
    });
    // pressed a notification: the page it is about opens in the game that is already open
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.addEventListener('message', function (e) {
            if (e.data && typeof e.data.go === 'string' && /^[a-z_]+\.php(\?[a-z]+=\d+)?$/i.test(e.data.go) && MCC.go) { MCC.go(e.data.go); }
            if (e.data && e.data.said) { MCC.note(e.data.said); }
        });
    }
    MCC.push = { can: can, on: on, off: off, test: test, now: now };
})();
