/* LMCodes: the Grid. The needle moves as the frequency does (the figures came with the page), and a battery's hours show on the day's prices as they are chosen. */
(function () {
    'use strict';
    function dial() {
        var d = document.querySelector('[data-hz]');
        if (!d) { return; }
        var hz = d._hz || (d._hz = d.dataset.hz.split(',')), i = d._i = Math.min((d._i || 0) + 1, hz.length - 1);
        d.querySelector('.needle').style.transform = 'rotate(' + Math.max(-78, Math.min(78, (hz[i] - 50) * 140)).toFixed(1) + 'deg)';
        d.querySelector('[data-hz-now]').textContent = (+hz[i]).toFixed(2);
    }
    function mark(form) {
        var bars = form.querySelectorAll('.plan rect'), at = {};
        if (!bars.length) { return; }
        [['in1', 'in', 5], ['out1', 'out', 4], ['in2', 'in', 5], ['out2', 'out', 4]].forEach(function (w) {
            var v = form.elements[w[0]].value, k;
            if (v === 'no' || (w[0] === 'out2' && form.elements.in2.value === 'no')) { return; }
            for (k = 0; k < w[2]; k++) { at[(+v + k) % 48] = w[1]; }
        });
        bars.forEach(function (b, n) { b.setAttribute('class', at[n] || ''); });
    }
    setInterval(dial, 4000);
    document.addEventListener('change', function (e) {
        var f = e.target.closest && e.target.closest('.k-batt form.ask');
        if (f) { mark(f); }
    });
})();
