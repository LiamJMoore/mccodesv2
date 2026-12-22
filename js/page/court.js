/* LMCodes: in court, after something is said, the jury and the next thing to say are what matters: bring the outcome into view and read it from its heading. */
(function () {
    'use strict';
    document.addEventListener('mcc:swap', function () {
        var now = document.querySelector('.law [data-now]'), court = document.querySelector('.law .court');
        if (!now) { return; }
        now.focus({ preventScroll: true });
        var box = court && court.querySelector('.box');
        if (box && box.getBoundingClientRect().top < 0) { box.scrollIntoView({ block: 'start' }); }
    });
})();
