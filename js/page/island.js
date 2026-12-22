/* The picture is wider than a phone: start it with the middle of the island in view, and keep it where it is put. */
(function () {
    'use strict';
    var at = null;
    function middle() {
        var s = document.getElementById('stage');
        if (!s || s.scrollWidth <= s.clientWidth) { return; }
        s.scrollLeft = at === null ? (s.scrollWidth - s.clientWidth) / 2 : at;
        s.addEventListener('scroll', function () { at = s.scrollLeft; }, { passive: true });
    }
    document.addEventListener('mcc:swap', middle);
    middle();
})();
