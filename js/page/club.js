/* The sign follows what is chosen for it, before it is paid for. Without this script it is drawn when it is put up. */
(function () {
    'use strict';
    function draw(box) {
        var svg = box.querySelector('.sign'), at = function (n) { return box.querySelector('[data-sign="' + n + '"]:checked') || box.querySelector('[data-sign="' + n + '"]'); };
        if (!svg) { return; }
        var name = at('name').value.replace(/\s+/g, ' ').trim() || ' ', dead = Number(at('dead').value) || 0;
        var motif = at('motif').value, size = Math.floor(Math.min(at('frame').value === 'none' ? 118 : 90, Math.max(38, (motif === 'none' ? 700 : 610) / (name.length * 0.53))));
        svg.setAttribute('class', 'sign s-' + at('style').value);
        svg.style.setProperty('--neon', at('colour').value);
        svg.setAttribute('aria-label', name + ', in lights');
        svg.querySelectorAll('[data-frame]').forEach(function (g) { g.classList.toggle('no', g.getAttribute('data-frame') !== at('frame').value); });
        svg.querySelectorAll('[data-motif]').forEach(function (g) { g.classList.toggle('no', g.getAttribute('data-motif') !== motif); });
        svg.querySelectorAll('text').forEach(function (t) {
            t.setAttribute('font-size', size); t.setAttribute('x', motif === 'none' ? 450 : 484); t.setAttribute('y', 88 + Math.round(size * 0.34));
            t.textContent = '';
            if (dead > 0 && dead <= name.length) {
                var s = document.createElementNS('http://www.w3.org/2000/svg', 'tspan');
                s.setAttribute('class', 'dead'); s.textContent = name.charAt(dead - 1);
                t.append(name.slice(0, dead - 1), s, name.slice(dead));
            } else { t.textContent = name; }
        });
    }
    ['input', 'change'].forEach(function (on) {
        document.addEventListener(on, function (e) {
            var box = e.target.matches && e.target.matches('[data-sign]') && e.target.closest('.designer');
            if (box) { draw(box); }
        });
    });
})();
