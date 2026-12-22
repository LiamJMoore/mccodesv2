/* LMCodes: night work. The card as it will look, crosses on a wall (kept in this browser only), and the noise of a bout. */
(function () {
    'use strict';
    function key(w) { return 'nw-wall-' + w.getAttribute('data-wall'); }
    function read(k) { try { return JSON.parse(localStorage.getItem(k)) || []; } catch (e) { return []; } }
    function draw(w) {
        var off = read(key(w)), pick = document.getElementById('nw-who');
        w.querySelectorAll('[data-rule]').forEach(function (b) {
            var id = b.getAttribute('data-rule'), on = off.indexOf(id) > -1;
            b.setAttribute('aria-pressed', on ? 'true' : 'false');
            var o = pick && pick.querySelector('option[value="' + id + '"]');
            if (o) { o.disabled = on; o.hidden = on; if (on && o.selected) { pick.value = ''; } }
        });
    }
    function made() {
        var m = document.querySelector('.nw-make');
        if (!m) { return; }
        var v = function (n) { var i = m.querySelector('[name=' + n + ']:checked'); return i ? i : null; };
        var name = v('name'), card = v('card'), mark = v('mark'), cards = [];
        try { cards = JSON.parse(m.getAttribute('data-cards')); } catch (e) { return; }
        if (!name || !card || !mark) { return; }
        var box = document.createElement('div');
        box.innerHTML = cards[+card.value] || '';
        var svg = box.querySelector('svg'), t = svg.querySelectorAll('text'), p = name.value.split(' ');
        t[0].textContent = p[0]; t[1].textContent = p.slice(1).join(' ');
        svg.setAttribute('aria-label', name.value);
        svg.lastElementChild.innerHTML = mark.parentNode.querySelector('svg').innerHTML;
        m.querySelector('.nw-made .nw-card').replaceWith(svg);
    }
    function start(root) {
        root.querySelectorAll('[data-wall]').forEach(draw);
        var ring = root.querySelector('.nw-ring[data-hit="1"]');
        if (ring && window.MCC) { MCC.play('hit'); }
        if (ring && !(window.MCC && MCC.calm)) {
            ring.querySelectorAll('.nw-hp').forEach(function (h) { var w = h.querySelector('.was'), i = h.querySelectorAll('i')[1]; requestAnimationFrame(function () { requestAnimationFrame(function () { w.style.width = i.style.width; }); }); });
        }
        var out = root.querySelector('.play-out.jackpot, .outcome.jackpot, [data-tone=jackpot]') && root.querySelector('.nw-out');
        if (out) { out.classList.add('now'); }
    }
    document.addEventListener('click', function (e) {
            var b = e.target.closest('.nw-wall [data-rule]'), w = b && b.closest('[data-wall]');
            if (!w) { return; }
            var off = read(key(w)), id = b.getAttribute('data-rule'), i = off.indexOf(id);
            if (i > -1) { off.splice(i, 1); } else { off.push(id); }
            try { localStorage.setItem(key(w), JSON.stringify(off)); } catch (x) { /* no memory: the cross lasts until the page is left */ }
            draw(w);
        });
    document.addEventListener('change', function (e) { if (e.target.closest('.nw-make')) { made(); } });
    document.addEventListener('mcc:swap', function (e) { if (document.querySelector('.nw')) { start(e.detail && e.detail.root || document); } });
    start(document);
}());
