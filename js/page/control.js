/* LMCodes: the control room. The sum at the foot of the desk follows the buttons, the needle goes where it went, and the new scene is read from its heading. Nothing here decides anything. */
(function () {
    'use strict';
    var last = null;
    function sum() {
        var run = document.querySelector('.ct-run'), made, want, out, el;
        if (!run) { return; }
        made = +run.dataset.base; want = +run.dataset.want;
        document.querySelectorAll('.ct-form input:checked').forEach(function (i) { made += +i.dataset.mw || 0; want += +i.dataset.dem || 0; });
        out = Math.round(made - want);
        run.querySelector('[data-made]').textContent = Math.round(made).toLocaleString('en-GB');
        run.querySelector('[data-want-is]').textContent = Math.round(want).toLocaleString('en-GB');
        el = run.querySelector('[data-out]');
        var room = +run.dataset.room, first = Math.min(room, Math.abs(out)), hz = first / +run.dataset.k + (Math.abs(out) - first) / +run.dataset.more;
        el.textContent = Math.abs(out) < 5 ? 'level' : Math.abs(out) + (out > 0 ? ' too much' : ' short') + (Math.abs(out) < 25 ? '' : ', about ' + (50 + (out > 0 ? hz : -hz)).toFixed(hz > 1 ? 1 : 2));
        el.className = Math.abs(out) < 25 ? 'ok' : 'no';
    }
    function draw() {
        var dial = document.querySelector('[data-dial]'), hz = document.querySelector('[data-hz]'), line = document.querySelector('.ct-desk [data-trace]');
        if (!hz) { last = null; return; }
        var now = parseFloat(hz.textContent), calm = window.MCC && MCC.calm || matchMedia('(prefers-reduced-motion:reduce)').matches;
        if (last !== null && line && !calm && dial.animate) {
            var turn = function (f) { return 'rotate(' + Math.max(-78, Math.min(78, (f - 50) * 78)) + 'deg)'; };
            dial.animate([{ transform: turn(last) }, { transform: turn(now) }], { duration: 1100, easing: 'cubic-bezier(.3,1.5,.5,1)' });
            line.animate([{ strokeDasharray: '0 100' }, { strokeDasharray: '100 0' }], { duration: 1100, easing: 'ease-out' });
        }
        last = now;
    }
    document.addEventListener('change', function (e) { if (e.target.closest && e.target.closest('.ct-form')) { sum(); } });
    document.addEventListener('mcc:swap', function () {
        var h = document.querySelector('.ct [data-now]'), after = document.querySelector('.ct-after[data-tone]');
        sum(); draw();
        if (h) {
            h.focus({ preventScroll: true });
            var top = document.querySelector('.ct');
            if (top.getBoundingClientRect().top < 0 && !document.querySelector('.ct-devs')) {      // among the handles you stay where you are, and what happened comes along
                top.scrollIntoView({ block: 'start' });
            }
        }
        if (after && window.MCC && after.dataset.tone === 'lose') { MCC.play('hit'); }
    });
    sum(); draw();
})();
