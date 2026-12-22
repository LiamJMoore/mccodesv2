/* The Back Room: while the other player is thinking, look again every few seconds. */
(function () {
    'use strict';
    setInterval(function () {
        var wait = document.querySelector('.br [data-wait]');
        // not while the tab is hidden, and not while something is being typed
        if (!wait || document.hidden || !window.MCC || /^(INPUT|SELECT)$/.test((document.activeElement || {}).tagName || '')) { return; }
        window.MCC.refresh('backroom.php?t=dice');
    }, 6000);
})();
