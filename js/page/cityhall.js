/* City Hall: the countdown to the count, and a tally that keeps itself up to date once you have voted. */
(function () {
    'use strict';
    var end = 0;
    function start() {
        var el = document.querySelector('[data-count]');
        end = el ? Date.now() + parseInt(el.getAttribute('data-count'), 10) * 1000 : 0;
    }
    start();
    document.addEventListener('mcc:swap', start);
    setInterval(function () {
        var el = document.querySelector('[data-count]');
        if (!el || !end) { return; }
        var n = Math.max(0, Math.round((end - Date.now()) / 1000)), b = el.querySelectorAll('b');
        [Math.floor(n / 86400), Math.floor(n % 86400 / 3600), Math.floor(n % 3600 / 60), n % 60].forEach(function (v, i) {
            var text = (v < 10 ? '0' : '') + v;
            if (b[i] && b[i].textContent !== text) { b[i].textContent = text; }
        });
        if (n === 0) { end = 0; setTimeout(function () { location.reload(); }, 1500); }
    }, 1000);
    // Leave the page alone while somebody is writing, or has the Don's desk or the policies open.
    setInterval(function () {
        var page = document.querySelector('.page'), at = document.activeElement;
        if (document.hidden || !window.MCC || !document.querySelector('[data-tally]') || page.querySelector('.desk')) { return; }
        if (at && page.contains(at) && /INPUT|TEXTAREA|SELECT/.test(at.tagName)) { return; }
        if (Array.from(page.querySelectorAll('textarea,input[type=number]')).some(function (f) { return f.value !== ''; }) || page.querySelector('[data-outcome]')) { return; }
        window.MCC.refresh();
    }, 45000);
})();
