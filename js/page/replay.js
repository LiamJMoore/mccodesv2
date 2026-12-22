/* LMCodes: plays a film. Everything on the stage is a function of the time, so it can be stopped, dragged and played again.
   A kind of film sets window.MCC_FILMS[kind] = function (svg, show, tools) and returns {ms, at(t), marks: [[t, big]], say: [[t, text, tone]]}. */
(function () {
    'use strict';
    var films = window.MCC_FILMS = window.MCC_FILMS || {};
    var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion:reduce)').matches;
    function clamp(n, a, b) { return Math.max(a, Math.min(b, n)); }
    function ease(p) { p = clamp(p, 0, 1); return p * p * (3 - 2 * p); }
    function mix(a, b, p) { return a + (b - a) * p; }
    function set(el, k, v) { if (el && el.getAttribute(k) !== v) { el.setAttribute(k, v); } }
    function n(v) { return (Math.round(v * 100) / 100).toString(); }

    // ---- a fight
    var P = { rest: [55, -95, 42, -88, 0, 0, 0, 0], strike: [-4, 46, 42, -88, 4, 34, 0, 4], heavy: [14, 44, 30, -70, 9, 36, 0, 5], aim: [-14, 62, -6, 4, 6, 32, 0, 3],
        guard: [8, -108, 6, -104, -4, 0, 4, 0], reel: [84, -60, 70, -40, -19, -17, 0, -3], down: [130, -20, 80, 10, 0, 64, -6, -90],
        coil: [110, -130, 42, -88, -5, -7, 0, 0], lift: [-132, -45, 42, -88, -9, -6, 0, 0], look: [128, -128, -6, 4, 9, 0, 0, 0], duck: [55, -95, 42, -88, -13, -5, 6, 0] };
    var MOVES = { strike: [[0, 'rest'], [0.24, 'coil'], [0.48, 'strike'], [0.62, 'strike'], [1, 'rest']], heavy: [[0, 'rest'], [0.28, 'lift'], [0.46, 'lift'], [0.62, 'heavy'], [0.76, 'heavy'], [1, 'rest']],
        aim: [[0, 'rest'], [0.32, 'look'], [0.54, 'aim'], [0.68, 'aim'], [1, 'rest']], guard: [[0, 'rest'], [0.3, 'guard'], [0.8, 'guard'], [1, 'rest']] };
    var LANDS = { strike: 0.48, heavy: 0.62, aim: 0.54, guard: 0.4 };
    function between(a, b, p) { p = ease(p); return a.map(function (v, i) { return mix(v, b[i], p); }); }
    function along(track, p) {
        for (var i = 1; i < track.length; i++) {
            if (p <= track[i][0]) { return between(P[track[i - 1][1]], P[track[i][1]], (p - track[i - 1][0]) / (track[i][0] - track[i - 1][0])); }
        }
        return P.rest;
    }
    function man(g) {
        var j = ['up-f', 'lo-f', 'up-b', 'lo-b', 'torso', 'whole'].map(function (c) { return g.querySelector('.' + c); }), shade = g.querySelector('.shade');
        return function (p, breath) {
            for (var i = 0; i < 4; i++) { set(j[i], 'transform', 'rotate(' + n(p[i]) + ')'); }
            set(j[4], 'transform', 'translate(0 ' + n(breath) + ') rotate(' + n(p[4]) + ' 84 134)');
            set(j[5], 'transform', 'translate(' + n(p[5]) + ' ' + n(p[6]) + ') rotate(' + n(p[7]) + ' 62 186)');
            set(shade, 'rx', n(56 + 14 * Math.abs(p[7]) / 90));
        };
    }
    films.fight = function (svg, show) {
        var fig = { a: man(svg.querySelector('.fa')), d: man(svg.querySelector('.fd')) }, cam = svg.querySelector('.cam'), hit = svg.querySelector('.hit');
        var bars = {}, blows = show.blows, t = 500, each = clamp(52000 / Math.max(1, blows.length), 480, 1150), hp = { a: show.from.a, d: show.from.d }, marks = [], say = [];
        ['a', 'd'].forEach(function (s) { bars[s] = { was: svg.querySelector('.b-' + s + ' .was'), has: svg.querySelector('.b-' + s + ' .has') }; });
        blows.forEach(function (b, i) {
            var last = i === blows.length - 1;
            b.t0 = t; b.ms = last ? 1900 : each * (b.m === 'heavy' || b.m === 'aim' ? 1.2 : 1);
            b.hits = b.t0 + b.ms * LANDS[b.m]; b.foe = b.s === 'a' ? 'd' : 'a'; b.lands = b.m !== 'guard' && b.r !== 'miss';
            b.from = hp[b.foe];
            if (b.lands) { hp[b.foe] = b.hp; }
            b.big = last || b.r === 'crit';
            if (b.big || i === 0 || b.t !== blows[i - 1].t) { marks.push([b.t0, b.big]); }
            say.push([b.t0 + b.ms * 0.18, b.say, b.big ? 'big' : '']);
            t += b.ms + (blows[i + 1] && blows[i + 1].t !== b.t ? 260 : 40);
        });
        function bar(s, was, has) {
            var x = s === 'a' ? 60 : 680, w = 460 * has / 1000, v = 460 * Math.max(was, has) / 1000;
            set(bars[s].has, 'width', n(w)); set(bars[s].was, 'width', n(v));
            if (s === 'd') { set(bars[s].has, 'x', n(x + 460 - w)); set(bars[s].was, 'x', n(x + 460 - v)); }
        }
        return { ms: t + 1700, marks: marks, say: say, at: function (now) {
            var pose = { a: P.rest, d: P.rest }, was = { a: show.from.a, d: show.from.d }, has = { a: show.from.a, d: show.from.d }, zoom = 1 + 0.05 * Math.min(1, now / 9000), cx = 600, cy = 330, star = null, shake = 0;
            blows.forEach(function (b, i) {
                if (now < b.t0) { return; }
                var p = (now - b.t0) / b.ms, since = now - b.hits, last = i === blows.length - 1;
                if (p < 1) { pose[b.s] = along(MOVES[b.m], p); }
                if (since >= 0) {
                    if (b.lands) {
                        has[b.foe] = b.hp; was[b.foe] = mix(b.from, b.hp, ease((since - 260) / 420));
                        if (last && b.hp === 0) { pose[b.foe] = since < 260 ? between(P.rest, P.reel, since / 160) : between(P.reel, P.down, (since - 260) / 900); }
                        else if (since < 440) { pose[b.foe] = since < 130 ? between(P.rest, P.reel, since / 130) : between(P.reel, P.rest, (since - 130) / 310); }
                        if (since < 190) { star = [b.foe, 0.55 + since / 190 * (b.big ? 1.15 : 0.6), b.m]; shake = b.big || b.m === 'heavy' ? (1 - since / 190) * 9 : 0; }
                    } else if (b.r === 'miss' && since < 460) { pose[b.foe] = since < 180 ? between(P.rest, P.duck, since / 180) : between(P.duck, P.rest, (since - 180) / 280); }
                }
                if (b.big) {
                    var up = ease((now - b.t0) / (b.ms * 0.45)) * (last ? 1 : 1 - ease((now - b.hits - 260) / 500));
                    zoom += (last ? 0.3 : 0.16) * up; cx = mix(cx, b.foe === 'd' ? 690 : 510, up); cy = mix(cy, last && b.hp === 0 ? 392 : 340, up);
                }
            });
            ['a', 'd'].forEach(function (s) { fig[s](pose[s], pose[s] === P.down ? 0 : Math.sin(now / 480 + (s === 'a' ? 0 : 2)) * 1.4); bar(s, was[s], has[s]); });
            set(cam, 'transform', 'translate(' + n(600 + shake * Math.sin(now / 11)) + ' ' + n(330 + shake * Math.cos(now / 9)) + ') scale(' + n(zoom * 1000) / 1000 + ') translate(' + n(-cx) + ' ' + n(-cy) + ')');
            set(hit, 'opacity', star ? '1' : '0');
            if (star) { set(hit, 'transform', 'translate(' + (star[0] === 'd' ? 780 : 420) + ' ' + (star[2] === 'heavy' ? 300 : 330) + ') scale(' + n(star[1]) + ')'); }
        } };
    };

    // ---- a race
    films.race = function (svg, show) {
        var cars = [], dots = [], rows = show.rows, total = rows.map(function (r) { return r[0].reduce(function (a, b) { return a + b; }, 0); }), first = Math.min.apply(null, total);
        var scale = 25000 / first, S = 4300, line = svg.querySelector('.line'), long = line.getTotalLength ? line.getTotalLength() : 0, time = svg.querySelector('.time'), road = svg.querySelector('.road');
        var tilt = svg.querySelector('.tilt'), finish = svg.querySelector('.finish'), rain = svg.querySelector('.rain'), lag = Math.max.apply(null, total) - first;
        rows.forEach(function (r, i) {
            var g = svg.querySelector('[data-car="' + i + '"]'), m = /translate\([-\d.]+ ([-\d.]+)\) scale\(([-\d.]+)\)/.exec(g.getAttribute('transform'));
            cars.push({ g: g, bob: g.querySelector('.bob'), y: Number(m[1]), z: Number(m[2]) }); dots.push(svg.querySelector('[data-dot="' + i + '"]'));
        });
        function where(i, c) {                                  // how many roads this driver has done after c hundredths of a second
            var k, t = rows[i][0];
            for (k = 0; k < 5; k++) { if (c < t[k]) { return k + c / t[k]; } c -= t[k]; }
            return 5 + c / (t[4] * 1.1);
        }
        function gap(d) { return 640 * (1 - Math.exp(-Math.max(0, d) * 2.4)); }      // far behind is drawn nearer than it is, so that nobody is out of the picture
        function go(p) { return p < 0.35 ? p * p / 0.7 : p - 0.175; }      // away from a standing start
        var START = 700, says = [], marks = [], best, lead = 0;
        for (var k = 0; k < 5; k++) {
            best = Infinity;
            rows.forEach(function (r) { var c = 0; for (var j = 0; j < k; j++) { c += r[0][j]; } best = Math.min(best, c); });
            marks.push([START + best * scale, false]); says.push([START + best * scale + (k ? 0 : 500), show.lines[k], '']);
        }
        marks.push([START + first * scale, true]); says.push([START + first * scale + 200, show.lines[5], 'big']);
        return { ms: START + first * scale + Math.min(2600, lag * scale) + 2300, marks: marks, say: says, at: function (now) {
            var c = Math.max(0, now - START) / scale, at = rows.map(function (r, i) { return where(i, c); }), front = Math.max.apply(null, at), done = front >= 5;
            var cam = done ? 5 + (1 - Math.exp(-(front - 5) * 7)) * 0.03 : front, world = go(cam) * S, sec = clamp(Math.floor(front), 0, 4), part = front - sec;
            lead = done ? 820 : mix(560, 700, Math.min(1, front * 2));
            svg.querySelectorAll('[data-w]').forEach(function (g) {
                var w = Number(g.getAttribute('data-w')), f = { far: 0.06, near: 0.3, lamps: 1, dash: 1.25 }[g.getAttribute('class')];
                set(g, 'transform', 'translate(' + n(-((world * f) % w)) + ' 0)');
            });
            var line0 = (done ? 1040 : lead + 250) + (5 - cam) * S;              // the flag comes up as the front car's nose does
            set(finish, 'transform', 'translate(' + n(Math.min(2400, line0)) + ' 0)');
            cars.forEach(function (o, i) {
                var x = done ? line0 - 250 + (at[i] < 5 ? -gap(5 - at[i]) : (at[i] - 5) * 1500) : lead - gap(front - at[i]);
                var kind = show.roads[clamp(Math.floor(at[i]), 0, 4)], bump = now < START ? 0 : kind === 'Cobbles' ? Math.sin(now / 17 + i * 2) * 1.8 : Math.sin(now / 60 + i) * 0.7;
                var sway = kind === 'Bends' ? Math.sin(at[i] * 26) * 7 : kind === 'Hairpins' ? Math.sin(at[i] * 40) * 10 : 0;
                set(o.g, 'transform', 'translate(' + n(clamp(x, -420, 1600)) + ' ' + n(o.y + sway * Math.min(1, at[i])) + ') scale(' + o.z + ')');
                set(o.bob, 'transform', 'translate(0 ' + n(bump) + ')');
                if (dots[i] && long) { var q = clamp(at[i], 0, 5), s = Math.min(4, Math.floor(q)), pt = line.getPointAtLength(long * mix(show.share[s], show.share[s + 1], q - s)); set(dots[i], 'cx', n(pt.x)); set(dots[i], 'cy', n(pt.y)); }
            });
            var up = show.roads[sec] === 'Climb' && !done ? ease(part * 5) * ease((1 - part) * 5) : 0;
            set(tilt, 'transform', 'rotate(' + n(-4 * up) + ' 600 450)');
            if (rain) { set(rain, 'transform', 'translate(' + n(-(now / 2 % 40)) + ' ' + n(now * 0.9 % 60 - 30) + ')'); }
            var show_ = Math.min(c, first), m = Math.floor(show_ / 6000);
            time.textContent = m + ':' + ('0' + (Math.floor(show_ % 6000 / 10) / 10).toFixed(1)).slice(-4);
            road.textContent = show.roads[sec];
        } };
    };

    // ---- a big score
    films.score = function (svg, show) {
        var toks = {}, F = show.film, noise = svg.querySelector('.noise'), safe = svg.querySelector('.safe'), clock = svg.querySelector('.time'), t = 400, starts = [], say = [], marks = [];
        svg.querySelectorAll('[data-tok]').forEach(function (g) { toks[g.getAttribute('data-tok')] = g; });
        var by = {}, last = F[F.length - 1][0];
        show.lines.forEach(function (l) { var b = clamp(l[0], F[0][0], last); (by[b] = by[b] || []).push(l); });
        var hold = clamp((80000 - F.length * 700) / Math.max(1, show.lines.length), 900, 2400);
        F.forEach(function (f) {
            starts.push(t);
            var lines = by[f[0]] || [];
            lines.forEach(function (l, i) { say.push([t + 250 + i * hold, l[1], l[2]]); if (l[2] === 'big' || l[2] === 'bad') { if (!marks.length || marks[marks.length - 1][0] < t) { marks.push([t, l[2] === 'big']); } } });
            t += 700 + lines.length * hold;
        });
        function places(f) {                                    // where everybody stands in one frame
            var out = {}, room = {};
            function put(key, r) { var s = show.spots[r]; if (!s) { return; } (room[r] = room[r] || []).push(key); }
            Object.keys(f[3]).forEach(function (k) { if (f[3][k][0] === 'in') { put('m' + k, f[3][k][1]); } });
            Object.keys(f[4]).forEach(function (k) { put('g' + k, f[4][k][0]); });
            Object.keys(room).forEach(function (r) {
                var s = show.spots[r], step = Math.min(25, (s[2] - 24) / Math.max(1, room[r].length));
                room[r].forEach(function (key, i) { out[key] = [s[0] + (i - (room[r].length - 1) / 2) * step, s[1]]; });
            });
            return out;
        }
        var spots = F.map(places);
        return { ms: t + 1200, marks: marks, say: say, at: function (now) {
            var i = 0;
            while (i < F.length - 1 && now >= starts[i + 1]) { i++; }
            var f = F[i], g = F[Math.max(0, i - 1)], p = ease((now - starts[i]) / 620), a = spots[i], b = spots[Math.max(0, i - 1)];
            Object.keys(toks).forEach(function (k) {
                var to = a[k], from = b[k];
                set(toks[k], 'opacity', to ? (from ? (k[0] === 'g' && f[4][k.slice(1)][1] ? '.4' : '1') : n(p)) : (from ? n(1 - p) : '0'));
                to = to || from; from = from || to;
                if (to) { set(toks[k], 'transform', 'translate(' + n(mix(from[0], to[0], p)) + ' ' + n(mix(from[1], to[1], p)) + ')'); }
            });
            var loud = mix(g[1], f[1], p), m = 23 * 60 + Math.floor(mix(g[0], f[0], p) * 15);
            set(noise, 'width', n(2.3 * loud)); set(noise, 'fill', loud >= 60 ? '#EF6A62' : '#E3B53A'); set(safe, 'width', n(230 * mix(g[2], f[2], p)));
            clock.textContent = Math.floor(m / 60) % 24 + ':' + ('0' + m % 60).slice(-2);
        } };
    };

    // ---- anything else: its lines, over the city
    films.reel = function (svg, show) {
        var far = svg.querySelector('.far'), near = svg.querySelector('.near'), t = 200, say = [], marks = [];
        (show.shots || []).forEach(function (s) { say.push([t, s.say, s.tone || '']); marks.push([t, s.tone === 'big']); t += clamp(s.ms || 2600, 800, 8000); });
        return { ms: t + 600, marks: marks, say: say, at: function (now) { set(far, 'transform', 'translate(' + n(-now / t * 60) + ' 0)'); set(near, 'transform', 'translate(' + n(-now / t * 190) + ' 0)'); } };
    };

    // ---- the projector
    function clockOf(ms) { var s = Math.round(ms / 1000); return Math.floor(s / 60) + ':' + ('0' + s % 60).slice(-2); }
    function open(box) {
        var data = JSON.parse(box.getAttribute('data-film')), q = function (s) { return box.querySelector(s); };
        var film = (films[data.kind] || films.reel)(q('.stage'), data.show, { ease: ease, mix: mix, clamp: clamp, set: set });
        var bar = q('input'), out = q('output'), say = q('.say'), fin = q('.fin'), deck = q('.deck'), go = q('.go'), toggle = q('.toggle'), t = 0, on = false, was = 0, ended = false;
        go.hidden = deck.hidden = false;
        film.marks.forEach(function (m) { var i = document.createElement('i'); i.style.left = (m[0] / film.ms * 100) + '%'; if (m[1]) { i.className = 'big'; } q('.ticks').appendChild(i); });
        function draw() {
            var line = null, at = t;
            film.say.forEach(function (s) { if (s[0] <= t) { line = s; } });
            // somebody who has asked for less motion gets the same moments as stills
            if (calm) { at = 0; film.say.forEach(function (s, i) { var next = film.say[i + 1] ? film.say[i + 1][0] : film.ms; if (s[0] <= t) { at = Math.min(next - 1, s[0] + 900); } }); }
            film.at(at);
            if (say.textContent !== (line ? line[1] : '')) { say.textContent = line ? line[1] : ''; say.className = 'say ' + (line ? line[2] : ''); }
            bar.value = Math.round(t / film.ms * 1000); bar.style.setProperty('--at', (t / film.ms * 100) + '%');
            bar.setAttribute('aria-valuetext', clockOf(t) + ' of ' + clockOf(film.ms));
            out.textContent = clockOf(t) + ' / ' + clockOf(film.ms);
        }
        function state(v) { on = v; box.classList.toggle('playing', v); toggle.setAttribute('aria-label', v ? 'Pause' : 'Play'); }
        function end(v) { ended = v; fin.hidden = !v; }
        function tick(now) {
            if (!on || !box.isConnected) { return; }
            t = Math.min(film.ms, t + Math.min(100, now - was)); was = now;
            draw();
            if (t >= film.ms) { state(false); end(true); return; }
            requestAnimationFrame(tick);
        }
        function play() { if (on) { return; } if (t >= film.ms) { t = 0; } end(false); box.classList.add('rolling'); state(true); was = performance.now(); requestAnimationFrame(tick); }
        function flip() { if (on) { state(false); } else { play(); } }
        go.addEventListener('click', function () { t = 0; play(); toggle.focus({ preventScroll: true }); });
        toggle.addEventListener('click', flip);
        q('.again').addEventListener('click', function () { t = 0; play(); toggle.focus({ preventScroll: true }); });
        q('.screen').addEventListener('click', function (e) { if (!e.target.closest('a,button') && box.classList.contains('rolling') && !ended) { flip(); } });
        bar.addEventListener('input', function () { state(false); end(false); box.classList.add('rolling'); t = bar.value / 1000 * film.ms; draw(); });
        q('.wide').addEventListener('click', function () { if (document.fullscreenElement) { document.exitFullscreen(); } else if (box.requestFullscreen) { box.requestFullscreen(); } });
        if (!box.requestFullscreen) { q('.wide').hidden = true; }
        document.addEventListener('keydown', function (e) { if (e.key === ' ' && !e.target.closest('a,button,input,summary')) { e.preventDefault(); flip(); } });
        bar.value = 0; out.textContent = '0:00 / ' + clockOf(film.ms);
        // for tests and for anybody who wants to link to a moment: replay.php?k=...#t=12.5
        var to = /^#t=([\d.]+)$/.exec(location.hash);
        if (to) { t = clamp(Number(to[1]) * 1000, 0, film.ms); box.classList.add('rolling'); draw(); if (t >= film.ms) { end(true); } }
    }
    document.querySelectorAll('.cinema[data-film]').forEach(open);
})();
