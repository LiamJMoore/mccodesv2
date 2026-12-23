/* LMCodes: itemmarket.php. What an order comes to, worked out while the player types. The server does its own sums. */
(function () {
    'use strict';
    function sum(form) {
        var out = form.querySelector('[data-total]');
        if (!out) { return; }
        var many = form.elements.qty, clean = many.value.replace(/\D/g, '').slice(0, 9);
        if (clean !== many.value) { many.value = clean; }          // the server takes figures only, not 1,000
        var n = Number(form.elements.qty.value.replace(/\D/g, '')) * Number(form.elements.price.value.replace(/\D/g, ''));
        out.textContent = '$' + String(Math.min(n, 1e15)).replace(/\B(?=(\d{3})+$)/g, ',');
    }
    document.addEventListener('input', function (e) { if (e.target.form && e.target.form.classList.contains('ask-form')) { sum(e.target.form); } });
    // the buttons that fill the price are js/shell/amounts.js's: look again once it has
    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('.ask-form [data-fill]');
        if (b) { setTimeout(function () { sum(b.form); }, 0); }
    });
})();
