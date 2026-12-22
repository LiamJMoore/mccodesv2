/* LMCodes: the Night Mail follows itself. It never asks on a clock: the live channel (js/shell/channel.js) says when something has
   happened on the line, and when a minute of a robbery runs out the page asks once for the next one (train_live.php). */
(function () {
    'use strict';
    var timer = 0, again = 0, busy = false, late = 0, seen = null;
    function live() { return document.getElementById('rl'); }
    function num(el, k) { return parseFloat(el.getAttribute('data-' + k)) || 0; }
    function calm() { return window.MCC && window.MCC.calm; }

    // on a phone the train is longer than the screen: look at the carriage that matters
    function look(scene) {
        if (!scene || scene.scrollWidth <= scene.clientWidth + 4) { return; }
        var at = num(scene, 'at'), wide = scene.scrollWidth, x = at ? (352 + (at - 1) * 224 + 105) / 1500 * wide : 0;
        scene.scrollTo({ left: Math.max(0, x - scene.clientWidth / 2), behavior: seen === null || calm() ? 'auto' : 'smooth' });
    }
    function put(html) {
        var old = live(), box = document.createElement('div');
        box.innerHTML = html;
        var now = box.querySelector('#rl');
        if (!old || !now) { return; }
        var a = old.querySelector('#rl-scene'), b = now.querySelector('#rl-scene'), scrolled = a ? a.scrollLeft : 0;
        var id = old.contains(document.activeElement) ? document.activeElement : null, key = id && id.value;
        if (a && b && a.innerHTML === b.innerHTML) { b.replaceWith(a); b = a; }       // the same picture: leave it running
        var beat = old.getAttribute('data-beat') !== now.getAttribute('data-beat');
        old.replaceWith(now);
        if (b) { b.scrollLeft = scrolled; if (beat || seen !== num(b, 'at')) { look(b); } seen = num(b, 'at'); }
        if (key) { var f = now.querySelector('button[value="' + key + '"]'); if (f) { f.focus({ preventScroll: true }); } }
        if (beat && now.querySelector('.rl-moves') && window.MCC) { window.MCC.tap('tick'); }
        // one's own part in it has ended, or begun: the rest of the page has something to say about it
        if (beat && (!old.getAttribute('data-beat') || !now.getAttribute('data-beat')) && window.MCC && !document.querySelector('.rl-form:focus-within')) { window.MCC.refresh(); }
        wait();
    }
    function ask() {
        var el = live();
        if (!el || busy || document.hidden || (window.MCC && window.MCC.busy())) { if (el && busy) { late = 1; } return; }
        busy = true; clearTimeout(timer);
        fetch('train_live.php?n=' + num(el, 'n') + '&rev=' + num(el, 'rev'), { credentials: 'same-origin' }).then(function (r) {
            if (r.status === 204) { return null; }
            if (!r.ok) { throw new Error(String(r.status)); }
            return r.arrayBuffer();
        }).then(function (b) {
            busy = false;
            if (b && live() === el) { put(new TextDecoder('windows-1252').decode(b)); } else if (!b) { wait(3000); }
            if (late) { late = 0; ask(); }
        }).catch(function (e) { busy = false; if (!/^4/.test(e.message)) { wait(8000); } });
    }
    // the end of this minute is known: ask then, once. A little apart, so that a crowd does not ask at the same moment
    function wait(ms) {
        clearTimeout(timer); clearTimeout(again);
        var el = live(), due = el ? num(el, 'due') : 0;
        if (!due && !ms) { return; }
        if (due || el.getAttribute('data-beat')) { timer = setTimeout(ask, ms || due * 1000 + 300 + Math.random() * 900); }
        var turn = el.querySelector('[data-again]');           // the leader has had first say
        if (turn) { again = setTimeout(function () { el.setAttribute('data-rev', '-1'); ask(); }, num(turn, 'again') * 1000); }
    }

    // ---- the captain's table, and "two of these"
    function count(form) {
        var table = form.querySelector('.rl-table'), sum = form.querySelector('.rl-sum');
        if (table && sum) {
            var spare = form.querySelector('[value=spare]'), have = num(table, 'men') + num(table, 'extra') + (spare && spare.checked ? 2 : 0), n = 0;
            table.querySelectorAll('input[type=number]').forEach(function (i) { n += parseInt(i.value, 10) || 0; });
            sum.textContent = n === have ? 'All ' + have + ' men have a place.' : (n < have ? (have - n) + ' of your ' + have + ' men are still standing on the platform.' : 'That is ' + (n - have) + ' more than the ' + have + ' you have.');
            sum.classList.toggle('bad', n !== have);
        }
        form.querySelectorAll('fieldset[data-max]').forEach(function (f) {
            var full = f.querySelectorAll('input:checked').length >= num(f, 'max');
            f.querySelectorAll('input').forEach(function (i) { i.disabled = full && !i.checked; });
        });
    }
    function dress() {
        document.querySelectorAll('.rl-form').forEach(function (f) { f.querySelectorAll('[data-step]').forEach(function (b) { b.hidden = false; }); count(f); });
        var s = document.getElementById('rl-scene');
        if (s) { look(s); seen = num(s, 'at'); }
        wait();
    }
    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('.rl-num [data-step]');
        if (!b) { return; }
        var i = b.parentNode.querySelector('input');
        i.value = Math.max(0, Math.min(3, (parseInt(i.value, 10) || 0) + num(b, 'step')));
        count(b.closest('form'));
    });
    document.addEventListener('input', function (e) { var f = e.target.closest && e.target.closest('.rl-form'); if (f) { count(f); } });
    document.addEventListener('mcc:key', function (e) { var el = live(); if (el && num(el, 'rev') !== e.detail) { ask(); } });
    document.addEventListener('mcc:swap', function () { seen = null; if (live()) { dress(); } else { clearTimeout(timer); clearTimeout(again); } });
    document.addEventListener('visibilitychange', function () { if (!document.hidden && live() && live().getAttribute('data-beat')) { ask(); } });
    dress();
})();
