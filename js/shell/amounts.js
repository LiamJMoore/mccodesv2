/* Amount fields: buttons that fill them, and the line below that works the sum out as the player types.
   The server's figures are what counts; this only saves the player the arithmetic. See engine/mods/Counter.php. */
(function () {
    'use strict';
    function money(n) { return '$' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ','); }
    function sums(form, n) {
        form.querySelectorAll('output[data-say]').forEach(function (o) {
            var d = o.dataset, sum = n * Number(d.each || 1), fee = Math.ceil(+(sum * Number(d.fee || 0) / 1000).toFixed(6));
            if (d.cap) { fee = Math.min(fee, Number(d.cap)); }
            var gain = Math.floor(sum * Number(d.gain || 0) / 1000);
            o.innerHTML = d.say.replace(/\{(\w+)\}/g, function (all, k) {
                var v = { n: money(n).slice(1), sum: money(sum), fee: money(fee), net: money(sum - fee), all: money(sum + fee), gain: money(gain), back: money(sum + gain) }[k];
                return v === undefined ? all : v;
            });
        });
    }
    document.addEventListener('input', function (e) {
        var el = e.target;
        if (!el.matches || !el.matches('[data-amount]') || !el.form) { return; }
        var clean = el.value.replace(/[^\d]/g, '').slice(0, 15);
        if (clean !== el.value) { el.value = clean; }
        sums(el.form, Number(clean || 0));
    });
    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('[data-fill]');
        if (!b || !b.form) { return; }
        var el = b.form.querySelector('[data-amount]');
        if (el) { el.value = b.getAttribute('data-fill'); sums(b.form, Number(el.value)); }
    });
})();
