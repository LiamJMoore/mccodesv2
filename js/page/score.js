/* LMCodes: the big scores. Looks every few seconds whether the rest of the crew has done something, and runs the plan
   through on the blueprint. The page works without either: the table under the drawing says the same. */
(function () {
    'use strict';
    if (!window.MCC || !window.fetch) { return; }
    var asking = false;
    function look() {
        var here = document.querySelector('[data-score-live]'), at = document.activeElement;
        if (!here || asking || document.hidden || document.querySelector('.page form.sending') || document.querySelector('.s-man[open],.s-now details[open]') || (at && /^(INPUT|SELECT|TEXTAREA)$/.test(at.tagName))) { return; }
        asking = true;
        fetch('score.php?peek=1', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                var now = document.querySelector('[data-score-live]');
                if (d && now && d.at !== now.getAttribute('data-score-live')) { return window.MCC.refresh('score.php'); }
            })
            .catch(function () { })
            .then(function () { asking = false; });
    }
    setInterval(look, 4000);
    document.addEventListener('visibilitychange', look);

    var running = 0;
    function clock(beat) {
        var m = 23 * 60 + beat * 15;
        return (Math.floor(m / 60) % 24) + ':' + ('0' + m % 60).slice(-2);
    }
    function show(paper, beat) {
        var run = JSON.parse(paper.getAttribute('data-run')), spots = JSON.parse(paper.querySelector('.bp').getAttribute('data-spots')), full = {};
        Object.keys(run).forEach(function (k) {
            var tok = paper.querySelector('[data-tok="' + k + '"]'), room = run[k][beat] || '';
            if (!tok) { return; }
            var on = spots[room];
            tok.classList.toggle('is-away', !on);
            if (!on) { return; }
            (full[room] = full[room] || []).push(tok);
        });
        Object.keys(full).forEach(function (room) {
            full[room].forEach(function (tok, i) {
                tok.setAttribute('transform', 'translate(0 0)');
                tok.style.transform = 'translate(' + (spots[room][0] + (i - (full[room].length - 1) / 2) * 22) + 'px,' + spots[room][1] + 'px)';
            });
        });
        paper.querySelector('.s-run output').textContent = clock(beat);
        document.querySelectorAll('.s-when .at').forEach(function (c) { c.classList.remove('at'); });
        document.querySelectorAll('.s-when tr > :nth-child(' + (beat + 1) + ')').forEach(function (c) { c.classList.add('at'); });
    }
    function ready() {
        document.querySelectorAll('.s-run[hidden]').forEach(function (r) { r.hidden = false; });
    }
    document.addEventListener('input', function (e) {
        var paper = e.target.closest && e.target.closest('[data-run]');
        if (paper && e.target.type === 'range') { clearInterval(running); show(paper, +e.target.value); }
    });
    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('[data-play-run]');
        if (!b) { return; }
        var paper = b.closest('[data-run]'), bar = paper.querySelector('input[type=range]'), beat = 0;
        clearInterval(running);
        running = setInterval(function () {
            beat += 1;
            if (beat > +bar.max || !document.contains(bar)) { clearInterval(running); return; }
            bar.value = beat;
            show(paper, beat);
        }, 650);
    });
    ready();
    new MutationObserver(ready).observe(document.querySelector('.page') || document.body, { childList: true, subtree: true });
})();
