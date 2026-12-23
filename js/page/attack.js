/* Plays the last turn back, blow by blow: who moved, what it did, the bars sliding from what they were to what they
   are. The server has already decided everything and drawn the result; this only shows the way there. */
(function () {
    'use strict';
    var timers = [];
    function later(ms, fn) { timers.push(setTimeout(fn, ms)); }
    function width(n, max) { return Math.max(0, Math.min(100, n / Math.max(1, max) * 100)).toFixed(1) + '%'; }

    function bar(ring, side, hp) {
        var el = ring.querySelector('.hp[data-side="' + side + '"]'), max = Number(el.getAttribute('data-max'));
        el.querySelectorAll('i').forEach(function (i) { i.style.width = width(hp, max); });
        el.querySelector('span b').textContent = Number(hp).toLocaleString('en-US');
    }
    function act(fig, name, ms) {
        fig.classList.remove(name); void fig.getBoundingClientRect(); fig.classList.add(name);
        later(ms, function () { fig.classList.remove(name); });
    }
    function float(ring, side, text, small, kind) {
        var p = document.createElement('p');
        p.className = 'float f-' + side + ' ' + kind; p.setAttribute('aria-hidden', 'true'); p.textContent = text;
        if (small) { var s = document.createElement('small'); s.textContent = small; p.appendChild(s); }
        ring.querySelector('.alley').appendChild(p);
        later(850, function () { p.remove(); });
    }

    function play(ring, after) {
        var blows = [];
        try { blows = JSON.parse(ring.getAttribute('data-blows')) || []; } catch (e) { return; }
        if (!blows.length || !window.MCC) { return; }
        if (MCC.calm) { if (blows.some(function (b) { return b.d > 0; })) { MCC.play('hit'); } return; }
        var fig = { a: ring.querySelector('.c-a .fig'), d: ring.querySelector('.c-d .fig') };
        var man = ring.querySelector('.c-m .fig');
        var end = { a: fig.a.getAttribute('class'), d: fig.d.getAttribute('class') };
        if (man && blows.some(function (b) { return b.kh; })) { man.classList.remove('down'); }
        // stand everybody back up, and put the bars back to where they were, before the first frame is painted
        ring.classList.add('playing');
        ring.querySelectorAll('.hp i').forEach(function (i) { i.style.transition = 'none'; });
        ['a', 'd'].forEach(function (s) {
            fig[s].setAttribute('class', 'fig');
            var from = ring.querySelector('.hp[data-side="' + s + '"]').getAttribute('data-from');
            if (from !== null) { bar(ring, s, from); }
        });
        void ring.offsetWidth;
        ring.querySelectorAll('.hp i').forEach(function (i) { i.style.transition = ''; });

        var at = 40;
        blows.forEach(function (b) {
            var foe = b.s === 'a' ? 'd' : 'a', lands = b.m === 'heavy' ? 330 : 220;
            later(at, function () { act(fig[b.s], 'go-' + b.m, 620); });
            later(at + lands, function () {
                if (b.m === 'guard') { float(ring, b.s, 'Guard', '', 'soft'); return; }
                if (b.r === 'miss') { act(fig[foe], 'got-miss', 420); float(ring, foe, 'Miss', '', 'soft'); return; }
                MCC.play('hit');
                if (b.k && man) {            // the guard is in front for a moment, and has most of it
                    act(man.parentNode, 'step', 620);
                    act(man, 'got-hit', 380);
                    float(ring, 'm', b.k.toLocaleString('en-US'), 'Taken', 'soft');
                    if (b.kh) { later(200, function () { man.classList.add('down'); }); }
                }
                act(fig[foe], 'got-hit', 380);
                float(ring, foe, b.d.toLocaleString('en-US'), b.r === 'crit' ? 'Critical' : '', b.r);
                bar(ring, foe, b.hp);
                if (b.r === 'crit' || b.m === 'heavy') { var g = ring.querySelector('.alley'); g.classList.remove('thud'); void g.offsetWidth; g.classList.add('thud'); }
                if (b.up) {                  // down, and up again
                    bar(ring, foe, 0);
                    later(120, function () { fig[foe].classList.add('down'); });
                    later(620, function () { fig[foe].classList.remove('down'); bar(ring, foe, b.hp); float(ring, foe, 'Up again', '', 'soft'); });
                }
                if (b.hp === 0) { later(120, function () { fig[foe].classList.add('down'); }); }
            });
            at += lands + (b.up ? 1100 : 400);
        });
        later(at, function () {
            ['a', 'd'].forEach(function (s) { fig[s].setAttribute('class', end[s]); });
            ring.classList.remove('playing');
            if (after) { after(); }
        });
    }
    window.mccRing = play;            // stance.js plays a whole fight with it

    document.addEventListener('mcc:swap', function (e) {
        timers.forEach(clearTimeout); timers = [];
        var now = e.detail.root.querySelector('[data-live-now]'), ring = e.detail.root.querySelector('#ring');
        if (now) { try { document.dispatchEvent(new CustomEvent('mcc:live', { detail: JSON.parse(now.getAttribute('data-live-now')) })); } catch (x) { /* the next refresh will do it */ } }
        if (!ring) { return; }
        var top = ring.getBoundingClientRect().top, head = document.querySelector('.side');
        // on a phone, put the fight right under the player card, so the moves are on the screen with it
        var under = window.innerWidth <= 900 && head ? head.getBoundingClientRect().bottom - top + 6 : 0;
        if ((under > 0 && under < 160) || (under < -20 && ring.getAttribute('data-state') === 'on')) { window.scrollBy({ top: -under, behavior: MCC.calm ? 'auto' : 'smooth' }); }
        play(ring);
    });
})();
