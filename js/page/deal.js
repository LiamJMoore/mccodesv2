/* A table that is open in front of somebody. It asks whether anything has moved. What is on the table is never changed under a thumb that is
   about to press yes: then the page only says that it changed, and the button it has is refused anyway. */
(function () {
    'use strict';
    function typing() {
        return Array.from(document.querySelectorAll('.dl-put input, .dl-put select')).some(function (i) { return i === document.activeElement || (i.tagName === 'INPUT' ? i.value !== i.defaultValue : i.value !== ''); });
    }
    function check() {
        var t = document.querySelector('[data-deal]');
        if (!t || document.hidden || !/-open$/.test(t.getAttribute('data-state')) || document.querySelector('form.sending')) { return; }
        fetch('deal.php?live=1&id=' + t.getAttribute('data-deal'), { credentials: 'same-origin' }).then(function (r) { return r.ok && !r.redirected ? r.json() : null; }).then(function (d) {
            if (!d || document.querySelector('[data-deal]') !== t || d.state === t.getAttribute('data-state')) { return; }
            if (String(d.ver) === t.getAttribute('data-ver') && !typing()) { MCC.refresh('deal.php?id=' + t.getAttribute('data-deal')); return; }
            t.querySelector('.dl-news').hidden = false;
            document.querySelectorAll('.dl-yes button').forEach(function (b) { b.disabled = true; });
        }).catch(function () { /* offline: ask again next time */ });
    }
    setInterval(check, 8000);
    document.addEventListener('visibilitychange', check);
})();
