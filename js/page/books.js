/* The books: the figure under the finger, or a point at a time with the arrow keys. */
(function () {
    'use strict';
    function show(c, i) {
        var p = c.points, svg = Array.from(c.querySelectorAll('svg')).filter(function (v) { return v.getBoundingClientRect().width; })[0];
        if (!svg) { return; }
        c.at = i = Math.max(0, Math.min(p.length - 1, i));
        var box = svg.dataset.box.split(',').map(Number), r = svg.getBoundingClientRect(), k = svg.viewBox.baseVal.width / r.width, span = c.dataset.x.split(',').map(Number);
        var x = box[0] + box[2] * (p[i][0] - span[0]) / (span[1] - span[0]), y = box[1] + box[3] * (1 - (p[i][1] - c.dataset.min) / (c.dataset.max - c.dataset.min)), g = svg.querySelector('.read'), o = c.querySelector('.readout');
        g.removeAttribute('hidden');
        g.querySelector('path').setAttribute('transform', 'translate(' + x + ' 0)');
        g.querySelector('circle').setAttribute('cx', x);
        g.querySelector('circle').setAttribute('cy', y);
        o.textContent = (p[i][1] < 0 ? '-$' : '$') + Math.abs(p[i][1]).toLocaleString('en') + ', ' + (i === p.length - 1 ? 'now' : p[i][2]);
        o.style.left = Math.max(0, Math.min(r.width - o.offsetWidth, x / k - o.offsetWidth / 2)) + 'px';
        c.classList.add('reading');
    }
    function chart(e) {
        var c = e.target.closest && e.target.closest('.ln[data-points]');
        document.querySelectorAll('.ln.reading').forEach(function (o) {
            if (o !== c && o !== document.activeElement) { o.classList.remove('reading'); o.querySelectorAll('.read').forEach(function (g) { g.setAttribute('hidden', ''); }); }
        });
        if (c && !c.points) { c.points = JSON.parse(c.dataset.points); }
        return c;
    }
    function read(e) {
        var c = chart(e);
        if (!c) { return; }
        var svg = Array.from(c.querySelectorAll('svg')).filter(function (v) { return v.getBoundingClientRect().width; })[0], box = svg.dataset.box.split(',').map(Number), r = svg.getBoundingClientRect();
        var span = c.dataset.x.split(',').map(Number), want = span[0] + (span[1] - span[0]) * ((e.clientX - r.left) * svg.viewBox.baseVal.width / r.width - box[0]) / box[2], near = 0;
        c.points.forEach(function (q, i) { if (Math.abs(q[0] - want) < Math.abs(c.points[near][0] - want)) { near = i; } });
        show(c, near);
    }
    document.addEventListener('pointermove', read);
    document.addEventListener('pointerdown', read);
    document.addEventListener('focusin', function (e) { var c = chart(e); if (c === e.target) { show(c, c.points.length - 1); } });
    document.addEventListener('keydown', function (e) {
        var c = e.target.matches && e.target.matches('.ln[data-points]') ? chart(e) : null, by = { ArrowLeft: -1, ArrowRight: 1, Home: -1e9, End: 1e9 }[e.key];
        if (c && by) { e.preventDefault(); show(c, (c.at === undefined ? c.points.length - 1 : c.at) + by); }
    });
})();
