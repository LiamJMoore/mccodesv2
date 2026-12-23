/* LMCodes: loft.php. Puts the real room (js/loft/) where the drawn one stands, and lets its owner move things about in it.
   Everything here can also be done from the lists on the page. */
(function () {
    'use strict';
    var MCC = window.MCC || {}, R = null, canvas = null, stage = null, scene = null, files = null, arranging = false, sel = 0, ghost = null, timer = 0, queue = Promise.resolve(), tags = {}, full = false, thumbs = {}, eye = null, gone = false, up = false;
    var $ = function (q, el) { return (el || document).querySelector(q); }, all = function (q, el) { return Array.from((el || document).querySelectorAll(q)); };
    function el(tag, cls, text) { var n = document.createElement(tag); if (cls) { n.className = cls; } if (text !== undefined) { n.textContent = text; } return n; }
    function button(text, fn, label) { var b = el('button', 'ghost', text); b.type = 'button'; if (label) { b.setAttribute('aria-label', label); b.title = label; } b.addEventListener('click', fn); return b; }
    function say(t) { var s = $('[data-loft-says]', stage), l = $('.loft-word', stage); if (s) { s.textContent = t; } if (l) { l.textContent = t; } }
    function load() {
        if (!files) { files = stage.getAttribute('data-loft').split(' ').reduce(function (p, src) { return p.then(function () { return new Promise(function (ok, no) { if ($('script[src="' + src + '"]')) { ok(); return; } var s = el('script'); s.src = src; s.onload = ok; s.onerror = no; document.head.appendChild(s); }); }); }, Promise.resolve()); files.catch(function () { files = null; }); }
        return files;
    }

    // ---- the room itself
    /** One word kept between visits: 'try' while the room is starting. If it is still there next time, the browser did not live through it. */
    function mark(v) { try { if (v) { localStorage.setItem('mcc-loft', v); } else { localStorage.removeItem('mcc-loft'); } } catch (e) {} }
    function marked() { try { return localStorage.getItem('mcc-loft') === 'try'; } catch (e) { return false; } }
    /** The drawn room stays, and the real one waits to be asked for. */
    function offer(why) { var b = $('.loft-bar', stage), g = el('div', 'loft-row'); if (!b) { return; } g.append(button('Walk round it', function () { mark(''); b.hidden = true; b.replaceChildren(); open(); })); b.replaceChildren(g); b.hidden = false; say(why); g.append(el('small', '', why)); }
    function open() {
        stage = $('.loft-stage'); if (!stage || !window.WebGL2RenderingContext) { return; }
        scene = JSON.parse($('.loft-json', stage).textContent); var mine = stage;
        if (R) { put(); R.set(scene); dress(); return; }
        if (marked()) { offer('Last time it was too much for this browser, so here is the drawn one.'); return; }
        mark('try');
        load().then(function () {
            if (gone || stage !== mine || R) { return; }
            var small = Math.min(screen.width, innerWidth) < 700; canvas = el('canvas', 'loft-canvas'); canvas.tabIndex = 0; canvas.setAttribute('role', 'application');
            try { R = window.MCCLoft.make(canvas, { small: small, detail: small ? .72 : 1, still: !!MCC.calm }); if (!R) { mark(''); return; } put(); R.onlost = function () { shut(); up = false; if (stage && !gone) { offer('The graphics stopped, so here is the drawn one.'); } }; R.onready = function () { up = true; if (stage) { stage.classList.add('live'); } setTimeout(function () { if (R) { mark(''); } }, 3000); }; R.onframe = follow; R.set(scene); window.MCCLoftRoom = R; } catch (e) { if (window.console) { console.warn(e); } shut(); mark(''); return; }
            hands(); eye = new IntersectionObserver(function (s) { R && R.show(s[s.length - 1].isIntersecting && !document.hidden); }); eye.observe(canvas); dress();
        }).catch(function () { mark(''); });
    }
    function put() { var v = $('.loft-view', stage); v.appendChild(canvas); canvas.setAttribute('aria-label', 'The room. Drag or use the arrow keys to look round, plus and minus to come closer. What is in it is listed on this page.'); }
    function shut() { up = false; if (R) { var r = R; R = null; window.MCCLoftRoom = null; r.end(); } if (eye) { eye.disconnect(); eye = null; } if (canvas) { canvas.remove(); canvas = null; } if (stage) { stage.classList.remove('live', 'wide'); all('.loft-tag', stage).forEach(function (n) { n.remove(); }); var b = $('.loft-bar', stage); if (b) { b.hidden = true; b.replaceChildren(); } } document.documentElement.classList.remove('loft-wide'); arranging = false; full = false; tags = {}; }
    /** The buttons under it, and the faces over people's heads. */
    function dress() {
        stage.classList.toggle('live', up); tags = {}; all('.loft-tag', stage).forEach(function (n) { n.remove(); }); arranging = false; canvas.style.touchAction = ''; sel = 0; ghost = null;
        scene.people.forEach(function (p) { var li = $('[data-person="' + p[0] + '"]'), pic = li && $('img,svg', li), link = li && $('a', li); if (!pic) { return; } var t = el('a', 'loft-tag'); if (link) { t.href = link.getAttribute('href'); } t.tabIndex = -1; t.setAttribute('aria-hidden', 'true'); pic = pic.cloneNode(true); pic.removeAttribute('loading'); t.append(pic, el('span', '', p[1])); $('.loft-view', stage).append(t); tags[p[0]] = t; });
        bar(); shop();
    }
    function follow() {
        if (!stage || !canvas) { return; } var on = R.view === 'room' && !arranging, w = canvas.clientWidth, h = canvas.clientHeight, had = []; Object.keys(tags).forEach(function (k) { tags[k].style.display = 'none'; });
        R.people().sort(function (a, b) { return (a.at ? a.at[2] : 99) - (b.at ? b.at[2] : 99); }).forEach(function (p) { var t = tags[p.key]; if (!t) { return; } var ok = on && p.at && p.at[0] > 20 && p.at[0] < w - 20 && p.at[1] > 34 && p.at[1] < h - 10; if (ok) { t.style.display = ''; t.classList.toggle('mute', had.some(function (q) { return Math.hypot(q[0] - p.at[0], q[1] - p.at[1]) < 58; })); had.push(p.at); t.style.transform = 'translate(' + p.at[0].toFixed(1) + 'px,' + p.at[1].toFixed(1) + 'px)'; } });
    }
    function look(name) { if (arranging) { arrange(false); } R.go(name); bar(); }
    function wide() { full = !full; stage.classList.toggle('wide', full); document.documentElement.classList.toggle('loft-wide', full); R.resize(); bar(); canvas.focus({ preventScroll: true }); }
    function bar() {
        var b = $('.loft-bar', stage), g, at = document.activeElement && b.contains(document.activeElement) ? document.activeElement.textContent : ''; b.hidden = false; b.replaceChildren();
        if (arranging) { tools(b); } else {
            g = el('div', 'loft-row'); [['room', 'The room'], ['window', 'The window'], ['fire', 'The fire'], ['shelf', 'The shelf'], ['street', 'The street']].forEach(function (v) { if (v[0] === 'shelf' && !scene.things.some(function (t) { return t[3] && /^(trophyshelf|cabinet|medalboard)$/.test(t[1]); })) { return; } var x = button(v[1], function () { look(v[0]); }); x.setAttribute('aria-pressed', String(R.view === v[0])); g.append(x); });
            if (stage.hasAttribute('data-mine')) { var a = button('Arrange', function () { arrange(true); }); a.className = 'loft-do'; g.append(a); } g.append(button(full ? 'Smaller' : 'Fill the screen', wide)); b.append(g);
        }
        if (at) { var f = all('button', b).filter(function (x) { return x.textContent === at && !x.disabled; })[0]; if (f) { f.focus({ preventScroll: true }); } }
    }

    // ---- hands: mouse, fingers and keys
    function hands() {
        var on = {}, was = 0, grab = null, moved = 0;
        canvas.addEventListener('pointerdown', function (e) { canvas.setPointerCapture(e.pointerId); on[e.pointerId] = [e.clientX, e.clientY]; moved = 0; was = 0; if (Object.keys(on).length > 1) { grab = null; return; } if (arranging) { var id = R.pick(e.clientX, e.clientY); if (id && id === sel || id && e.pointerType === 'mouse') { choose(id); grab = [id, spot(e)]; } else { grab = null; } } });
        canvas.addEventListener('pointermove', function (e) {
            var p = on[e.pointerId]; if (!p) { return; } var dx = e.clientX - p[0], dy = e.clientY - p[1], n = Object.keys(on); on[e.pointerId] = [e.clientX, e.clientY]; moved += Math.abs(dx) + Math.abs(dy);
            if (n.length > 1) { var a = on[n[0]], b = on[n[1]], d = Math.hypot(a[0] - b[0], a[1] - b[1]); if (was) { R.zoom(was / d); } was = d; return; }
            if (grab) { if (moved > 5) { drag(e, grab); } return; }
            R.orbit(dx / canvas.clientWidth * 2.6, dy / canvas.clientHeight * 1.5);
        });
        function up(e) { if (!on[e.pointerId]) { return; } delete on[e.pointerId]; was = 0; if (grab && moved > 5) { settle(true); } else if (arranging && moved <= 8 && e.type === 'pointerup') { choose(R.pick(e.clientX, e.clientY)); } grab = null; }
        canvas.addEventListener('pointerup', up); canvas.addEventListener('pointercancel', up);
        canvas.addEventListener('wheel', function (e) { if (document.activeElement === canvas || full || arranging || e.ctrlKey) { e.preventDefault(); R.zoom(Math.exp(Math.max(-60, Math.min(60, e.deltaY)) * .0022)); } }, { passive: false });
        canvas.addEventListener('keydown', key);
    }
    function key(e) {
        var k = e.key, d = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[k]; if (e.altKey || e.metaKey) { return; }
        if ((k === 'z' || k === 'Z') && e.ctrlKey) { if (arranging) { e.preventDefault(); undo(); } return; } if (e.ctrlKey) { return; }
        if (d) { if (arranging && sel) { nudge(d[0], d[1], 0); } else { R.orbit(-d[0] * .14, d[1] * -.08); } } else if (k === '+' || k === '=') { R.zoom(.88); } else if (k === '-') { R.zoom(1.14); } else if (k === 'Escape') { if (sel) { choose(0); } else if (arranging) { arrange(false); } else if (full) { wide(); } else { return; } }
        else if (arranging && (k === 'r' || k === 'R')) { nudge(0, 0, 1); } else if (arranging && sel && (k === 'Delete' || k === 'Backspace')) { box(); } else if (arranging && (k === 'n' || k === 'p')) { step(k === 'n' ? 1 : -1); } else if (arranging && k === 'Enter') { settle(true); } else { return; } e.preventDefault();
    }

    // ---- moving things. The rules are those of loft_fits() in engine/mods/Loft.php, which has the last word
    function K(t) { return scene.kinds[t[1]]; }
    function rect(k, x, y, turn) { return turn % 2 ? [x, y, k.d, k.w] : [x, y, k.w, k.d]; }
    function meet(a, b) { return a[0] < b[0] + b[2] && b[0] < a[0] + a[2] && a[1] < b[1] + b[3] && b[1] < a[1] + a[3]; }
    function the(k) { var n = k.name, f = function (s) { return s.charAt(0).toLowerCase() + s.slice(1); }; return /^(Somebody|Untitled)/.test(n) ? f(n) : 'the ' + f(n.replace(/^(The|A) /, '')); }
    function big(s) { return s.charAt(0).toUpperCase() + s.slice(1); }
    function against(r, turn) { return turn === 0 && r[1] === 0 ? 'back' : (turn === 1 && r[0] === 0 ? 'left' : (turn === 3 && r[0] + r[2] === scene.w ? 'right' : '')); }
    function fits(k, x, y, turn, not) {
        var r = rect(k, x, y, turn), l = k.layer, hang = l === 'wall' || l === 'glass', wall = hang ? against(r, turn) : '', i; if (x < 0 || y < 0 || r[0] + r[2] > scene.w || r[1] + r[3] > scene.d) { return 'That is through the wall.'; }
        if (hang && !wall) { return l === 'wall' ? 'It hangs on a wall. Put its back to one.' : 'It hangs at a window, so it needs a wall behind it.'; }
        var a = wall === 'back' ? r[0] * 50 : r[1] * 50, z = wall === 'back' ? (r[0] + r[2]) * 50 : (r[1] + r[3]) * 50; if (l === 'wall' && scene.panes.some(function (p) { return p[0] === wall && p[1] < z - 10 && p[2] > a + 10; })) { return 'You cannot hang that on glass.'; }
        if (l !== 'rug' && l !== 'ceil') { var built = [[[0, scene.fire[0], 1, scene.fire[1]], scene.fire[2] === 'stove' ? 'the stove' : 'the hearth'], [[scene.w - 1, scene.d - 3, 1, 2], 'the door']].concat(scene.posts.map(function (p) { return [[p[0], p[1], 1, 1], 'a post']; })); for (i = 0; i < built.length; i++) { if (meet(r, built[i][0])) { return 'That is where ' + built[i][1] + ' is.'; } } }
        for (i = 0; i < scene.things.length; i++) {
            var t = scene.things[i], o = K(t), q; if (!t[3] || t[0] === not) { continue; } q = rect(o, t[4], t[5], t[6]); if (!meet(r, q)) { continue; }
            if (o.layer === l && (!hang || t[6] === turn)) { return big(the(o)) + ' is in the way.'; } if (l === 'top' && o.layer === 'floor' && !o.top) { return 'Nothing will stand on ' + the(o) + '.'; } if (l === 'floor' && o.layer === 'top' && !k.top) { return 'It would crush ' + the(o) + '.'; }
            if (l === 'wall' && o.layer === 'floor' && o.tall > 125 && wall === against(q, t[6]) || l === 'floor' && o.layer === 'wall' && k.tall > 125 && against(r, turn) && t[6] === turn) { return 'Nobody would see ' + the(l === 'wall' ? k : o) + ' behind ' + the(l === 'wall' ? o : k) + '.'; }
        } return '';
    }
    function find(id) { return scene.things.filter(function (t) { return t[0] === id; })[0]; }
    function arrange(on) { settle(false); arranging = on; sel = 0; R.hold(null); canvas.style.touchAction = on ? 'none' : ''; if (on) { if (R.view !== 'room') { R.go('room'); } say('Press a thing and drag it. Arrow keys move it, R turns it.'); canvas.focus({ preventScroll: true }); } bar(); follow(); }
    function choose(id) {
        if (id === sel) { return; } settle(false); sel = id; ghost = null; if (id) { var t = find(id); ghost = { id: id, x: t[4], y: t[5], turn: t[6], bad: '' }; R.hold(ghost); say(K(t).name); } else { R.hold(null); say('Nothing in hand.'); } bar();
    }
    function step(d) { var l = scene.things.filter(function (t) { return t[3]; }).sort(function (a, b) { return a[5] - b[5] || a[4] - b[4]; }), i = l.findIndex(function (t) { return t[0] === sel; }); if (l.length) { choose(l[(i + d + l.length) % l.length][0]); } }
    function spot(e) { var t = find(sel), k = K(t), a = R.aim(e.clientX, e.clientY, k.layer, k.layer === 'top' ? .7 : (k.layer === 'ceil' ? scene.h / 100 : 0)); return a ? [a[0] - ghost.x, a[1] - ghost.y] : [k.w / 2, k.d / 2]; }
    function drag(e, g) {
        var t = find(sel), k = K(t), a = R.aim(e.clientX, e.clientY, k.layer, k.layer === 'top' ? .7 : (k.layer === 'ceil' ? scene.h / 100 : 0)); if (!a) { return; } var turn = a[2] < 0 ? ghost.turn : a[2], r = rect(k, 0, 0, turn), x, y;
        if (a[2] >= 0) { x = turn === 1 ? 0 : (turn === 3 ? scene.w - r[2] : Math.round(a[0] - r[2] / 2)); y = turn === 0 ? 0 : Math.round(a[1] - r[3] / 2); } else { x = Math.round(a[0] - g[1][0]); y = Math.round(a[1] - g[1][1]); }
        to(Math.max(0, Math.min(scene.w - r[2], x)), Math.max(0, Math.min(scene.d - r[3], y)), turn);
    }
    function to(x, y, turn) { if (ghost.x === x && ghost.y === y && ghost.turn === turn) { return; } var k = K(find(sel)); ghost = { id: sel, x: x, y: y, turn: turn, bad: fits(k, x, y, turn, sel) }; R.hold(ghost); say(ghost.bad || k.name + ', ' + (x + 1) + ' across and ' + (y + 1) + ' down'); }
    function nudge(dx, dy, dt) {
        if (!ghost) { return; } var k = K(find(sel)), hang = k.layer === 'wall' || k.layer === 'glass', turn = (ghost.turn + dt) % 4, x = ghost.x + dx, y = ghost.y + dy; clearTimeout(timer);
        if (hang) { if (dt) { turn = { 0: 3, 3: 1, 1: 0 }[ghost.turn]; } var r = rect(k, 0, 0, turn); if (turn === 0) { y = 0; if (dt) { x = 1; } } else { x = turn === 1 ? 0 : scene.w - r[2]; if (dt) { y = 1; } } }
        r = rect(k, 0, 0, turn); to(Math.max(0, Math.min(scene.w - r[2], x)), Math.max(0, Math.min(scene.d - r[3], y)), turn); timer = setTimeout(function () { settle(false); }, 700);
    }
    /** Put down what is in hand, if it can stand there. back: if it cannot, back to where it was. */
    function settle(back) {
        clearTimeout(timer); if (!ghost) { return; } var t = find(sel); if (!t || t[4] === ghost.x && t[5] === ghost.y && t[6] === ghost.turn) { return; }
        if (ghost.bad) { if (back || !arranging) { var why = ghost.bad; ghost = { id: sel, x: t[4], y: t[5], turn: t[6], bad: '' }; R.hold(ghost); say(why); } return; }
        t[4] = ghost.x; t[5] = ghost.y; t[6] = ghost.turn; if (MCC.tap) { MCC.tap(8); } send({ 'do': 'put', thing: t[0], x: t[4], y: t[5], turn: t[6] });
    }
    function send(what) {
        var on = stage, form = new URLSearchParams(Object.assign({ quiet: 1, tk: on.getAttribute('data-tk') }, what));
        queue = queue.then(function () { return fetch(on.getAttribute('data-to'), { method: 'POST', credentials: 'same-origin', body: form }); }).then(function (r) { return r.text(); }).then(function (h) {
            var m = h.match(/id='loft-word'>([^<]*)</); if (!m) { throw 0; } if (stage !== on || !R) { return; } var w = JSON.parse(m[1]), same = JSON.stringify(w.things) === JSON.stringify(scene.things); if (!w.ok) { say(w.why); }
            if (!same) { scene.things = w.things; var t = sel && find(sel); if (!t || !t[3]) { sel = 0; ghost = null; R.hold(null); } else { ghost = { id: sel, x: t[4], y: t[5], turn: t[6], bad: '' }; } R.set(scene, true); if (ghost) { R.hold(ghost); } }
            if (w.ok && what['do'] === 'step') { choose(what.thing); } if (w.ok && what['do'] === 'undo') { say('As it was.'); } bar();
        }).catch(function () { say('No answer. Load the page again to see how it stands.'); });
    }
    function box() { var id = sel; if (!id) { return; } clearTimeout(timer); say(K(find(id)).name + ' is in a box.'); send({ 'do': 'box', thing: id }); }
    function undo() { settle(false); send({ 'do': 'undo' }); }
    function tools(b) {
        var g = el('div', 'loft-row'), t = sel && find(sel), boxed = scene.things.filter(function (q) { return !q[3]; }), w = el('p', 'loft-word', t ? K(t).name : 'Press a thing and drag it. Arrow keys move it, R turns it.'), done = button('Done', function () { arrange(false); }); done.className = 'loft-do'; b.append(w);
        if (t) { [['\u2190', -1, 0, 0, 'Left'], ['\u2191', 0, -1, 0, 'Toward the windows'], ['\u2193', 0, 1, 0, 'Toward the front'], ['\u2192', 1, 0, 0, 'Right'], ['Turn', 0, 0, 1]].forEach(function (d) { g.append(button(d[0], function () { nudge(d[1], d[2], d[3]); }, d[4])); }); g.append(button('Box it', box)); var a = el('a', 'btn ghost', 'Colours and price'); a.href = 'loft.php?see=things&thing=' + sel + '#one'; g.append(a); }
        g.append(button('Next thing', function () { step(1); }), button('Undo', undo), button(full ? 'Smaller' : 'Fill the screen', wide), done); b.append(g);
        if (boxed.length) { var l = el('label', 'loft-boxes', 'In boxes '), s = el('select'); s.append(new Option('Take something out', '')); boxed.forEach(function (q) { s.append(new Option(K(q).name, q[0])); }); s.addEventListener('change', function () { if (s.value) { settle(false); send({ 'do': 'step', way: 'auto', thing: Number(s.value) }); } }); l.append(s); b.append(l); }
    }

    // ---- the furniture book: each piece as it really is, one a frame, when it comes into sight
    function shop() {
        var list = all('.loft-pic[data-piece]'), seen, todo = [], busy = false; if (!list.length || !R) { return; }
        function next() { var n = todo.shift(); if (!n || !R) { busy = false; return; } busy = true; paint(n); setTimeout(next, 24); }
        function paint(n) { var kind = n.getAttribute('data-piece'), at = $('input[name=col]:checked', n.closest('li') || n), col = Number(at ? at.value : n.getAttribute('data-col')) || 0, k = kind + col, was = $('canvas', n); if (!thumbs[k]) { thumbs[k] = R.piece(kind, col, { cols: n.getAttribute('data-cols').split(' '), layer: n.getAttribute('data-layer') }, 264); } if (!thumbs[k]) { return; } var c = el('canvas'); c.width = c.height = 264; c.getContext('2d').drawImage(thumbs[k], 0, 0); c.setAttribute('aria-hidden', 'true'); if (was) { was.replaceWith(c); } else { n.append(c); n.classList.add('real'); } }
        seen = new IntersectionObserver(function (s) { s.forEach(function (x) { if (x.isIntersecting) { seen.unobserve(x.target); todo.push(x.target); } }); if (!busy) { next(); } }, { rootMargin: '200px' }); list.forEach(function (n) { seen.observe(n); (n.closest('li') || n).addEventListener('change', function () { if (R) { paint(n); } }); });
    }

    // ---- going between the tabs that share the room, without taking it down
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[data-in]'); if (!a || !R || !stage || !stage.hasAttribute('data-mine') || e.button || e.metaKey || e.ctrlKey || e.shiftKey || !MCC.swap) { return; }
        var u = new URL(a.href), see = u.searchParams.get('see'); if (see && ['things', 'book', 'address'].indexOf(see) < 0) { return; }
        e.preventDefault(); e.stopPropagation(); settle(false); if (full) { wide(); } var at = MCC.place;
        queue.then(function () { return fetch(u.href, { credentials: 'same-origin' }); }).then(function (r) { return r.arrayBuffer(); }).then(function (b) { if (at !== MCC.place) { return; } if (!MCC.swap(new TextDecoder('windows-1252').decode(b), u.href)) { throw 0; } history.replaceState(null, '', u.href); var to = u.hash && $(u.hash), on = $('.loft .tabs .on'); if (to) { to.scrollIntoView({ block: 'nearest' }); } else if (on && a.closest('.tabs')) { on.focus({ preventScroll: true }); } if (MCC.tell && on) { MCC.tell(on.textContent); } }).catch(function () { location.href = u.href; });
    }, true);
    document.addEventListener('mcc:swap', function (e) { if (e.detail.nav) { return; } clearTimeout(timer); document.documentElement.classList.remove('loft-wide'); full = false; open(); if (!$('.loft-stage')) { shut(); } });
    document.addEventListener('mcc:leave', function () { settle(false); gone = true; mark(''); shut(); });
    window.addEventListener('pagehide', function () { mark(''); });
    document.addEventListener('visibilitychange', function () { if (R) { R.show(!document.hidden); } });
    var wait = 0; window.addEventListener('resize', function () { clearTimeout(wait); wait = setTimeout(function () { if (R) { R.resize(); } }, 120); });
    if (!((navigator.connection || {}).saveData)) { open(); }
})();
