/* The crest changes as you choose. The parts are already on the page: each choice carries its own path. */
(function () {
    'use strict';
    function draw() {
        var form = document.querySelector('form.engrave'), svg = form && form.querySelector('.crest');
        if (!svg) { return; }
        var on = function (n) { return form.querySelector('input[name="' + n + '"]:checked'); };
        var path = function (n) { return on(n).parentNode.querySelector('path').getAttribute('d'); };
        var ink = function (n) { return on(n).parentNode.querySelector('i').style.background; };
        if (!on('shape') || !on('a') || !on('b') || !on('field') || !on('charge')) { return; }
        svg.querySelector('clipPath path').setAttribute('d', path('shape'));
        svg.querySelector('.c-s').setAttribute('d', path('shape'));
        svg.querySelector('.c-a').setAttribute('fill', ink('a'));
        svg.querySelector('.c-b').setAttribute('fill', ink('b'));
        svg.querySelector('.c-b').setAttribute('d', path('field'));
        svg.querySelector('.c-c').setAttribute('d', path('charge'));
    }
    document.addEventListener('change', function (e) { if (e.target.closest && e.target.closest('form.engrave')) { draw(); } });
})();
