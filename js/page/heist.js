/* Heists: while the page shows a crew, ask every few seconds whether anything has changed, and load it again if so.
   Nothing is asked when the tab is hidden, when somebody is filling something in, or on the board and the report. */
(function () {
    'use strict';
    if (!window.MCC || !window.fetch) { return; }
    var asking = false;
    function look() {
        var here = document.querySelector('[data-heist-live]'), at = document.activeElement;
        if (!here || asking || document.hidden || document.querySelector('.page form.sending') || (at && /^(INPUT|SELECT|TEXTAREA)$/.test(at.tagName))) { return; }
        asking = true;
        fetch('heist.php?peek=1', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                var now = document.querySelector('[data-heist-live]');
                if (d && now && d.at !== now.getAttribute('data-heist-live')) { return window.MCC.refresh('heist.php'); }
            })
            .catch(function () { /* offline: try again next time */ })
            .finally(function () { asking = false; });
    }
    setInterval(look, 4000);
    document.addEventListener('visibilitychange', look);
})();
