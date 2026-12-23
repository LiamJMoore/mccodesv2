/* Harrow Cross v4: any clock marked data-until runs down (a gang's roll, on the skyline and on the gang's page). It goes by
   the server's time, sent with it, not the player's own watch. */
(function () {
    'use strict';
    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function tick() {
        var now = Date.now() / 1000;
        document.querySelectorAll('time[data-until]').forEach(function (t) {
            if (t.mccOff === undefined) { t.mccOff = +t.getAttribute('data-now') - now; }
            var left = Math.max(0, Math.round(+t.getAttribute('data-until') - now - t.mccOff));
            var text = left ? Math.floor(left / 3600) + ':' + pad(Math.floor(left / 60) % 60) + ':' + pad(left % 60) : 'no time';
            if (t.textContent !== text) { t.textContent = text; }
        });
    }
    if (document.querySelector('time[data-until]')) { tick(); }
    setInterval(tick, 1000);
})();
