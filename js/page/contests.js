/* Harrow Cross v4: a contest's board moves while you watch it. Only the board is fetched, never while the page is in the background. */
(function () {
    'use strict';
    function check() {
        if (document.hidden || !window.fetch) { return; }
        document.querySelectorAll('[data-contest]').forEach(function (box) {
            fetch('contests.php?part=board&id=' + box.getAttribute('data-contest'), { credentials: 'same-origin' }).then(function (r) {
                return r.ok && !r.redirected ? r.arrayBuffer() : null;
            }).then(function (b) {
                if (!b || !document.contains(box) || box.contains(document.activeElement)) { return; }
                var html = new TextDecoder('windows-1252').decode(b);            // our own server's HTML, escaped there
                if (html.indexOf('ct-') > -1) { box.innerHTML = html; }
            }).catch(function () { /* offline: try again next time */ });
        });
    }
    setInterval(check, 20000);
    document.addEventListener('visibilitychange', check);
})();
