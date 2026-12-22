/* The Case File: string between the pins, and crossing suspects off. Both are only aids: the marks stay in this
   browser, and the string joins a clue to the people its own text names. Nothing here knows the answer. */
(function () {
    'use strict';
    var NS = 'http://www.w3.org/2000/svg';
    function board() { return document.querySelector('.board'); }
    function key(b) { return 'mcc-case-' + b.getAttribute('data-day'); }
    function marks(b) { try { return JSON.parse(localStorage.getItem(key(b)) || '[]'); } catch (e) { return []; } }
    function keep(b, list) {
        try {
            Object.keys(localStorage).forEach(function (k) { if (k.indexOf('mcc-case-') === 0 && k !== key(b)) { localStorage.removeItem(k); } });
            localStorage.setItem(key(b), JSON.stringify(list));
        } catch (e) { /* private window: the marks last until the page is left */ }
    }
    var live = null, liveKey = '';         // the marks, in case they cannot be stored

    function draw() {
        var b = board();
        if (!b) { return; }
        var svg = b.querySelector('.strings'), box = b.getBoundingClientRect(), at = {}, off = live || marks(b);
        b.querySelectorAll('[data-pin]').forEach(function (p) {
            var r = p.getBoundingClientRect();
            at[p.getAttribute('data-pin')] = [r.left - box.left + r.width / 2, r.top - box.top + r.height / 2];
        });
        svg.setAttribute('viewBox', '0 0 ' + box.width + ' ' + box.height);
        svg.replaceChildren();
        function string(a, z, cls) {
            if (!at[a] || !at[z]) { return; }
            var p = document.createElementNS(NS, 'path'), dx = at[z][0] - at[a][0], dy = at[z][1] - at[a][1], sag = cls ? 26 : 6;
            p.setAttribute('d', 'M' + at[a].join(' ') + 'q' + (dx / 2) + ' ' + (dy / 2 + sag) + ' ' + dx + ' ' + dy);
            if (cls) { p.setAttribute('class', cls); }
            svg.appendChild(p);
        }
        b.querySelectorAll('[data-suspect]').forEach(function (s) {
            var n = s.getAttribute('data-suspect'), gone = off.indexOf(n) >= 0 || s.classList.contains('clear');
            string('brief', 's' + n, gone ? 'slack' : '');
        });
        b.querySelectorAll('[data-to]').forEach(function (c) {
            var from = c.querySelector('[data-pin]').getAttribute('data-pin');
            c.getAttribute('data-to').split(' ').forEach(function (to) { if (to) { string(from, to, 'thin'); } });
        });
    }
    function show() {
        var b = board();
        if (!b) { return; }
        if (liveKey !== key(b)) { live = null; }           // a new day, a new case
        var off = live || marks(b);
        b.querySelectorAll('.suspect').forEach(function (s) {
            var n = s.getAttribute('data-suspect'), gone = off.indexOf(n) >= 0, k = s.querySelector('.strike'), pick = document.querySelector('[data-pick="' + n + '"]');
            if (!k) { return; }
            k.hidden = false;
            k.setAttribute('aria-pressed', gone ? 'true' : 'false');
            k.firstChild.nodeValue = gone ? 'Ruled out' : 'Rule out';
            s.classList.toggle('struck', gone);
            if (pick) { pick.classList.toggle('struck', gone); }
        });
        draw();
    }
    document.addEventListener('click', function (e) {
        var k = e.target.closest && e.target.closest('.strike'), b = board();
        if (!k || !b) { return; }
        var n = k.closest('.suspect').getAttribute('data-suspect'), off = live || marks(b), i = off.indexOf(n);
        if (i >= 0) { off.splice(i, 1); } else { off.push(n); }
        live = off;
        liveKey = key(b);
        keep(b, off);
        show();
    });
    document.addEventListener('mcc:swap', show);
    window.addEventListener('resize', draw);
    if (document.fonts && document.fonts.ready) { document.fonts.ready.then(draw); }
    show();
})();
