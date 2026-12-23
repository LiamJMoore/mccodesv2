/* LMCodes: the Drafting Room, a night: moves go to the server, which plays them and says what can be seen. And a night that has been, watched again. The rules
   are not in here. A route can be drawn with a finger or picked by pressing a square; it is sent in one piece, the server walks it as far as it is
   wise to, and what it saw on the way is played back here. Without this file a night is still played, with the buttons, a page at a time. Fetched by js/page/vaults.js. */
(function () {
    'use strict';
    var kit = window.MCC && window.MCC.drafts;
    if (!kit || !kit.start('play')) { return; }
    var W = kit.W, $ = kit.$, data = kit.data, next = kit.next, px = kit.px, py = kit.py, cells = kit.cells, layer = kit.layer, make = kit.make, use = kit.use, fill = kit.fill, under = kit.under, post = kit.post, stand = kit.stand, token = kit.token, trailOf = kit.trailOf, way = kit.way, square = kit.square;

    /** One moment of a night, on a drawing the server made. */
    function paint(svg, map, v, trails) {
        var open = {};
        open[v.at] = 1;
        v.watch.forEach(function (w) { if (w.k === 'g') { open[w.at] = 1; } });
        v.work.forEach(function (w) { if (map[w[0]] === 'l' && w[1] >= 3) { open[w[0]] = 1; } });
        layer(svg, 'marks').querySelectorAll('[data-c]').forEach(function (u) {
            var c = +u.getAttribute('data-c'), t = map[c], mark = t === '=' ? 'g' : t;
            if ('dls'.indexOf(t) >= 0 && open[c]) { mark = 'dopen'; }
            if (t === 'V' && v.loot) { mark = 'Vopen'; }
            if (t === 'P' && v.pulled) { mark = 'Pdown'; }
            u.setAttribute('href', '#vp-' + mark);
            u.style.display = t === 'K' && v.key ? 'none' : '';
        });
        fill(layer(svg, 'traps'), v.traps.map(function (t) { return use(t[1], t[0], 0); }));
        var toks = layer(svg, 'watch').children, sees = [], ghosts = [], lines = [];
        v.watch.forEach(function (w, i) {
            stand(toks[i], w.at, w.dir);
            toks[i].classList.toggle('harks', w.hark > 0);
            toks[i].classList.toggle('blind', w.k === 'c' && v.dark > 0);
            sees = sees.concat(w.sees);
            if (trails && w.next && v.st === 'on' && (w.next[0] !== w.at || w.next[1] !== w.dir)) { ghosts.push(use('ghost', w.next[0], w.next[1])); }
            if (trails && w.trail.length > 1) { lines.push(make('path', { d: trailOf(w.trail) })); }
        });
        layer(svg, 'sees').setAttribute('d', cells(sees));
        fill(layer(svg, 'next'), ghosts);
        fill(layer(svg, 'trail'), lines);
        var me = layer(svg, 'me');
        if (!me.firstElementChild) { me.append(token('me', v.at, v.dir)); }
        stand(me.firstElementChild, v.at, v.dir);
        var over = [];
        v.work.forEach(function (w) {                                            // how far you have got with a lock or the vault
            var most = map[w[0]] === 'V' ? 4 : 3;
            if (w[1] >= most) { return; }
            for (var i = 0; i < most; i++) { over.push(make('rect', { x: px(w[0]) - most * 2.5 + i * 5 + .5, y: py(w[0]) - 15, width: 4, height: 4, 'class': 'vp-pip' + (i < w[1] ? ' on' : '') })); }
        });
        v.say.forEach(function (s) {
            if (s[0] === 'coin') { over.push(use('coin', s[1], 0)); }
            if (s[0] === 'coin' || s[0] === 'board' || s[0] === 'plate') { over.push(make('circle', { cx: px(s[1]), cy: py(s[1]), r: 9, 'class': 'vp-ring' + (s[0] === 'plate' ? ' bad' : '') })); }
            if ((s[0] === 'seen' || s[0] === 'caught') && s[1] >= 0) { over.push(make('path', { d: 'M' + px(v.watch[s[1]].at) + ' ' + py(v.watch[s[1]].at) + 'L' + px(v.at) + ' ' + py(v.at), 'class': 'vp-stare' })); }
        });
        v.watch.forEach(function (w) { if (w.hark > 0) { over.push(make('circle', { cx: px(w.at), cy: py(w.at), r: 11, 'class': 'vp-pick' })); } });
        fill(layer(svg, 'over'), over);
    }

    // ---- a night

    var night = null;
    function startNight(box) {
        var v = data(box, 'night'), pad = $('.v-pad', box);
        night = { box: box, v: v, map: box.getAttribute('data-map'), svg: $('.vp', box), pad: pad, tk: pad && pad.elements.tk ? pad.elements.tk.value : '', queue: [], going: false, coin: false, route: [], film: 0, finger: -1 };
        paint(night.svg, night.map, v, true);
        if (pad) { hand(night); $('[data-look]', pad).hidden = false; }
        if (pad && !(v.t === 0 && $('.d-say'))) {                                                              // the drawing and the buttons, both in sight
            var bar = $('.side'), top = innerWidth <= 900 && bar ? Math.max(0, bar.getBoundingClientRect().bottom) : 0, r = box.getBoundingClientRect();
            if (innerWidth <= 900 || r.top < 0 || r.top + 600 > innerHeight) { window.scrollTo({ top: Math.max(0, r.top + window.scrollY - (top > 160 ? 82 : top) - 4), behavior: 'instant' }); }
        }
    }
    function tell(text, again) {
        var p = $('.v-say', night.box);
        if (again || p.textContent !== text) { p.textContent = text; }
    }
    function have(key, words, tone) {
        var d = $('[data-h="' + key + '"]', night.box);
        if (d) { d.className = tone; $('dd', d).textContent = words; }
    }
    function press(m) {
        if (!night || !night.pad || night.v.st !== 'on') { return; }
        if (night.film) { hurry(); if (night.v.st !== 'on') { return; } }
        if (night.route.length) { route([]); }
        if (night.coin && 'NESW'.indexOf(m) >= 0) { m = m.toLowerCase(); aim(false); }
        if (night.queue.length < 3) { night.queue.push(m); }
        go();
    }
    /** Why a step cannot be made, as far as anybody could see; the server has the last word. */
    function cannot(m) {
        var d = 'NESW'.indexOf(m), v = night.v;
        if (d < 0) { return ''; }
        var to = next(v.at, d), t = to < 0 ? '#' : night.map[to];
        if (t === '#') { return 'That is a wall.'; }
        if (t === '=') { return 'Glass. You can look.'; }
        if (t === 's' && !v.key) { return 'Steel. It wants its key.'; }
        if (t === 'V' && v.loot) { return 'It is empty. You emptied it.'; }
        if (t === 'P' && v.pulled) { return 'It only works once.'; }
        return '';
    }
    function go() {
        var n = night;
        if (!n || n.going || !n.queue.length) { return; }
        var m = n.queue.shift(), no = cannot(m), d = 'NESW'.indexOf(m);
        if (no) {
            n.queue = [];
            tell(no);
            var me = layer(n.svg, 'me').firstElementChild;
            stand(me, n.v.at, d); me.classList.remove('bump'); void n.svg.getBoundingClientRect(); me.classList.add('bump');
            return;
        }
        if (d >= 0) {                                                            // your own foot does not wait for the answer
            var to = next(n.v.at, d);
            stand(layer(n.svg, 'me').firstElementChild, 'VP'.indexOf(n.map[to]) >= 0 || (n.map[to] === 'l' && !n.v.work.some(function (w) { return w[0] === to && w[1] >= 3; })) ? n.v.at : to, d);
        }
        ask(n, { m: m }, function (v) { came(n, v, m); });
    }
    /** Send moves, and hand on the view that comes back. */
    function ask(n, fields, then) {
        n.going = true;
        fields['do'] = 'move'; fields.no = n.v.no; fields.n = n.v.t; fields.tk = n.tk;
        post(fields).then(function (v) {
            n.going = false;
            if (n !== night) { return; }
            if (v.no && !v.watch) {
                n.queue = [];
                show(n, n.v);
                window.MCC.note(v.no);
                if (!v.stay) { window.MCC.refresh(n.box.getAttribute('data-back')); }
                return;
            }
            then(v);
        }).catch(function (e) {
            n.going = false; n.queue = [];
            if (n !== night || e.message === 'gone') { return; }
            stand(layer(n.svg, 'me').firstElementChild, n.v.at, n.v.dir);
            window.MCC.note('No answer. Try that again.');
        });
    }
    /** One moment, on the drawing and in your hands. */
    function show(n, v) {
        paint(n.svg, n.map, v, $('[data-trails]', n.box).checked);
        $('[data-h="t"]', n.box).textContent = v.t;
        have('nerve', v.nerve ? 'Not seen' : 'Seen once', v.nerve ? 'ok' : 'bad');
        have('loot', v.loot ? 'You have it' : 'Vault shut', v.loot ? 'ok' : '');
        have('key', v.key ? 'Key' : 'No key', v.key ? 'ok' : '');
        $('[data-coin]', n.box).disabled = !v.coin;
    }
    /** The answer to a step, or the end of a walk. */
    function came(n, v, m) {
        var was = n.v;
        n.v = v;
        show(n, v);
        if (v.ear) {
            n.svg.setAttribute('aria-label', v.label);
            heard($('[data-ear]', n.box), v.ear);
        }
        tell(v.words, true);
        if (v.t === was.t) { n.queue = []; if (m && /[nesw]/.test(m)) { tell('There is no room to throw it that way.'); } }
        var said = v.say.map(function (s) { return s[0]; });
        if (v.t !== was.t && said.length) {
            window.MCC.play(said.indexOf('seen') >= 0 || said.indexOf('plate') >= 0 ? 'hit' : (said.indexOf('loot') >= 0 ? 'win' : (said.indexOf('coin') >= 0 ? 'coin' : (v.st === 'on' ? 'info' : 'card'))));
            n.box.classList.toggle('alarm', was.nerve > 0 && !v.nerve);
            if (said.some(function (s) { return s !== 'pick' && s !== 'crack'; })) { n.queue = []; }           // something happened: stop and look
        }
        if (v.traps.length > was.traps.length) { n.queue = []; }
        if (v.st !== 'on') {
            n.queue = [];
            n.box.classList.add(v.st === 'out' ? 'is-out' : 'is-caught');
            setTimeout(function () { if (n === night) { window.MCC.refresh(n.box.getAttribute('data-back')); } }, window.MCC.calm ? 400 : 1100);
            return;
        }
        if (n.route.length) { route(rest(n)); }
        go();
    }

    // ---- a route

    function picked(c) { return night.v.work.some(function (w) { return w[0] === c && w[1] >= 3; }); }
    function trap(c) { return (night.v.traps.filter(function (t) { return t[0] === c; })[0] || [0, ''])[1]; }
    /** Whether a route may lead into this square, and whether it may go on from there. */
    function enter(c) { var t = c < 0 ? '#' : night.map[c]; return !(t === '#' || t === '=' || (t === 's' && !night.v.key) || (t === 'V' && night.v.loot) || (t === 'P' && night.v.pulled)); }
    function ends(c) { return 'VP'.indexOf(night.map[c]) >= 0; }
    /** The short way from one square to another, going by the paper and by what is in plain sight: round plates and boards that were found, and round eyes where that costs little. */
    function find(from, to, most) {
        var far = {}, back = {}, open = [from], seen = {};
        night.v.watch.forEach(function (w) { w.sees.concat(w.k === 'g' ? [w.at] : []).forEach(function (c) { seen[c] = 1; }); });
        far[from] = 0;
        while (open.length) {
            open.sort(function (a, b) { return far[a] - far[b]; });
            var c = open.shift();
            if (c === to) { break; }
            if (c !== from && ends(c)) { continue; }
            for (var d = 0; d < 4; d++) {
                var n = next(c, d);
                if (!enter(n) || (ends(n) && n !== to)) { continue; }
                var cost = far[c] + 1 + (night.map[n] === 'l' && !picked(n) ? 3 : 0) + (n !== to && trap(n) ? (trap(n) === 't' ? 60 : 12) : 0) + (seen[n] ? 4 : 0);
                if (far[n] === undefined || cost < far[n]) { far[n] = cost; back[n] = c; if (open.indexOf(n) < 0) { open.push(n); } }
            }
        }
        if (far[to] === undefined || (most && far[to] > most)) { return null; }
        var out = [];
        for (var x = to; x !== from; x = back[x]) { out.unshift(x); }
        return out;
    }
    /** The moves of a route: a lock and the vault take as many as they take. */
    function moves(list) {
        var at = night.v.at, out = '';
        list.forEach(function (c) {
            var m = 'NESW'[way(at, c)], t = night.map[c], w = night.v.work.filter(function (x) { return x[0] === c; })[0], n = 1;
            if (t === 'V') { n = 4 - (w ? w[1] : 0); } else if (t === 'l') { n = 1 + Math.max(0, 3 - (w ? w[1] : 0)); }
            while (n-- > 0) { out += m; }
            at = c;
        });
        return out;
    }
    /** What is left of a route from where you are now, or nothing if you are no longer on it. */
    function rest(n) {
        var i = n.route.indexOf(n.v.at), left = n.route.slice(i + 1);
        return (i >= 0 || way(n.v.at, n.route[0]) >= 0) && left.length && enter(left[0]) ? left : [];
    }
    function route(list) {
        var n = night, g = n.line || (n.line = make('g', { 'class': 'vp-route' })), k;
        n.route = list;
        if (g.parentNode !== n.svg) { n.svg.insertBefore(g, layer(n.svg, 'next')); }
        fill(g, list.length ? [make('path', { d: 'M' + px(n.v.at) + ' ' + py(n.v.at) + list.map(function (c) { return 'L' + px(c) + ' ' + py(c); }).join('') }), make('circle', { cx: px(list[list.length - 1]), cy: py(list[list.length - 1]), r: 5 })] : []);
        k = list.length ? moves(list).length : 0;
        var b = $('[data-go]', n.pad);
        if (!k && n.pad.contains(document.activeElement) && document.activeElement.matches('[data-go],[data-rub]')) { $('.o', n.pad).focus({ preventScroll: true }); }
        b.hidden = $('[data-rub]', n.pad).hidden = !k;
        $('b', b).textContent = k;
        b.setAttribute('aria-label', 'Go: ' + k + (k === 1 ? ' turn' : ' turns'));
        return k;
    }
    function said(k) {
        var end = night.route[night.route.length - 1];
        tell(k === 0 ? night.v.words : k + (k === 1 ? ' turn to ' : ' turns to ') + square(end) + '. Press Go, and you stop if anything happens.', true);
    }
    /** Walk it. The server says how far you got and what you saw at each step; that is played back, and any press skips to the end. */
    function walk() {
        var n = night;
        if (!n || !n.route.length || n.going || n.film || n.v.st !== 'on') { return; }
        if (n.coin) { aim(false); }
        n.queue = [];
        var fields = { m: moves(n.route), walk: 1 };
        if (n.held === n.v.t) { fields.sure = 1; }                               // they have been told, and press it again
        ask(n, fields, function (v) {
            n.held = v.t === n.v.t ? v.t : -1;
            var film = v.film || [], i = 0;
            n.last = v;
            if (window.MCC.calm || !film.length) { hurry(); return; }
            tell('Walking.');
            var step = function () { if (n !== night) { return; } if (i < film.length) { show(n, film[i++]); } else { hurry(); } };
            n.film = setInterval(step, 190);
            step();
        });
    }
    function hurry() {
        var n = night, v = n.last;
        clearInterval(n.film);
        n.film = 0;
        if (v) { n.last = null; came(n, v, ''); }
    }
    /** A press on a square: beside you is a step, on you is a wait, the end of the route is Go, and anywhere else is the way there. */
    function tap(c) {
        var n = night;
        if (c < 0 || !n.pad || n.v.st !== 'on') { return; }
        if (n.film) { hurry(); return; }
        var at = n.v.at, dx = c % W - at % W, dy = Math.floor(c / W) - Math.floor(at / W);
        if (n.coin) { if (dx || dy) { press(Math.abs(dx) > Math.abs(dy) ? (dx > 0 ? 'E' : 'W') : (dy > 0 ? 'S' : 'N')); } return; }
        if (c === at) { if (n.route.length) { said(route([])); } else { press('.'); } return; }
        if (n.route.length && n.route[n.route.length - 1] === c) { walk(); return; }
        if (way(at, c) >= 0) { press('NESW'[way(at, c)]); return; }
        var list = enter(c) ? find(at, c) : null;
        if (!list) { route([]); tell(enter(c) ? 'There is no way there that you can see.' : 'Nobody can stand there.', true); return; }
        said(route(list));
    }
    /** A line drawn from where you stand, or on from the end of the one there is. Anywhere else a finger scrolls the page, as it should. */
    function hand(n) {
        var svg = n.svg, from = -1, moved = false, eat = 0;
        function start(c) { return c >= 0 && n.v.st === 'on' && !n.film && (c === n.v.at || way(n.v.at, c) >= 0 || (n.route.length && c === n.route[n.route.length - 1])); }
        svg.addEventListener('touchstart', function (e) { if (e.touches.length === 1 && start(under(svg, e.touches[0]))) { e.preventDefault(); } }, { passive: false });
        svg.addEventListener('pointerdown', function (e) {
            var c = under(svg, e);
            if (!e.isPrimary || e.button || !start(c)) { from = -1; return; }
            from = c; moved = false;
            try { svg.setPointerCapture(e.pointerId); } catch (x) { /* let go already */ }
        });
        svg.addEventListener('pointermove', function (e) {
            var c = from < 0 ? -1 : under(svg, e);
            if (c < 0 || (!moved && c === from)) { return; }
            if (!moved) {
                moved = true;
                if (!(n.route.length && from === n.route[n.route.length - 1])) { route(from !== n.v.at && enter(from) ? [from] : []); }
            }
            var list = n.route, tip = list.length ? list[list.length - 1] : n.v.at, i = list.indexOf(c), on;
            if (c === tip) { return; }
            if (c === n.v.at) { list = []; } else if (i >= 0) { list = list.slice(0, i + 1); } else {
                if (list.length && ends(tip)) { return; }
                on = way(tip, c) >= 0 ? (enter(c) ? [c] : null) : (enter(c) ? find(tip, c, 14) : null);
                if (!on || on.some(function (x) { return x === n.v.at || list.indexOf(x) >= 0; })) { return; }
                list = list.concat(on);
            }
            route(list);
        });
        svg.addEventListener('pointerup', function (e) {
            if (from < 0) { return; }
            from = -1; eat = Date.now();
            if (moved) { said(route(n.route)); } else { tap(under(svg, e)); }
        });
        svg.addEventListener('pointercancel', function () { from = -1; });
        svg.addEventListener('click', function (e) { if (Date.now() - eat > 500) { tap(under(svg, e)); } });
    }

    // ---- by ear

    /** The look round, as the server put it into words, under the drawing. */
    function heard(box, ear) {
        var p = document.createElement('p'), ul = document.createElement('ul');
        p.textContent = ear.at + ' ' + ear.sides;
        ear.who.concat(ear.lies).forEach(function (t) { var li = document.createElement('li'); li.textContent = t; ul.append(li); });
        fill(box, [p, ul]);
    }
    /** Said aloud by a screen reader, and opened for everybody else. */
    function look() {
        var ear = night.v.ear, d = $('.v-ear', night.box), say = $('[data-aloud]', night.box);
        if (!say) { say = document.createElement('p'); say.className = 'sr'; say.setAttribute('role', 'status'); say.setAttribute('data-aloud', ''); night.box.append(say); }
        d.open = true;
        say.textContent = '';
        setTimeout(function () { say.textContent = [ear.at, ear.sides].concat(ear.who, ear.lies).join(' '); }, 60);
        d.scrollIntoView({ block: 'nearest', behavior: window.MCC.calm ? 'auto' : 'smooth' });
    }
    var THINGS = { '#': 'wall', '=': 'glass', d: 'door', l: 'locked door', s: 'steel door', V: 'the vault', K: 'the key', P: 'the switch', E: 'the way in', X: 'the other way out', '.': 'floor' };
    /** A finger on the plan: the arrows move it, each square says what it is, and Enter draws the way there. */
    function finger(c) {
        var n = night, t, eyes;
        n.finger = c;
        if (!n.dot) { n.dot = make('rect', { width: 20, height: 20, 'class': 'vp-pencil' }); }
        if (c < 0) { n.dot.remove(); tell(n.v.words, true); return; }
        n.dot.setAttribute('x', px(c) - 10); n.dot.setAttribute('y', py(c) - 10);
        n.svg.append(n.dot);
        t = trap(c) ? { t: 'a plate that rings', b: 'a loose board' }[trap(c)] : (n.map[c] === 'l' && picked(c) ? 'unlocked door' : THINGS[n.map[c]]);
        eyes = n.v.watch.filter(function (w) { return w.sees.indexOf(c) >= 0; }).length;
        n.v.watch.forEach(function (w) { if (w.at === c) { t = (w.k === 'g' ? 'a guard' : 'a camera') + ', looking ' + kit.SIDES[w.dir]; } });
        tell(square(c) + ': ' + (c === n.v.at ? 'you, in ' : '') + t + (eyes ? ', in plain sight' : '') + '.', true);
    }
    function aim(on) {
        night.coin = on && night.v.coin;
        $('[data-coin]', night.box).setAttribute('aria-pressed', night.coin ? 'true' : 'false');
        night.pad.classList.toggle('aiming', night.coin);
        if (night.coin) { tell('Which way? It flies until something stops it, six squares at the most.'); } else if (on === false) { tell(night.v.words); }
    }

    // ---- watching one that has been

    var film = null;
    function frame(i) {
        film.at = i;
        paint(film.svg, film.map, film.film[i], false);
        film.bar.value = i;
        $('output', film.box).textContent = i;
    }
    function run(on) {
        clearInterval(film.timer);
        film.timer = 0;
        $('[data-film-play]', film.box).textContent = on ? 'Stop' : 'Play';
        if (on) {
            if (film.at >= film.film.length - 1) { frame(0); }
            film.timer = setInterval(function () {
                if (!film || !film.svg.isConnected) { clearInterval(film && film.timer); return; }
                frame(film.at + 1);
                if (film.at >= film.film.length - 1) { run(false); }
            }, 420);
        }
    }
    function watch(b) {
        var stage = $('.v-stage[data-stage]');
        b.disabled = true;
        fetch('vaults.php?watch=' + b.getAttribute('data-watch'), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
            b.disabled = false;
            if (!d.film) { window.MCC.note(d.no || 'It cannot be shown.'); return; }
            var box = $('.v-film', stage);
            film = { film: d.film, box: box, svg: $('.vp', stage), map: stage.getAttribute('data-map'), bar: $('input', box), at: 0, timer: 0 };
            fill(layer(film.svg, 'fell'), []);
            film.bar.max = d.film.length - 1;
            box.hidden = false;
            frame(0);
            stage.scrollIntoView({ block: 'nearest', behavior: window.MCC.calm ? 'auto' : 'smooth' });
            run(true);
        }).catch(function () { b.disabled = false; window.MCC.note('No answer. Try that again.'); });
    }

    // ---- hands

    document.addEventListener('click', function (e) {
        var b = e.target.closest ? e.target.closest('button') : null;
        if (!b) { return; }
        if (b.hasAttribute('data-watch')) { watch(b); return; }
        if (b.hasAttribute('data-film-play') && film) { run(!film.timer); return; }
        if (!night || !night.pad) { return; }
        if (b.hasAttribute('data-coin')) { aim(!night.coin); } else if (b.hasAttribute('data-look')) { look(); } else if (b.hasAttribute('data-go')) { walk(); } else if (b.hasAttribute('data-rub')) { said(route([])); }
    });
    document.addEventListener('keydown', function (e) {
        if (e.altKey || e.metaKey) { return; }
        var on = document.activeElement, typing = on && /^(INPUT|TEXTAREA|SELECT)$/.test(on.tagName) && !/^(checkbox|range)$/.test(on.type);
        if (typing) { return; }
        var d = { ArrowUp: 0, ArrowRight: 1, ArrowDown: 2, ArrowLeft: 3 }[e.key];
        if (e.ctrlKey) { return; }
        if (night && night.pad && night.v.st === 'on') {
            if (on && on.type === 'range') { return; }
            if (d === undefined) { d = { w: 0, d: 1, s: 2, a: 3 }[e.key.toLowerCase()]; }
            var button = on && /^(BUTTON|A|SUMMARY)$/.test(on.tagName), key = e.key.toLowerCase(), f = night.finger;
            if (night.film && (d !== undefined || (e.key === ' ' && !button))) { e.preventDefault(); hurry(); return; }
            if (key === 'l') { e.preventDefault(); look(); }
            else if (key === 'f') { e.preventDefault(); finger(f < 0 ? night.v.at : -1); }
            else if (f >= 0 && d !== undefined) { e.preventDefault(); finger(next(f, d) < 0 ? f : next(f, d)); }
            else if (f >= 0 && e.key === 'Escape') { finger(-1); }
            else if (f >= 0 && e.key === 'Enter' && !button) { e.preventDefault(); finger(-1); tap(f); }
            else if (e.key === 'Enter' && !button && night.route.length) { e.preventDefault(); walk(); }
            else if (e.key === 'Escape' && night.route.length) { said(route([])); }
            else if (d !== undefined) { e.preventDefault(); press('NESW'[d]); }
            else if ((e.key === ' ' && !button) || e.key === '.') { e.preventDefault(); if (!e.repeat) { press('.'); } }
            else if (e.key.toLowerCase() === 'c') { e.preventDefault(); aim(!night.coin); }
            else if (e.key === 'Escape' && night.coin) { aim(false); }
        }
    });
    document.addEventListener('input', function (e) {
        if (film && e.target === film.bar) { run(false); frame(+film.bar.value); }
        if (night && !night.film && e.target.hasAttribute('data-trails')) { paint(night.svg, night.map, night.v, e.target.checked); }
    });
    document.addEventListener('submit', function (e) {
        if (night && e.target === night.pad) {
            e.preventDefault(); e.stopImmediatePropagation();
            press(e.submitter ? e.submitter.value : '.');
        }
    }, true);

    function drop() { if (night) { clearInterval(night.film); } if (film) { clearInterval(film.timer); } night = null; film = null; }
    function begin() {
        var n = $('[data-night]');
        drop();
        if (n) { startNight(n); }
    }
    document.addEventListener('mcc:leave', drop);
    document.addEventListener('mcc:swap', function (e) { if (!e.detail.nav) { begin(); } });
    begin();
})();
