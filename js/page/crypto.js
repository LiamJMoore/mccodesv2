/* The coin exchange: another coin or another range without leaving the page, and the candle under the finger. */
(function () {
    'use strict';
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[data-cx]');
        if (!a || !window.MCC || e.ctrlKey || e.metaKey || e.shiftKey || e.button) { return; }
        e.preventDefault();
        var strip = document.querySelector('.cx-board'), at = strip ? strip.scrollLeft : 0;
        Promise.resolve(MCC.refresh(a.href)).then(function () {
            strip = document.querySelector('.cx-board');
            if (strip) { strip.scrollLeft = at; }
        });
    });
    document.addEventListener('mcc:swap', function (e) { if (/crypto\.php\?c=/.test(e.detail.url || '')) { history.replaceState(null, '', e.detail.url); } });
    function money(n) { return '$' + n.toLocaleString('en', n >= 1000 ? { maximumFractionDigits: 0 } : (n >= 1 ? { minimumFractionDigits: 2, maximumFractionDigits: 2 } : { maximumFractionDigits: 5 })); }
    function read(e) {
        var c = e.target.closest && e.target.closest('.cc[data-points]');
        document.querySelectorAll('.cc.reading').forEach(function (o) { if (o !== c) { o.classList.remove('reading'); o.querySelectorAll('.read').forEach(function (g) { g.setAttribute('hidden', ''); }); } });
        if (!c) { return; }
        var p = c.points || (c.points = JSON.parse(c.dataset.points)), svg = Array.from(c.querySelectorAll('svg')).filter(function (v) { return v.getBoundingClientRect().width; })[0];
        if (!svg) { return; }
        var span = Number(c.dataset.span), box = svg.dataset.box.split(',').map(Number), r = svg.getBoundingClientRect(), k = svg.viewBox.baseVal.width / r.width;
        var t0 = p[0][0], t1 = p[p.length - 1][0] + span, want = t0 + (t1 - t0) * Math.max(0, Math.min(1, ((e.clientX - r.left) * k - box[0]) / box[2])), near = p[0];
        p.forEach(function (q) { if (Math.abs(q[0] + span / 2 - want) < Math.abs(near[0] + span / 2 - want)) { near = q; } });
        var x = box[0] + box[2] * (near[0] + span / 2 - t0) / (t1 - t0), g = svg.querySelector('.read'), o = c.querySelector('.readout');
        g.removeAttribute('hidden');
        g.setAttribute('transform', 'translate(' + x + ' 0)');
        o.textContent = new Date(near[0] * 1000).toLocaleString('en-GB', { weekday: 'short', hour: '2-digit', minute: '2-digit' }) + ': ' + money(near[4]) + ', between ' + money(near[3]) + ' and ' + money(near[2]);
        o.style.left = Math.max(0, Math.min(r.width - o.offsetWidth, x / k - o.offsetWidth / 2)) + 'px';
        c.classList.add('reading');
    }
    // bringing coins back: an amount typed in is that much, and not all of it
    // and while something is being typed, no clock may fetch the page again and wipe it
    document.addEventListener('input', function (e) { document.querySelectorAll('[data-reload]').forEach(function (c) { c.removeAttribute('data-reload'); }); if (e.target.name === 'sum' && e.target.form && e.target.form.elements.whole) { e.target.form.elements.whole.checked = false; } });
    document.addEventListener('pointermove', read);
    document.addEventListener('pointerdown', read);
})();
