/* LMCodes: while the other player at Crosstown is thinking, ask now and then whether they have moved: every 4 seconds at first, then
   less and less, and not at all while the tab is hidden. */
(function () {
    'use strict';
    var timer = 0, n = 0;
    function wait() {
        clearTimeout(timer);
        var g = document.getElementById('xg');
        if (!g || !g.getAttribute('data-wait') || document.hidden) { return; }
        timer = setTimeout(function () {
            fetch('cardroom_live.php?cross=' + g.getAttribute('data-id') + '&step=' + g.getAttribute('data-step'), { credentials: 'same-origin' }).then(function (r) {
                if (r.status === 200) { n = 0; window.MCC.refresh(location.pathname + '?game=' + g.getAttribute('data-id')); } else { n++; wait(); }
            }).catch(function () { n += 5; wait(); });
        }, Math.min(30000, 4000 + n * n * 40));
    }
    document.addEventListener('visibilitychange', function () { n = 0; wait(); });
    document.addEventListener('mcc:swap', function () { n = 0; wait(); });
    wait();
})();
