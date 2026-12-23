/* Your gang: the emblem is redrawn as its parts are chosen, from the pictures on the choices themselves. Without this the
   choices still work, and the new emblem shows once it is saved. */
(function () {
    'use strict';
    var NS = 'http://www.w3.org/2000/svg';
    function draw(form) {
        var box = form.querySelector('[data-crest]');
        var on = function (n) { var i = form.querySelector('[name=' + n + ']:checked'); return i && i.nextElementSibling; };
        var shape = on('shape'), field = on('field'), mark = on('mark'), charge = on('charge');
        if (!box || !shape || !field || !mark || !charge) { return; }
        var f = field.querySelector('.sw').style.backgroundColor, m = mark.querySelector('.sw').style.backgroundColor;
        var svg = document.createElementNS(NS, 'svg'), back = shape.querySelector('path').cloneNode(), on_it = charge.querySelector('svg > *').cloneNode(true);
        svg.setAttribute('class', 'crest'); svg.setAttribute('viewBox', '0 0 64 72'); svg.setAttribute('width', 96); svg.setAttribute('height', 108); svg.setAttribute('aria-hidden', 'true');
        back.setAttribute('fill', f); back.setAttribute('stroke', m); back.setAttribute('stroke-width', 3);
        on_it.setAttribute('fill', m);
        svg.appendChild(back); svg.appendChild(on_it);
        box.replaceChildren(svg);
    }
    // on a phone the tabs run off the side: bring the one that is open into view
    function tabs() { var t = document.querySelector('.yg .tabs'), on = t && t.querySelector('.on'); if (on) { t.scrollLeft = on.offsetLeft - t.offsetLeft - 60; } }
    document.addEventListener('mcc:swap', tabs);
    tabs();
    document.addEventListener('change', function (e) { var f = e.target.closest && e.target.closest('form.yg-emblem'); if (f) { draw(f); }
        if (e.target.dataset && e.target.dataset.light) { e.target.closest('[data-banner]').style.cssText = e.target.dataset.light; } });
})();
