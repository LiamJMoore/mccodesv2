/* The row of parts, where it is wider than a phone, opens at the one being looked at; and pressing a pin leaves you where you were. */
(function () {
    'use strict';
    var on = document.querySelector('.hub-tabs .on');
    if (on) { on.parentNode.scrollLeft = on.offsetLeft - 120; }
    var KEY = 'mcc-pin', kept = null, page = document.querySelector('.hubs');
    try { kept = JSON.parse(sessionStorage.getItem(KEY)); sessionStorage.removeItem(KEY); } catch (x) { /* private window */ }
    if (kept) {
        var b = Array.from(document.querySelectorAll('.pin button')).filter(function (n) { return n.value === kept.pin; })[0], said = document.querySelector('.page .outcome'), say = document.getElementById('mcc-say');
        if (say && said) { say.textContent = said.textContent; }
        if (b && b.getAttribute('aria-pressed') !== kept.was) { scrollTo(0, kept.y); b.focus({ preventScroll: true }); }      // if it was refused, the top of the page says why
    }
    if (page) {
        page.addEventListener('submit', function (e) {
            var b = e.target.querySelector('button');
            try { sessionStorage.setItem(KEY, JSON.stringify({ pin: b.value, was: b.getAttribute('aria-pressed'), y: scrollY })); } catch (x) { /* it goes to the top */ }
        });
    }
})();
