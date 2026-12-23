/* Heists, two things.
   While the page shows a crew, ask every few seconds whether anything has changed, and load it again if so. Nothing is asked when the
   tab is hidden, when somebody is filling something in, on the board and the report, or while a breath is held.
   The held breath: when a choice has been made, the page arrives with .h-breath on it (engine/mods/HeistView.php). It is shown first, for
   about three seconds, and the answer, the money and the notices wait behind it. A tap anywhere on it, or Escape, goes straight to the end. */
(function () {
    'use strict';
    if (!window.MCC || !window.fetch) { return; }
    var asking = false, timers = [], stop = null, was = {};
    var CARD = ['.player .wallet', '.player .meters', '.player .who', '.notices'];

    /** The player card as it was when this page was made: put back while a breath is held, or the sum in the corner would say how it went. */
    function remember() { CARD.forEach(function (sel) { var el = document.querySelector(sel); if (el && !stop) { was[sel] = settled(el.cloneNode(true)).innerHTML; } }); }
    /** A figure that js/play.js is still counting up is written out in full: it would stop where it was when it is taken off the page. */
    function settled(el) {
        el.querySelectorAll('[data-live] > .sr').forEach(function (s) { var f = s.parentNode; f.textContent = s.textContent; f.style.minWidth = ''; });
        return el;
    }
    function sum(html) { var m = /data-live=["']money["'][^>]*>\D*([\d,]+)/.exec(html || ''); return m ? parseInt(m[1].replace(/,/g, ''), 10) : null; }

    function hold(root) {
        var box = root.querySelector('.h-breath'), html = document.documentElement;
        if (!box) { return; }
        if (MCC.calm || document.hidden) { box.remove(); return; }
        var all = box.parentNode, heat = box.querySelector('.h-heat'), kept = {}, money = sum(was['.player .wallet']);
        CARD.forEach(function (sel) {
            var el = document.querySelector(sel);
            if (!el || was[sel] === undefined) { return; }
            kept[sel] = Array.from(settled(el).childNodes);
            el.innerHTML = was[sel];
        });
        function later(ms, fn) { timers.push(setTimeout(fn, ms)); }
        function step(n) { box.classList.add('hb-s' + n); }
        function warm(to, s) { heat.style.setProperty('--t', s); heat.style.setProperty('--v', to + '%'); }
        /** @param gone the page itself has been changed, so its card is newer than the one kept here */
        stop = function (gone) {
            stop = null;
            timers.splice(0).forEach(clearTimeout);
            html.classList.remove('h-hush');
            document.removeEventListener('keydown', key);
            all.classList.remove('h-held');
            box.hidden = true;
            if (gone !== true) {
                CARD.forEach(function (sel) { var el = document.querySelector(sel); if (el && kept[sel]) { el.replaceChildren.apply(el, kept[sel]); } });
                var purse = document.querySelector('.player [data-live="money"]');
                if (purse && money !== null) { MCC.count(purse, money); }
            }
            remember();
            box.classList.remove('playing');            // js/play.js is waiting for this to show the card and play its sound
        };
        function key(e) { if (e.key === 'Escape') { stop(); } }
        html.classList.add('h-hush');
        all.classList.add('h-held');
        box.hidden = false;
        box.classList.add('playing');
        box.addEventListener('click', function () { if (stop) { stop(); } });
        document.addEventListener('keydown', key);
        var top = window.innerWidth <= 900 ? 90 : 20, h = all.querySelector('h3') || box, at = h.getBoundingClientRect().top;
        if (at < top || at > window.innerHeight / 3) { window.scrollTo({ top: Math.max(0, at + window.scrollY - top), behavior: 'auto' }); }
        later(1150, function () { step(2); warm(box.getAttribute('data-low'), '1.25s'); });
        later(2450, function () { step(3); warm(box.getAttribute('data-to'), '.15s'); MCC.play(box.getAttribute('data-tone')); });
        var n = box.querySelector('[data-count]');
        if (!n) { later(3150, stop); return; }
        var bags = box.querySelectorAll('.hb-bags i'), end = parseInt(n.textContent.replace(/\D/g, ''), 10) || 0, done = 3000 + bags.length * 260;
        n.textContent = '$0';
        later(2900, function () { step(4); });
        bags.forEach(function (b, i) {
            later(3000 + i * 260, function () { b.classList.add('in'); n.textContent = '$' + Math.round(end * (i + 1) / bags.length).toLocaleString('en-US'); MCC.play('coin'); });
        });
        if (box.querySelector('.hb-gone')) { later(done + 350, function () { step(5); MCC.play('hit'); }); done += 1500; }
        later(done + 350, stop);
    }

    function look() {
        var here = document.querySelector('[data-heist-live]'), at = document.activeElement;
        if (!here || asking || stop || document.hidden || document.querySelector('.page form.sending') || (at && /^(INPUT|SELECT|TEXTAREA)$/.test(at.tagName))) { return; }
        asking = true;
        fetch('heist.php?peek=1', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                var now = document.querySelector('[data-heist-live]');
                if (d && now && !stop && d.at !== now.getAttribute('data-heist-live')) { return window.MCC.refresh('heist.php'); }
            })
            .catch(function () { /* offline: try again next time */ })
            .finally(function () { asking = false; });
    }
    document.addEventListener('submit', function (e) { if (stop) { e.preventDefault(); } else { remember(); } }, true);
    document.addEventListener('mcc:swap', function (e) { if (stop) { stop(true); } if (!e.detail.nav) { hold(e.detail.root); } remember(); });
    // news that comes while a breath is held would tell: it is left, and comes again with the next round
    document.addEventListener('mcc:live', function (e) { if (stop) { e.stopImmediatePropagation(); } }, true);
    document.addEventListener('mcc:live', look);          // something has changed for this player: it may be this
    document.addEventListener('mcc:leave', function () { if (stop) { stop(true); } });
    remember();
    setInterval(look, 4000);
    document.addEventListener('visibilitychange', look);
})();
