/* LMCodes: the Eye, this minute: who is in the air and what has just happened, every half minute while somebody is looking at it. The map itself is js/page/world.js. */
(function () {
    'use strict';
    var EVERY = 30000, then = 0, busy = false;
    function ask() {
        var el = document.querySelector('#ey [data-is="live"]');
        if (!el || busy || document.hidden || Date.now() - then < EVERY - 1000) { return; }
        busy = true; then = Date.now();
        fetch('staff_eye.php?live=now', { credentials: 'same-origin' }).then(function (r) { return r.ok && !r.redirected ? r.json() : null; }).then(function (d) {
            if (d && d.live && el.isConnected) {
                if (!el.contains(document.activeElement)) { el.innerHTML = d.live; }
                document.dispatchEvent(new CustomEvent('ey:air', { detail: d.ways }));
            }
        }).catch(function () { /* the next time */ }).then(function () { busy = false; });
    }
    ask();
    setInterval(ask, EVERY);
    document.addEventListener('visibilitychange', ask);
}());
