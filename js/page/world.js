/* LMCodes: the map of the world (engine/mods/EyeView.php). The page is whole without it. It switches layers, winds the clock by asking for the
   pieces of another hour, and moves what moves. It never asks on a clock: the live channel says when a new hour has been counted. */
(function () {
    'use strict';
    var root = document.getElementById('ey');
    if (!root) { return; }
    var KEY = 'mcc-eye-layers', kept = {}, order = [], asked = 0, timer = 0, playing = 0, frame = 0, turn = 0, air = [], range = document.getElementById('ey-at'), at = range ? +range.value : 0, late = false;
    var page = root.dataset.page, last = +root.dataset.last, now = Date.now();
    function is(k) { return root.querySelector('[data-is="' + k + '"]'); }
    function all(q) { return Array.prototype.slice.call(root.querySelectorAll(q)); }
    function calm() { return window.MCC && window.MCC.calm; }
    function put(k, html) { var el = is(k); if (el) { el.innerHTML = html; } }

    // ---- layers
    var boxes = all('.ey-layers input');
    function layers() {
        root.classList.toggle('many', boxes.filter(function (b) { return b.checked; }).length > 5);
        boxes.forEach(function (b) { root.classList.toggle('on-' + b.value, b.checked); });
        dots();
    }
    try {
        var had = JSON.parse(localStorage.getItem(KEY));
        if (Array.isArray(had)) { boxes.forEach(function (b) { b.checked = had.indexOf(b.value) >= 0; }); }
    } catch (e) { /* private window */ }
    boxes.forEach(function (b) {
        b.addEventListener('change', function () {
            layers();
            try { localStorage.setItem(KEY, JSON.stringify(boxes.filter(function (x) { return x.checked; }).map(function (x) { return x.value; }))); } catch (e) { /* as above */ }
        });
    });

    // ---- what moves: a few dots along each way that was taken, more of them where more people went
    var moving = [];
    function dots() {
        all('.ey-dot').forEach(function (d) { d.remove(); });
        moving = [];
        if (calm() || !root.classList.contains('on-ways')) { return; }
        all('.ey-way').forEach(function (way) {
            var n = Math.min(4, Math.ceil(+way.dataset.n / 4)), long = way.getTotalLength();
            for (var i = 0; i < n && moving.length < 90; i++) {
                var c = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
                c.setAttribute('class', 'ey-dot'); c.setAttribute('r', way.classList.contains('air') ? 5 : 4);
                way.parentNode.appendChild(c);
                moving.push({ el: c, way: way, long: long, from: (i + Math.random() * 0.6) / n, took: 9000 + long * 22 });
            }
        });
        if (!frame) { frame = requestAnimationFrame(step); }
    }
    function step(t) {
        frame = 0;
        if (!root.isConnected || document.hidden || !moving.length) { return; }
        moving.forEach(function (m) {
            var p = m.way.getPointAtLength(((t / m.took + m.from) % 1) * m.long);
            m.el.setAttribute('transform', 'translate(' + p.x.toFixed(1) + ' ' + p.y.toFixed(1) + ')');
        });
        frame = requestAnimationFrame(step);
    }
    // the Night Mail keeps its own time: where it was when the page was drawn, and how long it has left
    function train() {
        var g = root.querySelector('.ey-train');
        if (!g) { return; }
        var gone = (Date.now() - now) / 1000, part = +g.dataset.part, rest = +g.dataset.left, run = Math.max(0, gone - g.dataset.wait);
        var at = rest > 0 ? Math.min(1, part + (1 - part) * run / rest) : 1, way = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        way.setAttribute('d', g.dataset.d);
        var long = way.getTotalLength(), p = way.getPointAtLength(at * long), q = way.getPointAtLength(Math.min(long, at * long + 4)), o = way.getPointAtLength(Math.max(0, at * long - 4));
        g.setAttribute('transform', 'translate(' + p.x.toFixed(1) + ' ' + p.y.toFixed(1) + ') rotate(' + (Math.atan2(q.y - o.y, q.x - o.x) * 180 / Math.PI).toFixed(1) + ')');
        g.classList.toggle('in', at >= 1);
    }
    // more ways, drawn over those of the last hour
    function fly() {
        all('.ey-way.air').forEach(function (w) { w.remove(); });
        var g = root.querySelector('.ey-now .l-ways');
        air.forEach(function (w) {
            var p = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            p.setAttribute('class', 'ey-way air'); p.setAttribute('d', w[0]); p.dataset.n = w[1];
            if (g) { g.appendChild(p); }
        });
        dots();
    }
    document.addEventListener('ey:air', function (e) { air = e.detail; fly(); });

    // ---- the clock
    function chart(which) { return root.querySelector('.ey-' + which + ' .ey-chart'); }
    function latest(d) {
        var g = root.querySelector('.ey-train'), x = chart('now').scrollLeft;
        put('nowwhen', d.when); put('nowmap', d.map); put('nowsum', d.sum);
        if (g) { root.querySelector('.ey-now svg').appendChild(g); }
        chart('now').scrollLeft = x;
    }
    function show(d) {
        if (!d || !d.map) { return; }
        var stood = range ? range.getBoundingClientRect().top : 0, had = chart('then'), was = had && !root.querySelector('.ey-then').hidden ? had.scrollLeft : chart('now').scrollLeft;
        if (d.then) {
            put('when', d.when); put('map', d.map); put('sum', d.sum);
        } else {
            latest(d);
        }
        at = d.hour;
        if (range) { range.setAttribute('aria-valuetext', d.when); }
        put('words', d.words); put('feed', d.feed); put('feedwhen', d.when);
        is('said').textContent = d.then ? 'Showing ' + d.when : 'Showing now, ' + d.when;
        root.classList.toggle('two', d.then);
        root.querySelector('.ey-then').hidden = !d.then;
        all('[data-now]').forEach(function (x) { if (!d.then && x === document.activeElement) { range.focus({ preventScroll: true }); } x.hidden = !d.then; });
        if (d.then) { chart('then').scrollLeft = was; }
        // the second map came or went above the slider: keep it under the finger
        if (range && !root.classList.contains('big')) { scrollBy({ top: range.getBoundingClientRect().top - stood, behavior: 'instant' }); }
        fly();
    }
    function lost(mine) {
        stop();
        if (mine !== asked || !root.isConnected) { return; }
        if (range) { range.value = at; }
        if (window.MCC && window.MCC.note) { window.MCC.note('That hour would not come. Try it again.'); }
    }
    function load(hour, done) {
        var mine = ++asked;
        if (kept[hour]) { show(kept[hour]); if (done) { done(); } return; }
        fetch(page + '?live=1&at=' + hour, { credentials: 'same-origin' }).then(function (r) { return r.ok && !r.redirected ? r.json() : null; }).then(function (d) {
            if (!d || !d.map) { lost(mine); return; }
            kept[hour] = d; order.push(hour);
            if (order.length > 120) { delete kept[order.shift()]; }
            if (mine === asked && root.isConnected) { show(d); if (done) { done(); } }
        }).catch(function () { lost(mine); });
    }
    function go(hour, done) {
        hour = Math.max(+range.min, Math.min(last, hour));
        range.value = hour;
        clearTimeout(timer);
        timer = setTimeout(function () { load(hour, done); }, done ? 0 : 160);
    }
    function stop() {
        clearTimeout(playing); playing = 0;
        var b = root.querySelector('[data-play]');
        if (b) { b.textContent = 'Play'; b.setAttribute('aria-pressed', 'false'); }
    }
    function play() {
        var by = Math.max(1, Math.round((last - range.min) / 72));
        function on() {
            if (!root.isConnected || !playing) { return; }
            if (+range.value >= last || document.hidden) { stop(); return; }
            go(+range.value + by, function () { if (playing) { playing = setTimeout(on, 850); } });
        }
        if (+range.value >= last) { range.value = range.min; }
        var b = root.querySelector('[data-play]');
        b.textContent = 'Stop'; b.setAttribute('aria-pressed', 'true');
        playing = 1; on();
    }
    if (range) {
        range.addEventListener('input', function () { stop(); go(+range.value); });
        range.form.addEventListener('submit', function (e) { e.preventDefault(); stop(); go(+range.value); });
        root.querySelector('[data-go]').hidden = true;
        all('[data-step]').forEach(function (b) { b.hidden = false; b.addEventListener('click', function () { stop(); go(+range.value + (+b.dataset.step)); }); });
        var p = root.querySelector('[data-play]');
        p.hidden = false;
        p.addEventListener('click', function () { if (playing) { stop(); } else { play(); } });
        all('[data-now]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); stop(); go(last); }); });
    }
    // another hour has been counted
    document.addEventListener('mcc:key', function (e) {
        if (!root.isConnected || +root.dataset.rev === e.detail) { return; }
        root.dataset.rev = e.detail;
        if (document.hidden) { late = true; } else { newest(); }
    });
    function newest() {
        late = false;
        fetch(page + '?live=1', { credentials: 'same-origin' }).then(function (r) { return r.ok && !r.redirected ? r.json() : null; }).then(function (d) {
            if (!d || !d.last || !root.isConnected) { return; }
            var there = !range || +range.value >= last;
            last = d.last; kept = {}; order = [];
            if (range) { range.max = last; if (there) { range.value = last; } }
            if (there) { show(d); } else { latest(d); fly(); }
        }).catch(function () { /* next hour, then */ });
    }

    // ---- the second monitor: the map as large as it goes, and each thing worth looking at in its turn
    var big = root.querySelector('[data-big]');
    function look() {
        clearTimeout(turn);
        all('.look').forEach(function (x) { x.classList.remove('look'); });
        if (!root.isConnected || !root.classList.contains('big')) { return; }
        var list = all('.ey-feed li'), n = (+root.dataset.look || 0) % Math.max(1, list.length), li = list[n], a = li && li.querySelector('[data-city]');
        if (li) { li.classList.add('look'); if (matchMedia('(min-width:1000px)').matches) { li.scrollIntoView({ block: 'nearest' }); } }
        if (a) { all('.ey-pin[data-city="' + a.dataset.city + '"]').forEach(function (x) { x.classList.add('look'); }); }
        root.dataset.look = n + 1;
        turn = setTimeout(look, 12000);
    }
    // what is behind the big screen is not there for the keyboard either
    function aside(on) {
        if (!on) { document.querySelectorAll('[data-ey-aside]').forEach(function (x) { x.inert = false; x.removeAttribute('data-ey-aside'); }); return; }
        for (var el = root; el.parentElement && el !== document.body; el = el.parentElement) {
            Array.prototype.forEach.call(el.parentElement.children, function (x) { if (x !== el && !x.inert && !/^(SCRIPT|STYLE|LINK)$/.test(x.tagName)) { x.inert = true; x.setAttribute('data-ey-aside', ''); } });
        }
    }
    function wide(on) {
        root.classList.toggle('big', on);
        document.documentElement.classList.toggle('ey-wide', on);
        aside(on);
        big.setAttribute('aria-pressed', on ? 'true' : 'false');
        big.lastChild.textContent = on ? 'Leave the big screen' : 'Big screen';
        look();
    }
    big.hidden = false;
    big.addEventListener('click', function () {
        var on = !root.classList.contains('big');
        wide(on);
        if (on && root.requestFullscreen) { root.requestFullscreen().catch(function () { /* it fills the window all the same */ }); } else if (!on && document.fullscreenElement) { document.exitFullscreen(); }
    });
    document.addEventListener('fullscreenchange', function () { if (!document.fullscreenElement && root.classList.contains('big')) { wide(false); } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && root.classList.contains('big')) { wide(false); } });

    document.addEventListener('visibilitychange', function () { if (!document.hidden) { if (late && root.isConnected) { newest(); } train(); if (!frame) { frame = requestAnimationFrame(step); } } });
    document.addEventListener('mcc:leave', function () { stop(); clearTimeout(turn); clearTimeout(timer); cancelAnimationFrame(frame); moving = []; aside(false); document.documentElement.classList.remove('ey-wide'); });
    root.classList.add('js');
    root.querySelector('.ey-layers').hidden = false;
    layers(); train();
    setInterval(function () { if (!document.hidden && root.isConnected) { train(); } }, 5000);
}());
