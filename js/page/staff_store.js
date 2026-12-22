/* Staff, the store: the pack being edited is drawn again as it is typed. The server draws it and does the checking. */
(function () {
    'use strict';
    var wait, asked = 0;
    document.addEventListener('input', function (e) {
        var form = e.target.closest && e.target.closest('.ss-good');
        if (!form) { return; }
        clearTimeout(wait);
        wait = setTimeout(function () {
            var q = new URLSearchParams(), mine = ++asked;
            new FormData(form).forEach(function (v, k) { if (k !== 'verf' && k !== 'do') { q.append(k, v); } });
            fetch('staff_store.php?v=preview&' + q, { credentials: 'same-origin' }).then(function (r) { return r.ok ? r.arrayBuffer() : null; }).then(function (b) {
                var box = document.getElementById('ss-preview');
                if (b && box && mine === asked) { box.innerHTML = new TextDecoder('windows-1252').decode(b); }
            }).catch(function () { /* the page still saves without it */ });
        }, 250);
    });
})();
