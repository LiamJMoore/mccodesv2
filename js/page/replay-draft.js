/* LMCodes: films of a night in the Drafting Room (engine/mods/ReplayDraft.php). The way through is not in the data: what moves here is the count,
   the rubbing out, and the last steps of a night that went wrong. js/page/replay.js runs the projector. */
(window.MCC_FILMS = window.MCC_FILMS || {}).draft = function (svg, show, T) {
    'use strict';
    var W = 12, H = 14, STEP = 720, q = function (s) { return svg.querySelector(s); }, all = function (s) { return Array.prototype.slice.call(svg.querySelectorAll(s)); }, set = T.set, mix = T.mix, ease = T.ease, clamp = T.clamp;
    var me = q('.me'), sees = q('.sees'), stare = q('.stare'), vault = q('.vault'), doors = q('.doors'), count = q('.count'), sheet = q('.sheet > g'), who = all('[data-w]'), fog = all('[data-f]'), tally = all('[data-n]'), clip = show.clip || [];
    var t = 300, at = [], say = [], marks = [], open = Infinity, last = Infinity, end, door = show.map.indexOf('E'), base = sheet.getAttribute('transform');
    show.lines.forEach(function (l, i) {
        var ms = clamp(1700 + l[0].length * 40, 3000, 5200);
        at.push(t); say.push([t + 150, l[0], l[1] === 'last' ? 'bad' : l[1]]);
        if (l[1] === 'good') { open = t; }
        if (l[1] === 'last') { last = t; ms = 1300 + clip.length * STEP; }
        if (i === 0 || l[1]) { marks.push([t, l[1] === 'big']); }
        if (i === show.lines.length - 1) { end = t; ms = 3600; }
        t += ms;
    });
    var IN = at[1], RUB = at[2], done = Math.min(end, last), n = show.turns, before = clip.length ? n - clip.length + 1 : n;
    function xy(c) { return [c % W * 20 + 10, Math.floor(c / W) * 20 + 10]; }
    function r(v) { return (Math.round(v * 100) / 100).toString(); }
    function put(g, a, b, p) {                                  // from one square and way of looking to the next, the short way round
        var from = xy(a[0]), to = xy(b[0]), turn = ((b[1] - a[1]) % 4 + 6) % 4 - 2;
        set(g, 'transform', 'translate(' + r(mix(from[0], to[0], p)) + ' ' + r(mix(from[1], to[1], p)) + ') rotate(' + r((a[1] + turn * p) * 90) + ')');
    }
    var side = door % W === 0 ? [-1, 0, 1] : (door % W === W - 1 ? [1, 0, 3] : (door < W ? [0, -1, 2] : [0, 1, 0]));      // which way is out
    return { ms: t + 400, marks: marks, say: say, at: function (now) {
        var i = clamp(Math.floor((now - last - 900) / STEP), -1, clip.length - 1), k = Math.max(0, i), f = clip[Math.min(clip.length - 1, k)], g = clip[Math.max(0, Math.min(k, clip.length - 1) - 1)], p = i > 0 ? ease((now - last - 900 - k * STEP) / 420) : 1, back = clip.length ? ease((now - last) / 700) : 0;
        // the count
        var c = now < RUB ? 0 : Math.floor(before * clamp((now - RUB) / (done - RUB - 500), 0, 1));
        if (now >= last) { c = before + k; }
        if (now >= end) { c = n; }
        if (count.textContent !== String(c)) { count.textContent = c; }
        tally.forEach(function (s, j) { set(s, 'opacity', j < c ? '1' : '0'); });
        // whoever keeps watch, as the board shows them; then only in the steps that are shown
        who.forEach(function (el, j) {
            var w = show.watch[j], a = f && f.w[j], b = g && g.w[j];
            if (back > 0) { set(el, 'opacity', a ? r(back) : '0'); if (a) { put(el, b || a, a, p); } }
            else { set(el, 'opacity', r(1 - ease((now - RUB - 300) / 900))); put(el, [w[1], w[2]], [w[1], w[2]], 1); }
        });
        var d = '';
        if (back > 0) { Object.keys(f.w).forEach(function (j) { d += f.w[j][2].map(function (s) { return 'M' + s % W * 20 + ' ' + Math.floor(s / W) * 20 + 'h20v20h-20z'; }).join(''); }); }
        set(sees, 'd', d); set(sees, 'opacity', now > end && now < end + 700 ? '.5' : '.26');
        // whoever went in
        var o = xy(door), from = [o[0] + side[0] * 26, o[1] + side[1] * 26], e = ease((now - IN - 300) / 900), away = show.won && show.map.indexOf('X') < 0 ? ease((now - end - 200) / 1100) : 0;
        if (back > 0) { put(me, g.me, f.me, p); set(me, 'opacity', '1'); }
        else if (now >= end && show.won) { set(me, 'opacity', away ? '1' : '0'); set(me, 'transform', 'translate(' + r(mix(o[0], from[0], away)) + ' ' + r(mix(o[1], from[1], away)) + ') rotate(' + ((side[2] + 2) * 90) + ')'); }
        else { set(me, 'opacity', now < IN ? '0' : r(1 - ease((now - RUB - 200) / 700))); set(me, 'transform', 'translate(' + r(mix(from[0], o[0], e)) + ' ' + r(mix(from[1], o[1], e)) + ') rotate(' + side[2] * 90 + ')'); }
        // the rubbing out: up the sheet from the door, never quite still, and open again round the last steps
        var mx = 0, my = 0;
        if (back > 0) { mx = mix(xy(g.me[0])[0], xy(f.me[0])[0], p) / 20 - 0.5; my = mix(xy(g.me[0])[1], xy(f.me[0])[1], p) / 20 - 0.5; }
        fog.forEach(function (s, j) {
            var x = j % W, y = Math.floor(j / W), v = ease((now - RUB - 200 - Math.abs(y - Math.floor(door / W)) * 90 - x * 25) / 500) * (0.8 + 0.09 * Math.sin(now / 900 + x * 0.7 - y * 0.5));
            if (back > 0) { v *= 1 - back * (1 - ease((Math.hypot(x - mx, y - my) - 2) / 1.6)); }
            set(s, 'opacity', r(Math.max(0, v)));
        });
        var lit = now >= open || (show.won && now >= end) ? ease((now - Math.min(open, end)) / 300) : 0;
        set(vault, 'opacity', r(lit)); set(doors, 'opacity', show.won ? r(ease((now - end) / 400)) : '0');
        if (stare) { set(stare, 'opacity', now >= end - 300 ? '1' : '0'); }
        var shake = !show.won && now >= end && now < end + 600 ? (1 - (now - end) / 600) * 4 : 0;
        set(sheet, 'transform', shake ? 'translate(' + r(shake * Math.sin(now / 14)) + ' 0) ' + base : base);
    } };
};
