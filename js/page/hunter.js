/* LMCodes: the hunter's cork board and notebook. Cards can be dragged, or moved with the arrow keys, and tied together; trains
   and places can be crossed out. How it is left is kept on the server with the contract. None of this knows the answer. */
(function () {
    'use strict';
    var NS = 'http://www.w3.org/2000/svg', wide = window.matchMedia('(min-width:901px)');
    var state = null, id = '', tk = '', timer = 0, tying = '', moving = '', clock = 0;
    function box() { return document.querySelector('[data-hunt]'); }
    function cork() { return document.querySelector('ul.cork'); }
    function cards() { return Array.from(document.querySelectorAll('.cork .card')); }
    function plain(o) { return o && !Array.isArray(o) ? o : {}; }

    function keep() {
        clearTimeout(timer);
        timer = setTimeout(send, 700);
    }
    function send() {
        clearTimeout(timer);
        timer = 0;
        if (!state) { return; }
        fetch('hunter.php?pin=' + id, { method: 'POST', keepalive: true, credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'tk=' + encodeURIComponent(tk) + '&board=' + encodeURIComponent(JSON.stringify(state)) }).catch(function () { /* it is only how the board looks */ });
    }

    // ---- where the cards are. x is in thousandths of the board's width, y in pixels
    function lay() {
        var c = cork();
        if (!c) { return; }
        var free = wide.matches;
        c.classList.toggle('free', free);
        c.style.height = '';
        cards().forEach(function (k) { k.style.left = k.style.top = ''; });
        if (free) {
            var tall = [24, 24, 24, 24], low = 0;
            cards().forEach(function (k) {
                var at = state.at[k.dataset.card], col;
                if (!at) {                             // not put anywhere yet: the shortest column has room
                    col = tall.indexOf(Math.min.apply(null, tall));
                    at = [15 + col * 245, tall[col]];
                    state.at[k.dataset.card] = at;
                }
                k.style.left = at[0] / 10 + '%';
                k.style.top = at[1] + 'px';
                col = Math.max(0, Math.min(3, Math.round((at[0] - 15) / 245)));
                tall[col] = Math.max(tall[col], at[1] + k.offsetHeight + 24);
                low = Math.max(low, at[1] + k.offsetHeight);
            });
            c.style.height = low + 34 + 'px';
        }
        string();
    }
    function string() {
        var c = cork();
        if (!c) { return; }
        var svg = c.querySelector('.strings');
        if (!svg) {
            svg = document.createElementNS(NS, 'svg');
            svg.setAttribute('class', 'strings');
            svg.setAttribute('aria-hidden', 'true');
            c.appendChild(svg);
        }
        svg.replaceChildren();
        var from = svg.getBoundingClientRect(), pin = {};
        cards().forEach(function (k) {
            var r = k.querySelector('.pin').getBoundingClientRect();
            pin[k.dataset.card] = [r.left - from.left + r.width / 2, r.top - from.top + r.height / 2];
        });
        state.tie.forEach(function (t) {
            var a = pin[t[0]], b = pin[t[1]];
            if (!a || !b) { return; }
            var p = document.createElementNS(NS, 'path'), dx = b[0] - a[0], dy = b[1] - a[1];
            p.setAttribute('d', 'M' + a.join(' ') + 'q' + dx / 2 + ' ' + (dy / 2 + 16) + ' ' + dx + ' ' + dy);
            svg.appendChild(p);
        });
    }
    function put(k, x, y) {
        var most = 1000 - k.offsetWidth / cork().clientWidth * 1000;
        state.at[k.dataset.card] = [Math.round(Math.max(0, Math.min(most, x))), Math.round(Math.max(10, Math.min(3900, y)))];
        k.style.left = state.at[k.dataset.card][0] / 10 + '%';
        k.style.top = state.at[k.dataset.card][1] + 'px';
        var c = cork();
        c.style.height = Math.max.apply(null, cards().map(function (o) { return o.offsetTop + o.offsetHeight; })) + 34 + 'px';
        string();
    }

    // ---- crossing out
    function marks() {
        document.querySelectorAll('[data-out]').forEach(function (b) {
            var off = state.out.indexOf(b.dataset.out) >= 0;
            b.hidden = false;
            b.setAttribute('aria-pressed', off ? 'true' : 'false');
            b.parentNode.classList.toggle('struck', off);
        });
        // a city with every one of its trains crossed out goes faint on the chart
        var to = {};
        document.querySelectorAll('.trains [data-to]').forEach(function (r) { to[r.dataset.to] = to[r.dataset.to] || !r.classList.contains('struck'); });
        document.querySelectorAll('[data-line],.chart .to,[data-city]').forEach(function (n) {
            var c = n.dataset.line || n.dataset.dot || n.dataset.city;
            n.classList.toggle('off', !to[c]);
        });
    }

    function start() {
        var b = box();
        clearTimeout(clock);
        // an answer on its way: look again when it is due
        var due = Array.from(document.querySelectorAll('[data-in]')).map(function (n) { return +n.dataset.in; });
        if (due.length) { clock = setTimeout(function () { if (!moving && !document.querySelector('.card.up')) { location.reload(); } }, Math.max(3, Math.min.apply(null, due) + 2) * 1000); }
        if (!b) { state = null; return; }
        var was = {};
        try { was = JSON.parse(b.dataset.board) || {}; } catch (e) { /* begin again */ }
        state = { at: plain(was.at), tie: Array.isArray(was.tie) ? was.tie : [], out: Array.isArray(was.out) ? was.out : [] };
        id = b.dataset.hunt; tk = b.dataset.tk; tying = moving = '';
        b.querySelectorAll('.hold,.how').forEach(function (n) { n.hidden = false; });
        b.querySelectorAll('.grip').forEach(function (n) { n.hidden = !wide.matches; });
        marks();
        lay();
    }

    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('.strike,.tie,.grip'), k, i;
        if (!b || !state) { return; }
        if (b.classList.contains('strike')) {
            i = state.out.indexOf(b.dataset.out);
            if (i >= 0) { state.out.splice(i, 1); } else { state.out.push(b.dataset.out); }
            marks();
        } else if (b.classList.contains('grip')) {
            k = b.closest('.card').dataset.card;
            moving = moving === k ? '' : k;
            document.querySelectorAll('.grip').forEach(function (g) { g.setAttribute('aria-pressed', g.closest('.card').dataset.card === moving ? 'true' : 'false'); });
            return;
        } else {
            k = b.closest('.card').dataset.card;
            if (tying && tying !== k) {
                i = state.tie.findIndex(function (t) { return (t[0] === tying && t[1] === k) || (t[1] === tying && t[0] === k); });
                if (i >= 0) { state.tie.splice(i, 1); } else { state.tie.push([tying, k]); }
                tying = '';
                string();
            } else {
                tying = tying ? '' : k;
            }
            document.querySelectorAll('.tie').forEach(function (t) {
                var on = t.closest('.card').dataset.card === tying;
                t.setAttribute('aria-pressed', on ? 'true' : 'false');
                t.textContent = tying && !on ? 'To this' : 'Tie';
            });
            if (tying) { return; }
        }
        keep();
    });
    document.addEventListener('keydown', function (e) {
        var step = { ArrowLeft: [-20, 0], ArrowRight: [20, 0], ArrowUp: [0, -20], ArrowDown: [0, 20] }[e.key];
        if (!state || !moving) { return; }
        if (e.key === 'Escape') { document.querySelector('.grip[aria-pressed=true]').click(); return; }
        if (!step || !cork().classList.contains('free')) { return; }
        var k = document.querySelector('[data-card="' + moving + '"]'), at = state.at[moving];
        e.preventDefault();
        put(k, at[0] + step[0], at[1] + step[1]);
        keep();
    });
    document.addEventListener('pointerdown', function (e) {
        var k = e.target.closest && e.target.closest('.cork.free .card');
        if (!k || !state || e.button || e.target.closest('button')) { return; }
        var from = state.at[k.dataset.card].slice(), x = e.clientX, y = e.clientY, w = cork().clientWidth;
        function move(m) { k.classList.add('up'); m.preventDefault(); put(k, from[0] + (m.clientX - x) / w * 1000, from[1] + m.clientY - y); }
        function up() {
            document.removeEventListener('pointermove', move);
            document.removeEventListener('pointerup', up);
            document.removeEventListener('pointercancel', up);
            if (k.classList.contains('up')) { k.classList.remove('up'); keep(); }
        }
        e.preventDefault();
        document.addEventListener('pointermove', move);
        document.addEventListener('pointerup', up);
        document.addEventListener('pointercancel', up);
    });
    // anything still to be kept goes before a form does, so that the page that comes back has it
    document.addEventListener('submit', function () { if (timer) { send(); } }, true);
    window.addEventListener('pagehide', function () { if (timer) { send(); } });
    window.addEventListener('resize', function () { if (state) { document.querySelectorAll('.grip').forEach(function (n) { n.hidden = !wide.matches; }); lay(); } });
    if (document.fonts && document.fonts.ready) { document.fonts.ready.then(function () { if (state) { lay(); } }); }
    document.addEventListener('mcc:swap', function () {
        start();
        var h = document.querySelector('.meeting [data-now]'), v = document.querySelector('.meeting');
        if (h) { h.focus({ preventScroll: true }); if (v.getBoundingClientRect().top < 0) { v.scrollIntoView({ block: 'start' }); } }
    });
    start();
})();
