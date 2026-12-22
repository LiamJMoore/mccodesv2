/* The Still: the bill under the grain, cask and proof follows what is chosen. Without this script the options still
   show their own prices, and the server works out the sum. */
(function () {
    'use strict';
    function bill(form) {
        var box = form.querySelector('[data-quotes]');
        if (!box) { return; }
        var on = function (n) { var i = form.querySelector('[name=' + n + ']:checked'); return i ? i.value : ''; };
        var q = JSON.parse(box.getAttribute('data-quotes'))[on('grain') + '-' + on('cask') + '-' + on('proof')];
        if (!q) { return; }
        box.querySelectorAll('[data-q]').forEach(function (el) {
            var n = +el.getAttribute('data-q');
            el.textContent = n < 2 ? '$' + q[n].toLocaleString('en-US') : String(q[n]);
        });
    }
    function all() { document.querySelectorAll('form.lay').forEach(bill); }
    document.addEventListener('change', function (e) { var f = e.target.closest && e.target.closest('form.lay'); if (f) { bill(f); } });
    document.addEventListener('mcc:swap', all);
    all();
})();
