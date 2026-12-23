/* LMCodes: the night the lights go out. The district you picked stays picked when the bell brings a new page, and who is where in this
   bell is counted while you look. The page itself is drawn afresh by its own clock (js/city), at the bell. */
(function () {
    'use strict';
    var KEY = 'bo-at', root = document.querySelector('.bo.on[data-bell]');
    function keep(v) { try { if (v === undefined) { return sessionStorage.getItem(KEY); } sessionStorage.setItem(KEY, v); } catch (x) { /* private window */ } return null; }
    if (root && !root.querySelector('.outcome')) {
        var was = (keep() || '').split(':'), el = was[0] === root.getAttribute('data-bell').split('.')[0] && document.getElementById('bo' + was[1]);
        if (el) { el.checked = true; }
    }
    if (window.boReady) { return; }
    window.boReady = true;
    document.addEventListener('change', function (e) {
        if (!e.target.classList || !e.target.classList.contains('bo-r')) { return; }
        var on = e.target.closest('.bo.on');
        if (on) { keep(on.getAttribute('data-bell').split('.')[0] + ':' + e.target.value); }
        var door = document.querySelector('.bo-door[data-p="' + e.target.value + '"]');
        if (door && door.getBoundingClientRect().top > window.innerHeight - 160 && document.activeElement === e.target && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.querySelector('.bo-side-by').scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }
    });
    setInterval(function () {
        var on = document.querySelector('.bo.on[data-bell]');
        if (!on || document.hidden || !window.fetch || document.querySelector('form.sending')) { return; }
        fetch('blackout.php?live=1', { credentials: 'same-origin' }).then(function (r) { return r.ok && !r.redirected ? r.json() : null; }).then(function (d) {
            if (!d || document.querySelector('.bo.on[data-bell]') !== on) { return; }
            if (d.bell !== on.getAttribute('data-bell')) { window.MCC.refresh(); return; }
            d.hands.forEach(function (t, p) { on.querySelectorAll('[data-hands="' + p + '"]').forEach(function (el) { if (el.textContent !== t) { el.textContent = t; } }); });
            var out = on.querySelector('[data-is="out"]');
            if (out) { out.textContent = d.out; }
        }).catch(function () { /* offline: the next one will do */ });
    }, 20000);
})();
