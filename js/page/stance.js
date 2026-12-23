/* Plays a whole fight back in the ring, blow by blow, with what attack.js plays a turn with. Without it the page shows how it ended, and the rounds in words. */
(function () {
    'use strict';
    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('#watch'), ring = document.getElementById('film');
        if (!b || !ring || !window.mccRing) { return; }
        b.disabled = true;
        b.textContent = 'Watching';
        ring.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        window.mccRing(ring, function () { b.disabled = false; b.textContent = 'Watch it again'; });
    });
    function offer() {
        var b = document.getElementById('watch');
        if (b && window.mccRing && window.MCC && !MCC.calm) { b.hidden = false; }
    }
    window.addEventListener('load', offer);
    document.addEventListener('mcc:swap', offer);
})();
