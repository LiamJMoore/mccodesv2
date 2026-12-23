/* LMCodes: the Drafting Room, the drafting table: drawing with a mouse, a finger or the keys. What is wrong with a plan is the server's to say. Fetched by js/page/vaults.js. */
(function () {
    'use strict';
    var kit = window.MCC && window.MCC.drafts;
    if (!kit || !kit.start('table')) { return; }
    var W = kit.W, SIDES = kit.SIDES, $ = kit.$, data = kit.data, next = kit.next, way = kit.way, square = kit.square, px = kit.px, py = kit.py, cells = kit.cells, layer = kit.layer, make = kit.make, use = kit.use, fill = kit.fill, under = kit.under, post = kit.post, stand = kit.stand, token = kit.token, trailOf = kit.trailOf;

    function upright(map, at) {
        var solid = function (d) { var n = next(at, d); return n < 0 || '#=dlsVP'.indexOf(map[n]) >= 0 ? 1 : 0; };
        return solid(0) + solid(2) > solid(1) + solid(3);
    }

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
        var b = e.target.closest ? e.target.closest('button') : null;
        if (!b) { return; }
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
    document.addEventListener('input', function (e) { if (ed && e.target.hasAttribute('data-word')) { later(); } });
    document.addEventListener('submit', function (e) {
        if (ed && ed.box.contains(e.target) && (ed.dirty || ed.sending)) {        // save first, then go
            var form = e.target, b = e.submitter;
            e.preventDefault(); e.stopImmediatePropagation();
            ed.after = [function () { if (!b.disabled) { form.requestSubmit(b); } }];
            save();
        }
    }, true);

    function drop() { if (ed) { clearInterval(ed.film); clearTimeout(ed.timer); } ed = null; }
    function look() {
        var d = $('[data-edit]');
        drop();
        if (d) { startEditor(d); }
    }
    function away() { if (ed && ed.dirty) { save(true); } }
    document.addEventListener('mcc:leave', function () { away(); drop(); });
    document.addEventListener('mcc:swap', function (e) { if (!e.detail.nav) { look(); } });
    window.addEventListener('pagehide', away);
    look();
})();
