/* The machine halls: the sum under the schoolroom follows what is chosen. Without this script the choices still say what they
   cost, and the server works it all out for itself. */
(function () {
    'use strict';
    function money(n) { return '$' + Math.round(n).toLocaleString('en-US'); }
    function sum(form) {
        var box = form.querySelector('[data-sums]');
        if (!box) { return; }
        var s = JSON.parse(box.getAttribute('data-sums'));
        var on = function (n) { var i = form.querySelector('[name=' + n + ']:checked'); return i ? i.value : ''; };
        var skill = s.skill[on('source') + '-' + on('trade') + '-' + on('days')];
        if (skill === undefined || !on('manner') || !on('share')) { return; }
        var thrums = Math.floor(Math.min(s.free, s.cap * on('share') / 100)), days = +on('days'), worth = thrums * days / 10 * s.rate;
        var put = function (k, v) { var el = box.querySelector('[data-s=' + k + ']'); if (el) { el.textContent = v; } };
        put('skill', skill);
        put('fee', money(worth * s.fee * Math.pow(skill / 62, 1.6) * s.pay[on('manner')] / 100));
        put('class', s.classes[thrums * days < s.weights[0] ? 0 : (thrums * days < s.weights[1] ? 1 : 2)]);
        put('cost', s.cost[on('source')] ? money(10 * Math.round(worth * s.cost[on('source')] / 1000)) : 'for nothing');
    }
    function all() { document.querySelectorAll('form.school').forEach(sum); }
    document.addEventListener('change', function (e) { var f = e.target.closest && e.target.closest('form.school'); if (f) { sum(f); } });
    document.addEventListener('mcc:swap', all);
    all();
})();
