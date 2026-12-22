/* LMCodes: the Drafting Room, a night: moves go to the server, which plays them and says what can be seen. And a night that has been, watched again. The rules
   are not in here. Without this file a night is still played, with the buttons, a page at a time. Fetched by js/page/vaults.js. */
(function () {
    'use strict';
    var kit = window.MCC && window.MCC.drafts;
    if (!kit || !kit.start('play')) { return; }
    var W = kit.W, $ = kit.$, data = kit.data, next = kit.next, way = kit.way, px = kit.px, py = kit.py, cells = kit.cells, layer = kit.layer, make = kit.make, use = kit.use, fill = kit.fill, under = kit.under, post = kit.post, stand = kit.stand, token = kit.token, trailOf = kit.trailOf;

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
        night = { box: box, v: v, map: box.getAttribute('data-map'), svg: $('.vp', box), pad: pad, tk: pad ? pad.elements.tk.value : '', queue: [], going: false, coin: false };
        paint(night.svg, night.map, v, true);
        if (pad) {                                                               // the drawing and the buttons, both in sight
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
        n.going = true;
        post({ 'do': 'move', no: n.v.no, n: n.v.t, m: m, tk: n.tk }).then(function (v) {
            n.going = false;
            if (n !== night) { return; }
            if (v.no && !v.watch) { window.MCC.note(v.no); n.queue = []; window.MCC.refresh('vaults.php?see=play'); return; }
            var was = n.v;
            n.v = v;
            paint(n.svg, n.map, v, $('[data-trails]', n.box).checked);
            $('[data-h="t"]', n.box).textContent = v.t;
            have('nerve', v.nerve ? 'Not seen' : 'Seen once', v.nerve ? 'ok' : 'bad');
            have('loot', v.loot ? 'You have it' : 'Vault shut', v.loot ? 'ok' : '');
            have('key', v.key ? 'Key' : 'No key', v.key ? 'ok' : '');
            $('[data-coin]', n.box).disabled = !v.coin;
            tell(v.words, true);
            if (v.t === was.t) { n.queue = []; if (/[nesw]/.test(m)) { tell('There is no room to throw it that way.'); } }
            var said = v.say.map(function (s) { return s[0]; });
            if (v.t !== was.t && said.length) {
                window.MCC.play(said.indexOf('seen') >= 0 || said.indexOf('plate') >= 0 ? 'hit' : (said.indexOf('loot') >= 0 ? 'win' : (said.indexOf('coin') >= 0 ? 'coin' : (v.st === 'on' ? 'info' : 'card'))));
                n.box.classList.toggle('alarm', was.nerve > 0 && !v.nerve);
                if (said.some(function (s) { return s !== 'pick' && s !== 'crack'; })) { n.queue = []; }           // something happened: stop and look
            }
            if (v.st !== 'on') {
                n.queue = [];
                n.box.classList.add(v.st === 'out' ? 'is-out' : 'is-caught');
                setTimeout(function () { if (n === night) { window.MCC.refresh('vaults.php?see=play'); } }, window.MCC.calm ? 400 : 1100);
                return;
            }
            go();
        }).catch(function (e) {
            n.going = false; n.queue = [];
            if (n !== night || e.message === 'gone') { return; }
            stand(layer(n.svg, 'me').firstElementChild, n.v.at, n.v.dir);
            window.MCC.note('No answer. Try that again.');
        });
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
        var b = e.target.closest ? e.target.closest('button,.vp') : null;
        if (!b) { return; }
        if (b.classList.contains('vp') && night && night.svg === b && night.pad) {
            var c = under(b, e), dx = c % W - night.v.at % W, dy = Math.floor(c / W) - Math.floor(night.v.at / W), ax = Math.abs(dx), ay = Math.abs(dy);
            if (c < 0) { return; }
            if (!ax && !ay) { press('.'); } else if (ax > ay) { press(dx > 0 ? 'E' : 'W'); } else if (ay > ax) { press(dy > 0 ? 'S' : 'N'); }
            return;
        }
        if (b.hasAttribute('data-watch')) { watch(b); return; }
        if (b.hasAttribute('data-film-play') && film) { run(!film.timer); return; }
        if (night && b.hasAttribute('data-coin')) { aim(!night.coin); return; }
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
            var button = on && /^(BUTTON|A|SUMMARY)$/.test(on.tagName);
            if (d !== undefined) { e.preventDefault(); press('NESW'[d]); }
            else if ((e.key === ' ' && !button) || e.key === '.') { e.preventDefault(); if (!e.repeat) { press('.'); } }
            else if (e.key.toLowerCase() === 'c') { e.preventDefault(); aim(!night.coin); }
            else if (e.key === 'Escape' && night.coin) { aim(false); }
        }
    });
    document.addEventListener('input', function (e) {
        if (film && e.target === film.bar) { run(false); frame(+film.bar.value); }
        if (night && e.target.hasAttribute('data-trails')) { paint(night.svg, night.map, night.v, e.target.checked); }
    });
    document.addEventListener('submit', function (e) {
        if (night && e.target === night.pad) {
            e.preventDefault(); e.stopImmediatePropagation();
            press(e.submitter ? e.submitter.value : '.');
        }
    }, true);

    function drop() { if (film) { clearInterval(film.timer); } night = null; film = null; }
    function look() {
        var n = $('[data-night]');
        drop();
        if (n) { startNight(n); }
    }
    document.addEventListener('mcc:leave', drop);
    document.addEventListener('mcc:swap', function (e) { if (!e.detail.nav) { look(); } });
    look();
})();
