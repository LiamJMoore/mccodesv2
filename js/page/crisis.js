/* LMCodes: the control room moves while you look at it: the lamps, the needle, the news and the board. The page itself is
   drawn afresh only when a front is held or the story moves on, so nothing you are about to press jumps away. */
(function () {
    'use strict';
    function check() {
        var root = document.querySelector('.cr.on[data-state]');
        if (!root || document.hidden || !window.fetch || document.querySelector('form.sending')) { return; }
        fetch('crisis.php?live=1', { credentials: 'same-origin' }).then(function (r) { return r.ok && !r.redirected ? r.json() : null; }).then(function (d) {
            if (!d || document.querySelector('.cr[data-state]') !== root) { return; }
            if (d.state !== root.getAttribute('data-state')) { window.MCC.refresh(); return; }
            var is = function (at, k) { return at.querySelector('[data-is="' + k + '"]'); }, set = function (el, v) { if (el && el.textContent !== v) { el.textContent = v; } };
            Object.keys(d.fronts).forEach(function (n) {
                var f = d.fronts[n];
                root.querySelectorAll('[data-front="' + n + '"]').forEach(function (el) {
                    el.className = el.className.replace(/\bs-\w+/, 's-' + f.tone);
                    set(is(el, 'share'), f.p + '%'); set(is(el, 'word'), f.word);
                    var arc = el.querySelector('.cr-arc'), bar = el.querySelector('.cr-bar i'), mark = el.querySelector('.cr-bar s');
                    if (arc) { arc.style.setProperty('--v', f.p); }
                    if (bar) { bar.style.setProperty('--v', f.p + '%'); bar.parentNode.setAttribute('aria-valuenow', f.p); }
                    if (mark) { mark.style.setProperty('--t', d.time + '%'); }
                });
            });
            var hand = root.querySelector('.cr-hand');
            if (hand) { hand.style.setProperty('--a', d.needle + 'deg'); }
            set(is(root, 'needle'), d.words); set(is(root, 'people'), d.people);
            ['log', 'board'].forEach(function (k) {
                var el = is(root, k);
                if (el && !el.contains(document.activeElement)) { el.innerHTML = d[k]; }        // our own server's HTML, escaped there
            });
        }).catch(function () { /* offline: try again next time */ });
    }
    setInterval(check, 15000);
    document.addEventListener('visibilitychange', check);
})();
