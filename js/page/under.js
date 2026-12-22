/* The Underground: the price of what is ticked, and no more tools than pockets. The server checks both again. */
(function () {
    'use strict';
    function count(box) {
        var form = box.closest('form'), rack = form.querySelector('[data-pockets]'), pockets = parseInt(rack.getAttribute('data-pockets'), 10);
        var tools = Array.from(rack.querySelectorAll('[data-tool]')), full = tools.filter(function (t) { return t.checked; }).length >= pockets;
        tools.forEach(function (t) { t.disabled = full && !t.checked; t.closest('.tool').classList.toggle('off', t.disabled); });
        var picked = Array.from(rack.querySelectorAll('input:checked')), sum = parseInt(form.querySelector('[data-fee]').getAttribute('data-fee'), 10);
        picked.forEach(function (t) { sum += parseInt(t.getAttribute('data-price'), 10); });
        form.querySelector('[data-total]').textContent = '$' + sum.toLocaleString('en-US');
        form.querySelector('[data-extra]').hidden = picked.length === 0;
    }
    document.addEventListener('change', function (e) { if (e.target.closest && e.target.closest('.tools')) { count(e.target); } });
})();
