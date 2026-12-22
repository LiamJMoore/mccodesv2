/* LMCodes: the Drafting Room. Three things on one drawing: a night (moves go to the server, which plays them and says what can be seen), the
   drafting table, and watching a night that has been. The rules are not in here: every answer is the server's. Without this file a night
   is still played, with the buttons, a page at a time. */
(function () {
    'use strict';
    if (!window.MCC || !window.fetch) { return; }
    var W = 12, H = 14, SIDES = ['north', 'east', 'south', 'west'], SVG = 'http://www.w3.org/2000/svg';
    var $ = function (sel, root) { return (root || document).querySelector(sel); };
    var data = function (el, name) { return JSON.parse(el.getAttribute('data-' + name)); };

    function next(at, dir) {
        var x = at % W, to = at + [-W, 1, W, -1][dir];
        return (dir === 1 && x === W - 1) || (dir === 3 && x === 0) || to < 0 || to >= W * H ? -1 : to;
    }
    function way(from, to) { return [0, 1, 2, 3].findIndex(function (d) { return next(from, d) === to; }); }
    function square(at) { return String.fromCharCode(65 + at % W) + (Math.floor(at / W) + 1); }
    function px(at) { return at % W * 20 + 10; }
    function py(at) { return Math.floor(at / W) * 20 + 10; }
    function cells(list) { return Array.from(new Set(list)).map(function (c) { return 'M' + c % W * 20 + ' ' + Math.floor(c / W) * 20 + 'h20v20h-20z'; }).join(''); }
    function layer(svg, name) { return $('[data-l="' + name + '"]', svg); }
    function make(tag, attrs) { var n = document.createElementNS(SVG, tag); Object.keys(attrs).forEach(function (k) { n.setAttribute(k, attrs[k]); }); return n; }
    function use(mark, at, dir) { return make('use', { href: '#vp-' + mark, transform: 'translate(' + px(at) + ' ' + py(at) + ')' + (dir ? ' rotate(' + dir * 90 + ')' : '') }); }
    function fill(el, list) { el.replaceChildren.apply(el, list); }
    /** The square under a finger or a mouse, or -1. */
    function under(svg, e) {
        var m = svg.getScreenCTM(), x = Math.floor((e.clientX - m.e) / m.a / 20), y = Math.floor((e.clientY - m.f) / m.d / 20);
        return x < 0 || y < 0 || x >= W || y >= H ? -1 : y * W + x;
    }
    function post(fields) {
        var at = window.MCC.place;
        return fetch('vaults.php', { method: 'POST', credentials: 'same-origin', keepalive: true, headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
            body: Object.keys(fields).concat('js').map(function (k) { return k + '=' + (k === 'js' ? 1 : window.MCC.enc(fields[k])); }).join('&') })
            .then(function (r) { if (!r.ok || !/json/.test(r.headers.get('Content-Type') || '')) { throw new Error('answer'); } return r.json(); })
            .then(function (d) { if (at !== window.MCC.place) { throw new Error('gone'); } return d; });
    }

    /** Put somebody on a square, looking some way; they slide and turn the short way round. */
    function stand(tok, at, dir) {
        var turn = tok.firstElementChild, was = tok.turned === undefined ? +(/rotate\((-?\d+)/.exec(turn.getAttribute('style') || '') || [0, dir * 90])[1] : tok.turned;
        tok.turned = was + ((dir * 90 - was) % 360 + 540) % 360 - 180;
        tok.style.transform = 'translate(' + px(at) + 'px,' + py(at) + 'px)';
        turn.style.transform = 'rotate(' + tok.turned + 'deg)';
    }
    function token(mark, at, dir) {
        var g = make('g', {}), t = make('g', {});
        t.append(make('use', { href: '#vp-' + mark })); g.append(t); stand(g, at, dir);
        return g;
    }
    function upright(map, at) {
        var solid = function (d) { var n = next(at, d); return n < 0 || '#=dlsVP'.indexOf(map[n]) >= 0 ? 1 : 0; };
        return solid(0) + solid(2) > solid(1) + solid(3);
    }
    function trailOf(list) { return list.map(function (c, i) { return (i && way(list[i - 1], c) >= 0 ? 'L' : 'M') + px(c) + ' ' + py(c); }).join(''); }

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

    // ---- the drafting table

    var ed = null;
    var NAMES = { '#': 'wall', '.': 'floor', d: 'door', l: 'lock', s: 'steel door', '=': 'glass', E: 'the way in', X: 'the way out', V: 'the vault', K: 'the key', P: 'the switch', t: 'plate', b: 'loose board' };
    var MOST = { l: 'Four locks is the most.', s: 'Two steel doors is the most.', t: 'Six plates is the most.', b: 'Six loose boards is the most.' };
    function startEditor(box) {
        ed = { box: box, id: box.getAttribute('data-edit'), tk: box.getAttribute('data-tk'), rules: data(box, 'rules'), plan: data(box, 'plan'), svg: $('.vp', box), paper: $('.v-paper', box), tool: '#', undo: [], redo: [],
            pick: null, at: 6 * W + 5, keys: false, stroke: null, timer: 0, sending: false, dirty: false, film: 0, check: data(box, 'check'), after: [] };
        ed.plan.map = ed.plan.map.split('');
        draw();
        told(ed.check);
    }
    function edge(c) { return [0, 1, 2, 3].some(function (d) { return next(c, d) < 0; }); }
    function bare(c) { return edge(c) ? '#' : '.'; }
    function walks(c) { return c >= 0 && '.dlsKtb'.indexOf(ed.plan.map[c]) >= 0; }
    function copy() { return JSON.stringify({ map: ed.plan.map.join(''), cams: ed.plan.cams, guards: ed.plan.guards }); }
    function points() {
        var r = ed.rules, n = 0;
        ed.plan.map.forEach(function (t) { n += r.cost[t] || 0; });
        ed.plan.cams.forEach(function (c) { n += r.cam[c[2]]; });
        ed.plan.guards.forEach(function (g) { n += r.guard[g[0].length > 1 ? 2 : g[2]]; });
        return n;
    }

    function draw() {
        var map = ed.plan.map, wall = [], lines = '', marks = [], f = layer(ed.svg, 'floor');
        map.forEach(function (t, c) {
            var x = c % W * 20, y = Math.floor(c / W) * 20;
            if (t === '#') {
                wall.push(c);
                ['M' + x + ' ' + y + 'h20', 'M' + (x + 20) + ' ' + y + 'v20', 'M' + x + ' ' + (y + 20) + 'h20', 'M' + x + ' ' + y + 'v20'].forEach(function (l, d) { var n = next(c, d); if (n >= 0 && map[n] !== '#') { lines += l; } });
            } else if (t !== '.') {
                var turn = 'dls='.indexOf(t) >= 0 ? (upright(map, c) ? 1 : 0) : ('EX'.indexOf(t) >= 0 ? [2, 3, 0, 1].find(function (d) { return next(c, (d + 2) % 4) < 0; }) || 0 : 0);
                marks.push(use(t === '=' ? 'g' : t, c, turn));
            }
        });
        var d = cells(wall);
        $('.vp-wall', f).setAttribute('d', d); $('.vp-hatch', f).setAttribute('d', d); $('.vp-edge', f).setAttribute('d', lines);
        fill(layer(ed.svg, 'marks'), marks);
        people();
        var p = points(), bar = $('.v-budget', ed.box);
        $('[data-points]', bar).textContent = p;
        $('.bar', bar).style.setProperty('--v', Math.min(100, Math.round(p * 100 / ed.rules.budget)) + '%');
        bar.classList.toggle('over', p > ed.rules.budget);
        $('[data-act="undo"]', ed.box).disabled = !ed.undo.length;
        $('[data-act="redo"]', ed.box).disabled = !ed.redo.length;
    }
    function people() {
        var toks = [], lines = [];
        ed.plan.guards.forEach(function (g) {
            var path = g[0];
            toks.push(token('guard', path[0], path.length > 1 ? (g[2] ? way(path[path.length - 1], path[0]) : way(path[0], path[1])) : g[1]));
            if (path.length > 1) { lines.push(make('path', { d: trailOf(g[2] ? path.concat(path[0]) : path) })); }
        });
        ed.plan.cams.forEach(function (c) { toks.push(token('cam', c[0], c[1])); });
        fill(layer(ed.svg, 'watch'), toks);
        fill(layer(ed.svg, 'trail'), lines);
        over();
    }
    function over() {
        var out = [], p = ed.pick, at = p ? (p[0] === 'g' ? ed.plan.guards[p[1]][0][0] : ed.plan.cams[p[1]][0]) : -1;
        (ed.check.faults || []).forEach(function (f) { f[2].forEach(function (c) { out.push(make('rect', { x: px(c) - 12, y: py(c) - 12, width: 24, height: 24, 'class': 'vp-wrong' })); }); });
        if (at >= 0) { out.push(make('circle', { cx: px(at), cy: py(at), r: 12, 'class': 'vp-pick' })); }
        if (ed.keys) { out.push(make('rect', { x: px(ed.at) - 11, y: py(ed.at) - 11, width: 22, height: 22, 'class': 'vp-pencil' })); }
        fill(layer(ed.svg, 'over'), out);
        inspect();
    }
    /** The buttons for whoever is picked out. */
    function inspect() {
        var box = $('[data-picked]', ed.box), p = ed.pick, key = '';
        if (p) {
            var one = p[0] === 'g' ? ed.plan.guards[p[1]] : ed.plan.cams[p[1]], walk = p[0] === 'g' && one[0].length > 1, list = [];
            var loop = walk && one[0].length > 3 && way(one[0][one[0].length - 1], one[0][0]) >= 0;
            if (!walk) { list.push(['turn', 'Turn']); }
            (p[0] === 'c' ? ['Still', 'Swings', 'All round'] : (walk ? (loop ? ['There and back', 'Round'] : []) : ['Still', 'Turns about'])).forEach(function (n, i) { list.push(['mode' + i, n, one[2] === i]); });
            list.push(['gone', 'Take away']);
            key = JSON.stringify([p, list]);
            if (box.kept !== key) {
                var name = document.createElement('b');
                name.textContent = p[0] === 'c' ? 'Camera at ' + square(one[0]) : (walk ? 'Guard, ' + one[0].length + ' squares' : 'Guard at ' + square(one[0][0]));
                fill(box, [name].concat(list.map(function (l) {
                    var b = document.createElement('button');
                    b.type = 'button'; b.className = 'ghost'; b.textContent = l[1]; b.setAttribute('data-pick', l[0]);
                    if (l.length > 2) { b.setAttribute('aria-pressed', l[2] ? 'true' : 'false'); }
                    return b;
                })));
            }
        }
        box.kept = key;
        box.hidden = !p;
    }

    /** After any change: whoever stands in a wall now goes, and a round that is cut ends where it was cut. */
    function tidy() {
        var map = ed.plan.map, seen = {};
        ed.plan.cams = ed.plan.cams.filter(function (c) { var ok = map[c[0]] === '#' && !seen[c[0]]; seen[c[0]] = 1; return ok; });
        ed.plan.guards = ed.plan.guards.filter(function (g) {
            var cut = g[0].findIndex(function (c) { return !walks(c); });
            if (cut >= 0) { g[0] = g[0].slice(0, cut); g[2] = 0; }
            return g[0].length > 0;
        });
        if (ed.pick && !(ed.pick[0] === 'g' ? ed.plan.guards : ed.plan.cams)[ed.pick[1]]) { ed.pick = null; }
    }
    function changed(before) {
        if (before === copy()) { draw(); return; }
        ed.undo.push(before); ed.redo = [];
        if (ed.undo.length > 80) { ed.undo.shift(); }
        settle();
    }
    function settle() { stopFilm(); tidy(); draw(); later(); }
    function back(from, to) {
        if (!from.length) { return; }
        to.push(copy());
        ed.plan = JSON.parse(from.pop());
        ed.plan.map = ed.plan.map.split('');
        ed.pick = null;
        settle();
    }
    function guardAt(c) { return ed.plan.guards.findIndex(function (g) { return g[0][0] === c; }); }
    function camAt(c) { return ed.plan.cams.findIndex(function (x) { return x[0] === c; }); }

    /** Put what you hold on a square. $first: this press, and not the pencil running on. */
    function place(c, first) {
        var map = ed.plan.map, t = ed.tool, s = ed.stroke;
        if (t === '#') {
            if (first) { s.wall = map[c] !== '#'; }
            if (s.wall) { map[c] = '#'; } else if (map[c] === '#') { map[c] = bare(c); if (edge(c) && first) { window.MCC.note('The outside wall stays.'); } }
        } else if (t === '.') {
            var g = guardAt(c), k = camAt(c);
            if (g >= 0) { ed.plan.guards.splice(g, 1); ed.pick = null; } else if (k >= 0) { ed.plan.cams.splice(k, 1); ed.pick = null; } else { map[c] = bare(c); }
        } else if (t === '=') {
            if (first) { s.wall = map[c] !== '='; }
            map[c] = s.wall ? '=' : (map[c] === '=' ? bare(c) : map[c]);
        } else if (first && t === 'cam') {
            if (map[c] !== '#') { window.MCC.note('Cameras hang on walls. Press a wall.'); return; }
            if (ed.plan.cams.length >= ed.rules.most.cams) { window.MCC.note('Five cameras is the most.'); return; }
            var look = [2, 1, 3, 0].find(function (d) { var n = next(c, d); return n >= 0 && map[n] !== '#'; });
            ed.plan.cams.push([c, look === undefined ? 2 : look, 0]);
            ed.pick = ['c', ed.plan.cams.length - 1];
        } else if (first && t !== 'guard') {
            if (map[c] === t) { map[c] = bare(c); return; }
            if ('EX'.indexOf(t) >= 0 && !edge(c)) { window.MCC.note('Street doors go at the edge of the paper.'); return; }
            if (ed.rules.most[t] === 1) { var old = map.indexOf(t); if (old >= 0) { map[old] = bare(old); } }
            else if (ed.rules.most[t] && map.filter(function (x) { return x === t; }).length >= ed.rules.most[t]) { window.MCC.note(MOST[t]); return; }
            map[c] = t;
        }
    }
    function down(c) {
        var g = guardAt(c), k = camAt(c), on = ed.pick;
        ed.stroke = { before: copy(), last: c, guard: -1 };
        ed.at = c;
        if (ed.tool !== '.' && k >= 0) {                                          // somebody is there: pick them out; a second press turns them
            if (on && on[0] === 'c' && on[1] === k) { ed.plan.cams[k][1] = (ed.plan.cams[k][1] + 1) % 4; }
            ed.pick = ['c', k]; ed.stroke.done = true;
        } else if (g >= 0 && ed.tool !== '.') {
            if (on && on[0] === 'g' && on[1] === g && ed.plan.guards[g][0].length === 1) { ed.plan.guards[g][1] = (ed.plan.guards[g][1] + 1) % 4; }
            ed.pick = ['g', g];
            ed.stroke.guard = ed.tool === 'guard' ? g : -1; ed.stroke.again = true; ed.stroke.done = ed.tool !== 'guard';
        } else if (ed.tool === 'guard') {
            var end = ed.plan.guards.findIndex(function (x) { return x[0].length > 1 && !x[2] && x[0][x[0].length - 1] === c; });
            if (end >= 0) { ed.stroke.guard = end; ed.pick = ['g', end]; }
            else if (!walks(c)) { window.MCC.note('Guards walk on floor. Press where they start.'); }
            else if (ed.plan.guards.length >= ed.rules.most.guards) { window.MCC.note('Four guards is the most.'); }
            else { ed.plan.guards.push([[c], 2, 0]); ed.stroke.guard = ed.plan.guards.length - 1; ed.pick = ['g', ed.stroke.guard]; }
        } else {
            ed.pick = null;
            place(c, true);
        }
        tidy(); draw();
    }
    function step(c) {
        var s = ed.stroke;
        if (!s || s.done || c === s.last) { return; }
        if (ed.tool === 'guard') {
            if (s.guard < 0) { return; }
            var g = ed.plan.guards[s.guard];
            if (s.again) { g[0] = [g[0][0]]; g[2] = 0; s.again = false; }          // dragging somebody who has a round gives them a new one
            var path = g[0], n;
            for (var i = 0; i < 24 && path[path.length - 1] !== c; i++) {          // a quick finger skips squares: walk there
                var from = path[path.length - 1], dx = c % W - from % W, dy = Math.floor(c / W) - Math.floor(from / W);
                n = Math.abs(dx) >= Math.abs(dy) ? next(from, dx > 0 ? 1 : 3) : next(from, dy > 0 ? 2 : 0);
                if (!walks(n)) { n = dx && dy ? (Math.abs(dx) >= Math.abs(dy) ? next(from, dy > 0 ? 2 : 0) : next(from, dx > 0 ? 1 : 3)) : -1; }
                if (!walks(n)) { break; }
                if (path[path.length - 2] === n) { path.pop(); continue; }
                if (n === path[0] && path.length > 3) { g[2] = 1; s.done = true; s.last = c; s.closed = true; break; }
                if (path.length >= ed.rules.most.round) { window.MCC.note('That is as long as a round can be.'); s.done = true; break; }
                path.push(n);
            }
            s.last = c;
            people();
            return;
        }
        var a = s.last, guard = 0;
        while (a !== c && guard++ < 30) {
            var ax = c % W - a % W, ay = Math.floor(c / W) - Math.floor(a / W);
            a = Math.abs(ax) >= Math.abs(ay) ? next(a, ax > 0 ? 1 : 3) : next(a, ay > 0 ? 2 : 0);
            place(a, false);
        }
        s.last = c;
        tidy(); draw();
    }
    function up() { var s = ed.stroke; ed.stroke = null; if (s) { changed(s.before); say(ed.at); } }
    function say(c) {
        var g = guardAt(c), k = camAt(c);
        $('[data-where]', ed.box).textContent = square(c) + ', ' + (g >= 0 ? 'guard' : (k >= 0 ? 'camera looking ' + SIDES[ed.plan.cams[k][1]] : NAMES[ed.plan.map[c]])) + (ed.stroke ? ', drawing a round of ' + ed.plan.guards[ed.stroke.guard][0].length : '');
    }

    /** What the server made of it. */
    function told(d) {
        ed.check = d;
        var list = $('[data-faults]', ed.box), bad = d.faults.filter(function (f) { return f[0]; }), named = $('#v-name').value.trim().length >= 3;
        var key = JSON.stringify(d.faults);
        if (list.kept !== key) {
            fill(list, (d.faults.length ? d.faults : [[false, 'Nothing wrong with it on paper.', [], true]]).map(function (f) {
                var li = document.createElement('li');
                li.className = f[0] ? 'bad' : (f[3] ? 'ok' : 'hint');
                li.textContent = f[1];
                return li;
            }));
            list.kept = key;
        }
        layer(ed.svg, 'sees').setAttribute('d', cells(d.sees));
        var ready = !bad.length && d.proof > 0, put = $('[data-put-up]', ed.box), go = $('[data-do-it]', ed.box);
        put.disabled = !ready || !named;
        put.classList.toggle('ghost', !ready); go.classList.toggle('ghost', ready);
        go.disabled = ed.plan.map.indexOf('E') < 0 || ed.plan.map.indexOf('V') < 0;
        $('[data-state]', ed.box).textContent = d.proof ? 'You have done this one, in ' + d.proof + ' turns.' + (ready && !named ? ' It needs a name.' : '') : 'Nobody puts up a job they have not done. Get in and out of it yourself, then it can go up.';
        over();
    }
    function later() { ed.dirty = true; clearTimeout(ed.timer); ed.timer = setTimeout(function () { save(); }, 450); }
    function save(last) {
        var e = ed;
        clearTimeout(e.timer);
        if ((e.sending && last !== true) || !e.dirty) { return; }
        e.sending = true; e.dirty = false;
        post({ 'do': 'save', job: e.id, tk: e.tk, plan: copy(), name: $('#v-name', e.box).value, note: $('#v-note', e.box).value }).then(function (d) {
            e.sending = false;
            if (e !== ed) { return; }
            if (d.no) { window.MCC.note(d.no); e.after = []; return; }
            e.box.classList.remove('unsaved');
            if (!e.dirty) { told(d); e.after.splice(0).forEach(function (f) { f(); }); } else { save(); }
        }).catch(function (x) {
            e.sending = false;
            if (e !== ed || x.message === 'gone') { return; }
            e.dirty = true; e.after = [];
            e.box.classList.add('unsaved');
            $('[data-state]', e.box).textContent = 'Not saved: no answer. It will try again.';
            e.timer = setTimeout(function () { if (e === ed) { save(); } }, 4000);
        });
    }
    function stopFilm() {
        if (!ed || !ed.film) { return; }
        clearInterval(ed.film); ed.film = 0;
        $('[data-act="film"]', ed.box).textContent = 'Watch them walk';
        people();
        layer(ed.svg, 'sees').setAttribute('d', cells(ed.check.sees));
    }
    function showFilm() {
        if (ed.film) { stopFilm(); return; }
        if (!ed.plan.guards.length && !ed.plan.cams.length) { window.MCC.note('There is nobody in it yet.'); return; }
        post({ 'do': 'film', tk: ed.tk, plan: copy() }).then(function (d) {
            if (!ed || !d.film) { return; }
            var i = 0;
            stopFilm();
            ed.pick = null; over();
            $('[data-act="film"]', ed.box).textContent = 'Stop';
            var show = function () {
                if (!ed || !ed.svg.isConnected) { return; }
                var toks = layer(ed.svg, 'watch').children, sees = [];
                d.film[i % d.film.length].forEach(function (w, k) { stand(toks[k], w[0], w[1]); sees = sees.concat(w[2]); });
                layer(ed.svg, 'sees').setAttribute('d', cells(sees));
                if (++i >= d.film.length) { stopFilm(); }
            };
            ed.film = setInterval(show, 380);
            show();
        }).catch(function () { window.MCC.note('No answer. Try that again.'); });
    }
    function hold(b) {
        ed.tool = b.getAttribute('data-tool');
        ed.box.querySelectorAll('[data-tool]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
        $('[data-what-is]', ed.box).textContent = b.getAttribute('data-what');
    }

    // ---- hands

    document.addEventListener('pointerdown', function (e) {
        if (!ed || !e.target.closest || !e.target.closest('.v-paper') || (e.button && e.pointerType === 'mouse')) { return; }
        var c = under(ed.svg, e);
        if (c < 0 || ed.stroke) { return; }
        e.preventDefault();
        stopFilm();
        ed.keys = false;
        try { ed.paper.setPointerCapture(e.pointerId); } catch (x) { /* it has gone already */ }
        down(c);
    });
    document.addEventListener('pointermove', function (e) {
        if (!ed || !ed.stroke || ed.keys) { return; }
        var c = under(ed.svg, e);
        if (c >= 0) { step(c); }
    });
    ['pointerup', 'pointercancel'].forEach(function (n) { document.addEventListener(n, function () { if (ed && ed.stroke && !ed.keys) { up(); } }); });

    document.addEventListener('click', function (e) {
        var b = e.target.closest ? e.target.closest('button,.vp') : null;
        if (!b) { return; }
        if (b.classList.contains('vp') && night && night.svg === b && night.pad) {
            var c = under(b, e), dx = c % W - night.v.at % W, dy = Math.floor(c / W) - Math.floor(night.v.at / W), ax = Math.abs(dx), ay = Math.abs(dy);
            if (c < 0) { return; }
            if (!ax && !ay) { press('.'); } else if (ax > ay) { press(dx > 0 ? 'E' : 'W'); } else if (ay > ax) { press(dy > 0 ? 'S' : 'N'); }
            return;
        }
        if (b.hasAttribute('data-sure') && !window.confirm(b.getAttribute('data-sure'))) { e.preventDefault(); return; }
        if (b.hasAttribute('data-watch')) { watch(b); return; }
        if (b.hasAttribute('data-film-play') && film) { run(!film.timer); return; }
        if (night && b.hasAttribute('data-coin')) { aim(!night.coin); return; }
        if (!ed || !ed.box.contains(b)) { return; }
        if (b.hasAttribute('data-tool')) { hold(b); return; }
        var act = b.getAttribute('data-act'), pick = b.getAttribute('data-pick');
        if (act === 'undo') { back(ed.undo, ed.redo); } else if (act === 'redo') { back(ed.redo, ed.undo); } else if (act === 'film') { showFilm(); } else if (act === 'wipe') {
            var was = copy();
            ed.plan = { map: ed.plan.map.map(function (t, i) { return t === 'E' ? 'E' : bare(i); }), cams: [], guards: [] };
            ed.pick = null; changed(was);
            window.MCC.note('Cleared. Undo brings it back.');
        } else if (pick && ed.pick) {
            var before = copy(), all = ed.pick[0] === 'g' ? ed.plan.guards : ed.plan.cams, one = all[ed.pick[1]];
            if (pick === 'turn') { one[1] = (one[1] + 1) % 4; } else if (pick === 'gone') { all.splice(ed.pick[1], 1); ed.pick = null; } else { one[2] = +pick.slice(4); }
            changed(before);
            var same = $('[data-pick="' + pick + '"]', ed.box);
            (same || ed.paper).focus({ preventScroll: true });
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.altKey || e.metaKey && !/^[zy]$/i.test(e.key)) { return; }
        var on = document.activeElement, typing = on && /^(INPUT|TEXTAREA|SELECT)$/.test(on.tagName) && !/^(checkbox|range)$/.test(on.type);
        if (typing) { return; }
        var d = { ArrowUp: 0, ArrowRight: 1, ArrowDown: 2, ArrowLeft: 3 }[e.key];
        if (ed && (e.ctrlKey || e.metaKey)) {
            if (/^z$/i.test(e.key)) { e.preventDefault(); if (e.shiftKey) { back(ed.redo, ed.undo); } else { back(ed.undo, ed.redo); } }
            if (/^y$/i.test(e.key)) { e.preventDefault(); back(ed.redo, ed.undo); }
            return;
        }
        if (e.ctrlKey) { return; }
        if (night && night.pad && night.v.st === 'on') {
            if (on && on.type === 'range') { return; }
            if (d === undefined) { d = { w: 0, d: 1, s: 2, a: 3 }[e.key.toLowerCase()]; }
            var button = on && /^(BUTTON|A|SUMMARY)$/.test(on.tagName);
            if (d !== undefined) { e.preventDefault(); press('NESW'[d]); }
            else if ((e.key === ' ' && !button) || e.key === '.') { e.preventDefault(); if (!e.repeat) { press('.'); } }
            else if (e.key.toLowerCase() === 'c') { e.preventDefault(); aim(!night.coin); }
            else if (e.key === 'Escape' && night.coin) { aim(false); }
            return;
        }
        if (!ed || on !== ed.paper) { return; }
        ed.keys = true;
        if (d !== undefined) {
            e.preventDefault();
            var n = next(ed.at, d);
            if (n < 0) { return; }
            if (e.shiftKey && !ed.stroke && ed.tool !== 'guard') { down(ed.at); step(n); ed.at = n; up(); return; }
            ed.at = n;
            if (ed.stroke) { step(n); if (ed.stroke.closed) { up(); return; } }
            over(); say(ed.at);
        } else if (e.key === ' ' || e.key === 'Enter') {
            e.preventDefault();
            stopFilm();
            if (ed.stroke) { up(); return; }
            down(ed.at);
            if (ed.tool === 'guard' && ed.stroke.guard >= 0 && !ed.stroke.done) { over(); say(ed.at); } else { up(); }
        } else if (e.key === 'Escape' && ed.stroke) {
            up();
        } else if (e.key === 'Delete' || e.key === 'Backspace') {
            e.preventDefault();
            var had = ed.tool; ed.tool = '.'; down(ed.at); ed.tool = had; up();
        } else if (e.key.toLowerCase() === 'r' && ed.pick) {
            var b = $('[data-pick="turn"]', ed.box);
            if (b) { b.click(); ed.paper.focus({ preventScroll: true }); }
        }
    });
    document.addEventListener('focusin', function (e) { if (ed && e.target === ed.paper && e.target.matches(':focus-visible')) { ed.keys = true; over(); } });
    document.addEventListener('focusout', function (e) { if (ed && e.target === ed.paper) { if (ed.stroke && ed.keys) { up(); } ed.keys = false; over(); } });
    document.addEventListener('input', function (e) {
        if (film && e.target === film.bar) { run(false); frame(+film.bar.value); }
        if (ed && e.target.hasAttribute('data-word')) { later(); }
        if (night && e.target.hasAttribute('data-trails')) { paint(night.svg, night.map, night.v, e.target.checked); }
    });
    document.addEventListener('submit', function (e) {
        if (night && e.target === night.pad) {
            e.preventDefault(); e.stopImmediatePropagation();
            press(e.submitter ? e.submitter.value : '.');
        } else if (ed && ed.box.contains(e.target) && (ed.dirty || ed.sending)) {     // save first, then go
            var form = e.target, b = e.submitter;
            e.preventDefault(); e.stopImmediatePropagation();
            ed.after = [function () { if (!b.disabled) { form.requestSubmit(b); } }];
            save();
        }
    }, true);

    function look() {
        night = null; film = null;
        if (ed) { stopFilm(); clearTimeout(ed.timer); }
        ed = null;
        var n = $('[data-night]'), d = $('[data-edit]');
        if (n) { startNight(n); }
        if (d) { startEditor(d); }
    }
    document.addEventListener('mcc:leave', function () { if (ed && ed.dirty) { save(true); } });
    document.addEventListener('mcc:swap', function (e) {
        if (!e.detail.nav && /vaults\.php/.test(e.detail.url || '')) { history.replaceState(null, '', e.detail.url); }
        look();
    });
    window.addEventListener('pagehide', function () { if (ed && ed.dirty) { save(true); } });
    look();
})();
