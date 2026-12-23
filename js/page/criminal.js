/* LMCodes: crimes. Every place is in the page already: a tap on the row of them opens one without asking the server, and the
   server is told by a cookie which was open last. After a crime the picture is brought into view, because that is where it happened. */
(function () {
    'use strict';
    function shown() { return document.querySelector('.kind:not([hidden])'); }
    function keep() {
        var k = shown();
        if (k) { document.cookie = 'mcc_place=' + k.dataset.kind + ';path=/;max-age=604800;samesite=lax'; }
    }
    /** The open one's picture, in the middle of the row. */
    function centre(smooth) {
        var row = document.querySelector('.places'), a = row && row.querySelector('[aria-current]');
        if (a) { row.scrollTo({ left: a.offsetLeft - row.offsetLeft - (row.clientWidth - a.offsetWidth) / 2, behavior: smooth && !MCC.calm ? 'smooth' : 'auto' }); }
    }
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('.places a');
        if (!a || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
        var to = document.getElementById('kind-' + a.dataset.kind);
        if (!to) { return; }
        e.preventDefault();
        document.querySelectorAll('.kind').forEach(function (k) { k.hidden = k !== to; });
        document.querySelectorAll('.places a').forEach(function (x) { if (x === a) { x.setAttribute('aria-current', 'true'); } else { x.removeAttribute('aria-current'); } });
        keep();
        centre(true);
    });
    document.addEventListener('mcc:swap', function (e) {
        if (e.detail.nav || !document.querySelector('.kind')) { return; }
        keep();
        centre(false);
        var stage = document.querySelector('.kind:not([hidden]) .stage'), said = stage && stage.querySelector('[data-outcome]');
        if (!said) { return; }
        var box = stage.getBoundingClientRect(), top = window.innerWidth <= 900 ? 90 : 16;
        if (box.top < top || box.bottom > window.innerHeight - (window.innerWidth <= 900 ? 70 : 10)) {
            var quick = document.querySelector('.quick'), from = quick ? quick.getBoundingClientRect().top : box.top;
            window.scrollTo({ top: Math.max(0, from + window.scrollY - top - 6), behavior: MCC.calm ? 'auto' : 'smooth' });
        }
    });
    centre(false);
    keep();
})();
