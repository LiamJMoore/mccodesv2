/* The Lock-up: plays a finished race back along the course. The server has already decided it; the times and the result
   are in the page, and are simply covered up until the markers have run. With no script, or with reduced motion asked
   for, the result is shown at once. */
(function () {
    'use strict';
    var LAST = 9500;                            // how long the slowest driver takes to come home, in milliseconds
    var token = 0;

    function start(run, again) {
        var data, line = run.querySelector('.whole'), end = run.querySelector('.run-end'), button = run.querySelector('[data-run-again]');
        try { data = JSON.parse(run.getAttribute('data-run')); } catch (e) { return; }
        if (!line || !line.getTotalLength || (window.MCC && MCC.calm)) { finish(run, end, button, again); return; }
        var mine = ++token, length = line.getTotalLength(), dots = {}, rows = {}, began = null;
        run.querySelectorAll('[data-driver]').forEach(function (d) { dots[d.getAttribute('data-driver')] = d; });
        run.querySelectorAll('[data-row]').forEach(function (r) { rows[r.getAttribute('data-row')] = r; });
        // when each driver reaches the end of each section
        var at = data.times.map(function (t) { var sum = 0; return [0].concat(t.map(function (x) { sum += x; return sum; })); });
        var slowest = Math.max.apply(null, at.map(function (a) { return a[5]; }));
        run.classList.add('live');
        run.querySelectorAll('[data-sec],[data-total]').forEach(function (x) { x.classList.add('wait'); });
        end.hidden = true;
        button.hidden = false; button.textContent = 'Skip to the end';
        button.onclick = function () { token += 1; settle(); };
        var top = run.getBoundingClientRect().top, clear = window.innerWidth <= 900 ? 110 : 20;
        if (top < clear || top > clear + 120) { window.scrollTo({ top: top + window.scrollY - clear, behavior: 'smooth' }); }

        function settle() {
            data.times.forEach(function (t, i) { place(i, 1); });
            finish(run, end, button, again);
        }
        function place(i, share) {
            var p = line.getPointAtLength(length * share), side = (i - 1.5) * 3;       // a little apart, so level drivers can both be seen
            dots[i].setAttribute('transform', 'translate(' + (p.x + side).toFixed(1) + ' ' + (p.y + side).toFixed(1) + ')');
        }
        function frame(now) {
            if (mine !== token || !run.isConnected) { return; }
            if (began === null) { began = now + 500; }
            var t = Math.max(0, now - began) / LAST * slowest, home = 0;
            at.forEach(function (a, i) {
                var k = 0;
                while (k < 5 && t >= a[k + 1]) { k += 1; }
                place(i, k === 5 ? 1 : data.share[k] + (data.share[k + 1] - data.share[k]) * (t - a[k]) / (a[k + 1] - a[k]));
                rows[i].querySelectorAll('[data-sec]').forEach(function (x) { if (parseInt(x.getAttribute('data-sec'), 10) < k) { x.classList.remove('wait'); } });
                if (k === 5) { home += 1; rows[i].querySelector('[data-total]').classList.remove('wait'); }
            });
            order(run, rows, at, t);
            if (home === at.length) { settle(); return; }
            requestAnimationFrame(frame);
        }
        requestAnimationFrame(frame);
    }

    /** Put the list in running order: by sections done, then by who is further through the one they are in. */
    function order(run, rows, at, t) {
        var done = at.map(function (a, i) {
            var k = 0;
            while (k < 5 && t >= a[k + 1]) { k += 1; }
            return { i: i, far: k === 5 ? 10 - a[5] / 1e6 : k + (t - a[k]) / (a[k + 1] - a[k]) };
        }).sort(function (a, b) { return b.far - a.far; });
        var list = run.querySelector('.times');
        done.forEach(function (d, n) { if (list.children[n] !== rows[d.i]) { list.insertBefore(rows[d.i], list.children[n]); } });
    }

    function finish(run, end, button, again) {
        run.classList.remove('live');
        run.querySelectorAll('.wait').forEach(function (x) { x.classList.remove('wait'); });
        // the list as the server wrote it is the result: sort by the total
        var data = JSON.parse(run.getAttribute('data-run')), list = run.querySelector('.times');
        data.times.map(function (t, i) { return { i: i, sum: t.reduce(function (a, b) { return a + b; }, 0) }; }).sort(function (a, b) { return a.sum - b.sum; })
            .forEach(function (d) { list.appendChild(run.querySelector('[data-row="' + d.i + '"]')); });
        end.hidden = false;
        if (window.MCC && MCC.calm) { button.hidden = true; } else { button.hidden = false; button.textContent = 'Watch again'; button.onclick = function () { start(run, true); }; }
        var card = end.querySelector('[data-late]');
        if (card && !again) {
            end.classList.add('in');
            card.classList.add('fresh');
            if (window.MCC) { MCC.play(card.getAttribute('data-late')); }
            var over = card.getBoundingClientRect().bottom - window.innerHeight + (window.innerWidth <= 900 ? 80 : 20);
            if (over > 0) { window.scrollBy({ top: over, behavior: window.MCC && MCC.calm ? 'auto' : 'smooth' }); }
        }
    }

    /** Only a race just run plays by itself; one looked up later waits for the button. */
    function look(root, fresh) {
        root.querySelectorAll('[data-run]').forEach(function (run) {
            if (fresh) { start(run, false); return; }
            var button = run.querySelector('[data-run-again]');
            if (window.MCC && MCC.calm) { return; }
            button.hidden = false; button.textContent = 'Watch it';
            button.onclick = function () { start(run, true); };
        });
    }
    document.addEventListener('mcc:swap', function (e) { look(e.detail.root, true); });
    look(document, false);
}());
