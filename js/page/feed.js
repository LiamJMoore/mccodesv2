/* LMCodes: Earwig (feed.php). Hearing a post without leaving the page, the letters that are left, and one menu open at a time.
   Everything works without it: each button is a form of its own. */
(function () {
    'use strict';
    var here = null;

    function left(form) {
        var text = form.querySelector('textarea'), say = form.querySelector('.ew-left'), max = +form.dataset.max;
        if (!text || !say) { return; }
        var n = max - text.value.length;
        say.textContent = text.value === '' ? 'Up to ' + max + ' letters' : (n >= 0 ? n + ' left' : -n + ' too many');
        say.classList.toggle('over', n < 0);
    }
    function hear(form, b) {
        var on = b.getAttribute('aria-pressed') !== 'true', data = new URLSearchParams(new FormData(form)), num = b.querySelector('b');
        if (b.dataset.busy) { return; }
        b.dataset.busy = '1';
        data.set('do', on ? 'hear' : 'unhear');
        fetch('feed.php?json=1', { method: 'POST', credentials: 'same-origin', body: data }).then(function (r) { return r.json(); }).then(function (d) {
            if (!d.ok) { MCC.note(d.why || 'That did not go through.'); return; }
            b.setAttribute('aria-pressed', d.on ? 'true' : 'false');
            b.value = d.on ? 'unhear' : 'hear';
            b.classList.toggle('on', d.on);
            b.title = d.n === 1 ? '1 heard this' : d.n + ' heard this';
            num.textContent = d.n;
            b.querySelector('.ew-ear path').setAttribute('fill', d.on ? 'currentColor' : 'none');
            b.querySelector('.ew-ear path + path').setAttribute('stroke', d.on ? 'var(--bg)' : 'currentColor');
            if (d.on) { b.classList.add('pop'); setTimeout(function () { b.classList.remove('pop'); }, 170); }
        }).catch(function () { MCC.note('No connection. Nothing was sent.'); }).then(function () { delete b.dataset.busy; });
    }
    function shut(but) { document.querySelectorAll('.ew-more[open]').forEach(function (d) { if (d !== but) { d.open = false; } }); }
    function submit(e) {
        var b = e.submitter;
        if (e.target.matches('.ew-hf') && b && window.MCC && MCC.note) { e.preventDefault(); e.stopImmediatePropagation(); hear(e.target, b); }
    }
    function input(e) { var f = e.target.closest('.ew-say'); if (f) { left(f); } }
    function click(e) { shut(e.target.closest('.ew-more')); }
    function key(e) {
        if (e.key === 'Escape') { document.querySelectorAll('.ew-more[open]').forEach(function (d) { d.open = false; d.querySelector('summary').focus(); }); }
        if (e.key === 'Enter' && (e.ctrlKey || e.metaKey) && e.target.closest('.ew-say')) { e.target.form.requestSubmit(e.target.form.querySelector('button')); }
    }
    function stop() {
        if (!here) { return; }
        here.removeEventListener('submit', submit, true); here.removeEventListener('input', input); here.removeEventListener('keydown', key);
        document.removeEventListener('click', click);
        here = null;
    }
    function boot() {
        stop();
        here = document.querySelector('.ew');
        if (!here || !window.fetch) { here = null; return; }
        here.addEventListener('submit', submit, true); here.addEventListener('input', input); here.addEventListener('keydown', key);
        document.addEventListener('click', click);
        here.querySelectorAll('.ew-say').forEach(left);
        if (location.hash === '#say') { var t = here.querySelector('#ew-text'); if (t) { t.focus({ preventScroll: false }); t.setSelectionRange(t.value.length, t.value.length); } }
    }
    document.addEventListener('mcc:swap', boot);
    document.addEventListener('mcc:leave', stop);
    boot();
})();
