/* LMCodes: the night roads. The lorry on the map drives from where it was when one last looked to where it is, and then on at its own pace;
   the map shows the way that is being chosen; and the page looks again when the live channel says that something has happened out there. */
(function () {
    'use strict';
    var frame = 0, wrote = 0;
    function num(el, k) { return parseFloat(el.getAttribute('data-' + k)) || 0; }
    function calm() { return window.MCC && window.MCC.calm; }
    function box() { return document.getElementById('cv'); }

    function put(g, line, len, pos) {
        var a = line.getPointAtLength(pos * len), b = line.getPointAtLength(Math.min(len, pos * len + 4)), c = pos * len > len - 4 ? line.getPointAtLength(len - 8) : a;
        g.setAttribute('transform', 'translate(' + a.x.toFixed(1) + ' ' + a.y.toFixed(1) + ')');
        g.querySelector('.body').setAttribute('transform', b.x - c.x < 0 ? 'scale(-1 1)' : 'scale(1)');
    }
    function drive() {
        cancelAnimationFrame(frame);
        var g = document.getElementById('cv-lorry'), line = document.getElementById('cv-line');
        if (!g || !line) { return; }
        var len = line.getTotalLength(), was = num(g, 'was'), pos = num(g, 'pos'), rate = num(g, 'rate') / 3600000, from = performance.now(), key = 'cv' + pos;
        var run = calm() || pos - was < .004 || wrote === key ? 0 : Math.min(3200, 900 + (pos - was) * 5000);       // once for each look, not for every answer
        wrote = key;
        (function step(now) {
            if (!document.contains(g)) { return; }
            var t = now - from, at = run && t < run ? was + (pos - was) * (1 - Math.pow(1 - t / run, 3)) : Math.min(1, pos + rate * Math.max(0, t));
            put(g, line, len, at);
            if (run && t < run) { frame = requestAnimationFrame(step); } else if (rate > 0) { setTimeout(function () { frame = requestAnimationFrame(step); }, 1000); }
        })(from);
    }
    // the way that is chosen, on the map
    function show() {
        var f = document.querySelector('.cv-plan'), map = document.querySelector('.cv-map');
        if (!f || !map) { return; }
        var on = f.querySelector('.cv-where input:checked'), decoy = f.querySelector('[name=decoy]'), ways = f.querySelectorAll('.cv-where label');
        if (!ways.length) { return; }
        var way = on ? on.closest('label').getAttribute('data-roads').split(',') : [], lie = decoy && decoy.value !== '' && ways[decoy.value] ? ways[decoy.value].getAttribute('data-roads').split(',') : [];
        map.querySelectorAll('.cv-road').forEach(function (r) {
            var k = r.getAttribute('data-road');
            r.classList.toggle('way', way.indexOf(k) >= 0);
            r.classList.toggle('decoy', way.indexOf(k) < 0 && lie.indexOf(k) >= 0);
        });
    }
    function dress() { if (box()) { drive(); show(); } else { cancelAnimationFrame(frame); } }
    document.addEventListener('change', function (e) { if (e.target.closest && e.target.closest('.cv-plan')) { show(); } });
    document.addEventListener('click', function (e) {          // a stretch on the map can be chosen by pointing at it
        var r = e.target.closest && e.target.closest('.cv-road'), i = r && document.querySelector('.cv-where [name=road][value="' + r.getAttribute('data-road') + '"]');
        if (i) { i.checked = true; show(); }
    });
    document.addEventListener('mcc:key', function (e) {
        var el = box();
        if (!el || !el.hasAttribute('data-rev') || num(el, 'rev') === e.detail || document.querySelector('.cv-more[open]') || !window.MCC) { return; }       // not under somebody's hands
        el.setAttribute('data-rev', e.detail);
        window.MCC.refresh();
    });
    document.addEventListener('mcc:swap', dress);
    dress();
})();
