/* The stock market: another company or another range without leaving the page, and the price under the finger. */
(function () {
    'use strict';
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[data-floor]');
        if (!a || !window.MCC || e.ctrlKey || e.metaKey || e.shiftKey || e.button) { return; }
        e.preventDefault();
        var strip = document.querySelector('.board'), at = strip ? strip.scrollLeft : 0;
        Promise.resolve(MCC.refresh(a.href)).then(function () {
            strip = document.querySelector('.board');
            if (strip) { strip.scrollLeft = at; }
        });
    });
    // the address keeps up with what is on the page, so a refresh or a shared link shows the same company
    document.addEventListener('mcc:swap', function (e) { if (/stocks\.php\?s=/.test(e.detail.url || '')) { history.replaceState(null, '', e.detail.url); } });
    function read(e) {
        var c = e.target.closest && e.target.closest('.chart[data-points]');
        document.querySelectorAll('.chart.reading').forEach(function (o) { if (o !== c) { stop(o); } });
        if (!c) { return; }
        var p = c.points || (c.points = JSON.parse(c.dataset.points)), svg = Array.from(c.querySelectorAll('svg')).filter(function (v) { return v.getBoundingClientRect().width; })[0];
        if (!svg) { return; }
        var box = svg.dataset.box.split(',').map(Number), r = svg.getBoundingClientRect(), k = svg.viewBox.baseVal.width / r.width;
        var t0 = p[0][0], t1 = p[p.length - 1][0], want = t0 + (t1 - t0) * Math.max(0, Math.min(1, ((e.clientX - r.left) * k - box[0]) / box[2])), near = p[0];
        p.forEach(function (q) { if (Math.abs(q[0] - want) < Math.abs(near[0] - want)) { near = q; } });
        var x = box[0] + box[2] * (near[0] - t0) / (t1 - t0), y = box[1] + box[3] * (1 - (near[1] - c.dataset.min) / (c.dataset.max - c.dataset.min)), g = svg.querySelector('.read'), o = c.querySelector('.readout');
        g.removeAttribute('hidden');
        g.querySelector('path').setAttribute('transform', 'translate(' + x + ' 0)');
        g.querySelector('circle').setAttribute('cx', x);
        g.querySelector('circle').setAttribute('cy', y);
        o.textContent = '$' + near[1].toLocaleString('en') + ', ' + new Date(near[0] * 1000).toLocaleString('en-GB', +c.dataset.days > 7 ? { day: 'numeric', month: 'short' } : { weekday: 'short', hour: '2-digit', minute: '2-digit' });
        o.style.left = Math.max(0, Math.min(r.width - o.offsetWidth, x / k - o.offsetWidth / 2)) + 'px';
        c.classList.add('reading');
    }
    function stop(c) { c.classList.remove('reading'); c.querySelectorAll('.read').forEach(function (g) { g.setAttribute('hidden', ''); }); }
    document.addEventListener('pointermove', read);
    document.addEventListener('pointerdown', read);
})();
