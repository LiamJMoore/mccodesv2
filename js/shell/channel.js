/* LMCodes: the one live channel. live.php is asked "has anything changed since this?"; it answers at once if so, and
   otherwise may hold the question for a while (live.php says why a held question, and not an open stream).
   Whatever comes back is sent round as mcc:live, for the sidebar (js/live.js), the bell (js/notify.js), the Wire, the chat
   mark and anything else that cares. Nothing in the shell asks the server on its own.

   One per browser: the tabs choose one of themselves to ask, and it tells the others. A tab in the background gives the
   job up to one that is being looked at.
   How often: held while the player is here; every minute when they have not touched anything for a while; every few
   minutes in the background; not at all once they have been gone an hour. */
(function () {
    'use strict';
    var root = document.getElementById('mcc-bell');
    if (!root || !window.fetch) { return; }
    var IDLE = 180000, GONE = 3600000;           // ms without a touch before the channel slows down, and stops
    var sig = '', wire = -1, rev = -1, touched = Date.now(), timer = 0, asking = null, leading = false, misses = 0, over = false;
    var me = Math.random().toString(36).slice(2), air = null;

    function idle() { return Date.now() - touched > IDLE; }
    function pace(next) {
        if (misses) { return Math.min(300000, 5000 * Math.pow(2, misses)); }
        if (document.hidden) { return 180000; }
        if (idle()) { return 60000; }
        return Math.max(150, next * 1000);
    }
    function soon(ms) { clearTimeout(timer); if (leading && !over && Date.now() - touched < GONE) { timer = setTimeout(ask, ms); } }

    function ask() {
        if (!leading || over) { return; }
        if (asking) { asking.abort(); }
        var mine = asking = new AbortController(), next = 12, follows = document.querySelector('[data-live-key]');      // a page that follows one part of the game
        fetch('live.php?s=' + sig + (document.querySelector('ol[data-wire]') ? '&w=' + wire : '') + (follows ? '&k=' + follows.getAttribute('data-live-key') + '&r=' + rev : '') + (document.hidden || idle() ? '' : '&hold=1'), { credentials: 'same-origin', signal: mine.signal, headers: { 'Accept': 'application/json' } })
            .then(function (r) {
                if (r.status === 401 || r.status === 403) { over = true; }
                return r.ok ? r.json() : Promise.reject(new Error('no answer'));
            })
            .then(function (d) {
                misses = 0; next = d.next;
                if (d.wire !== undefined) { hear(d); send({ said: d }); }
            })
            .catch(function () { misses += 1; })
            .finally(function () { if (asking === mine) { asking = null; soon(pace(next)); } });
    }
    function hear(d) {
        var more = d.wire > wire;
        wire = d.wire;
        if (d.sig) { sig = d.sig; }
        if (more) { document.dispatchEvent(new CustomEvent('mcc:wire', { detail: wire })); }
        if (d.rev !== undefined && d.rev !== rev) { rev = d.rev; document.dispatchEvent(new CustomEvent('mcc:key', { detail: rev })); }
        if (d.live) { document.dispatchEvent(new CustomEvent('mcc:live', { detail: d.live })); }
    }
    function send(m) { m.from = me; if (air) { air.postMessage(m); } }

    // ---- which tab asks
    var release = null, waiting = false;
    function lead(stop) { leading = true; release = stop; soon(sig ? 300 : 1500); }
    function rest() { leading = false; clearTimeout(timer); if (asking) { asking.abort(); asking = null; } if (release) { release(); release = null; } }
    function queue() {
        if (leading || waiting) { return; }
        if (navigator.locks) {
            waiting = true;
            navigator.locks.request('mcc-live', function () { waiting = false; return new Promise(function (done) { lead(done); }); }).catch(function () { waiting = false; });
        } else { lease(); }
    }
    // without locks (a game not on https): a note in storage that says who asks, and until when
    function lease() {
        var now = Date.now(), held = null;
        try { held = JSON.parse(localStorage.getItem('mcc-live') || 'null'); } catch (e) { /* nobody's */ }
        var free = !held || held.until < now || held.by === me;
        if (free) {
            try { localStorage.setItem('mcc-live', JSON.stringify({ by: me, until: now + 9000 })); } catch (e) { /* private window: this tab asks for itself */ }
            if (!leading) { lead(function () { try { localStorage.removeItem('mcc-live'); } catch (e) { /* it runs out */ } }); }
        } else if (leading) { leading = false; clearTimeout(timer); }
    }
    if (!navigator.locks) { setInterval(lease, 4000); }

    if (window.BroadcastChannel) {
        air = new BroadcastChannel('mcc-live');
        air.onmessage = function (e) {
            var m = e.data || {};
            if (m.said) { hear(m.said); }
            if (m.here) { touched = Date.now(); }
            if (m.want && leading && document.hidden) { rest(); setTimeout(queue, 1000); }       // somebody is looking at that one
        };
    }
    function wake() {
        var slept = idle() || document.hidden;
        touched = Date.now();
        if (slept) { send({ here: 1 }); if (leading) { misses = 0; soon(200); } }
    }
    ['pointerdown', 'keydown'].forEach(function (t) { document.addEventListener(t, wake, { passive: true, capture: true }); });
    document.addEventListener('scroll', function () { if (idle()) { wake(); } }, { passive: true });
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) { if (leading && asking) { asking.abort(); asking = null; soon(pace(0)); } return; }
        touched = Date.now();
        if (leading) { misses = 0; soon(200); } else { send({ want: 1, here: 1 }); queue(); }
    });
    window.addEventListener('online', function () { misses = 0; soon(200); });
    window.addEventListener('pagehide', rest);
    window.addEventListener('pageshow', function (e) { if (e.persisted) { queue(); } });
    // the player has just acted, and the page has shown them the result: ask again once they pause, not after every press
    document.addEventListener('mcc:swap', function (e) {
        if (!leading || e.detail.nav) { return; }
        if (asking) { asking.abort(); asking = null; }
        soon(1500);
    });
    queue();
    if (!document.hidden) { send({ want: 1 }); }
})();
