/* Harrow Cross v4: after a step or a choice, the new scene is brought into view and read out from its heading. The streets and the chase share this. */
(function () {
    'use strict';
    document.addEventListener('mcc:swap', function () {
        var h = document.querySelector('[data-now]'), view = document.querySelector('.street-view');
        if (h) { h.focus({ preventScroll: true }); }
        if (view && view.getBoundingClientRect().top < 0) { view.scrollIntoView({ block: 'start' }); }
    });
})();
