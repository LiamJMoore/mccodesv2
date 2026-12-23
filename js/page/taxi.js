/* LMCodes: cabs. The fare on each button follows the district that is chosen; after each answer the new scene comes into view and is read from its heading. */
(function () {
    'use strict';
    function fares() {
        var on = document.querySelector('.cab-where input:checked');
        if (!on) { return; }
        document.querySelectorAll('[data-fares]').forEach(function (el) {
            var all = JSON.parse(el.dataset.fares);
            el.textContent = all[on.dataset.far] || el.textContent;
        });
    }
    document.addEventListener('change', function (e) { if (e.target.closest && e.target.closest('.cab-where')) { fares(); } });
    document.addEventListener('mcc:swap', function () {
        var h = document.querySelector('.cabs [data-now]'), view = document.querySelector('.cab-view');
        fares();
        if (h) { h.focus({ preventScroll: true }); }
        if (view && view.getBoundingClientRect().top < 0) { view.scrollIntoView({ block: 'start' }); }
    });
    fares();
})();
