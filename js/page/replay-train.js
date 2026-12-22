/* LMCodes: films of the Night Mail (engine/mods/ReplayTrain.php). The train is drawn twice, moving and standing; what is seen from the road is
   put on top, a line at a time. js/page/replay.js runs the projector. */
(window.MCC_FILMS = window.MCC_FILMS || {}).train = function (svg, show, T) {
    'use strict';
    var q = function (s) { return svg.querySelector(s); }, all = function (s) { return Array.prototype.slice.call(svg.querySelectorAll(s)); }, set = T.set, mix = T.mix, ease = T.ease, clamp = T.clamp;
    var cam = q('.cam'), run = q('.run'), halt = q('.halt'), hit = q('.hit'), law = q('.law'), law2 = q('.law2'), gang = q('.gang'), held = q('.held'), haze = q('.haze'), lamps = q('.lamps'), roof = q('.roof'), foot = q('.foot'), backs = all('.halt .back'), wheels = all('.run .rl-w');
    var men = all('[data-m]'), bags = all('[data-b]'), out = {}, W = 1500, STOP = 0, t = 300, shots = [], say = [], marks = [], fights = { shots: 1, blast: 1, beat: 1, draw: 1, held: 1, tangle: 1, stormed: 1, roofed: 1, beaten: 1 };
    var bg = [['.rl-far', 26], ['.rl-mid', 90], ['.rl-poles', 330], ['.rl-line', 700], ['.rl-near', 900]].map(function (b) { return [run.querySelector(b[0]), b[1]]; });
    all('[data-out]').forEach(function (g) { out[g.getAttribute('data-out')] = g; });
    function x(car) { return 457 + (car - 1) * 224; }
    function n(v) { return (Math.round(v * 100) / 100).toString(); }
    function far(d) { return d < STOP - 2400 ? d : STOP - 2400 + 2400 * (1 - Math.pow(1 - clamp((d - STOP + 2400) / 2400, 0, 1), 2)) / 2; }      // how long it has rolled, brakes and all
    var gone = 0, last = 3, loud = false;
    show.shots.forEach(function (s, i) {
        var o = { t: t, w: s[0], c: s[1], at: s[1] || last, ms: clamp(1500 + s[2].length * 40, 2700, 5200) };
        if (s[0] !== 'on' && !STOP && /^stop/.test(s[0])) { STOP = t + 900; }
        if (/^got_/.test(o.w)) { o.at = show.real; }
        if (/^roof/.test(o.w)) { o.at = 4; }
        if (o.w === 'smelt') { o.at = 0.6; }
        last = o.at; loud = loud || !!fights[o.w];
        if (i === show.shots.length - 1) { o.ms = 3600; gone = o.w === 'gone' ? t : 0; }
        shots.push(o); say.push([t + (/^stop/.test(o.w) ? 500 : 150), s[2], s[3]]);
        if (i === 0 || /^stop/.test(o.w) || s[3]) { marks.push([t, s[3] === 'big' || /^stop/.test(o.w)]); }
        t += o.ms;
    });
    function find(re) { for (var i = 0; i < shots.length; i++) { if (re.test(shots[i].w)) { return shots[i].t; } } return Infinity; }
    var TO = { wait: find(/^wait$/), see: find(/^(sighted|smelt|dogs)$/), send: find(/^(send|stormed|tangle|held)$/), law: find(/^last$/), late: find(/^late$/), off: find(/^(leave_loud|driven|late)$/), quiet: find(/^leave_quiet$/), caught: find(/^caught$/), roof: find(/^roof_won$/), fell: find(/^roof_lost$/),
        join: find(/^joined$/), steam: find(/^steam$/), smoke: find(/^smoke$/) };
    var quiet = Math.min(TO.quiet + 1500, gone || Infinity);         // and it is moving again
    return { ms: t + 500, marks: marks, say: say, at: function (now) {
        var i = 0;
        while (i < shots.length - 1 && now >= shots[i + 1].t) { i++; }
        var s = shots[i], w = shots[Math.max(0, i - 1)], p = now - s.t, stood = clamp((now - STOP) / 420, 0, 1), go = clamp((now - quiet) / 700, 0, 1), roll = (now < STOP + 420 ? far(now) : 0) + Math.max(0, now - quiet) * clamp((now - quiet) / 5000, 0, 0.7);
        // the country goes by
        bg.forEach(function (b) { set(b[0], 'transform', 'translate(' + n(roll / 1000 * b[1] % W) + ' 0)'); });
        wheels.forEach(function (g) { var c = g.firstChild; set(g, 'transform', 'rotate(' + n(-roll / 2.2 % 360) + ' ' + c.getAttribute('cx') + ' ' + c.getAttribute('cy') + ')'); });
        set(halt, 'opacity', n(stood * (1 - go)));
        // where to look
        function look(o, k) {
            if (o.w === 'on') { return [k === 0 ? 420 : 760, 205, 1.6]; }
            if (o.w === 'wait' || /^stop|^leave|^driven|^late|^joined|^last|^send|^steam|^smoke|^over|^gone/.test(o.w) && !o.c) { return [o.w === 'last' ? 1010 : (o.w === 'steam' ? 420 : 740), 200, 1.6]; }
            return [x(o.at), 238, o.c || /^got_|^roof|^smelt/.test(o.w) ? 2.35 : 1.9];
        }
        var a = look(w, i - 1), b = look(s, i), e = ease(p / 900), z = mix(a[2], b[2], i ? e : 1) + 0.05 * clamp(p / 5000, 0, 1), cx = mix(a[0], b[0], i ? e : 1), cy = mix(a[1], b[1], i ? e : 1), shake = 0;
        if (s.w === 'on' && i === 0) { cx = mix(330, 420, clamp(p / 4000, 0, 1)); }
        if (fights[s.w] && p < 900) { shake = (1 - p / 900) * (s.w === 'blast' ? 7 : 3); }
        if ((s.w === 'joined' || s.w === 'stop_points') && p > 500 && p < 1300) { shake = (1300 - p) / 160; }
        if (now > STOP - 500 && now < STOP + 300) { shake = Math.max(shake, 2.5); }
        cx = clamp(cx, 600 / z + shake, W - 600 / z - shake); cy = clamp(cy, 315 / z + shake, 400 - 315 / z - shake);
        set(cam, 'transform', 'translate(600 315) scale(' + n(z * 100) / 100 + ') translate(' + n(-cx + shake * Math.sin(now / 13)) + ' ' + n(-cy + shake * Math.cos(now / 11)) + ')');
        // the back of it, on another line until it is not
        var off = TO.join < Infinity ? 1 - ease((now - TO.join - 300) / 300) : 1;
        backs.forEach(function (g) { set(g, 'transform', 'translate(' + n(24 * off + 40 * off * ease((now - STOP) / 2600)) + ' ' + n(6 * off) + ')'); });
        // lamps that have gone out, and where it is loud
        var dark = {}, star = null;
        shots.forEach(function (o) { if (o.c && now >= o.t + 500 && /^(beat|blast|shots)$/.test(o.w)) { dark[o.c] = o.w === 'shots' ? (now < o.t + 700 || (now > o.t + 900 && now < o.t + 1050)) : true; } });
        Object.keys(out).forEach(function (c) { set(out[c], 'opacity', dark[c] ? '1' : '0'); });
        if (fights[s.w] && p < 1700) {
            var k = Math.floor(p / 230), f = p % 230;
            if ((s.w === 'blast' ? p > 250 && p < 700 : f < 120)) { star = [x(s.at) + (s.w === 'blast' ? 0 : [-62, 40, -10, 71, -38, 12, 55, -70][k % 8]), (/^roof/.test(s.w) ? 172 : 224) + k % 3 * 6, s.w === 'blast' ? 1 + (p - 250) / 160 : 0.5 + f / 260]; }
        }
        set(hit, 'opacity', star ? '1' : '0');
        if (star) { set(hit, 'transform', 'translate(' + n(star[0]) + ' ' + star[1] + ') scale(' + n(star[2]) + ')'); }
        // guards: on the roof, on the footplate, and lamps going along the corridor
        var sent = now > TO.send;
        set(roof, 'opacity', now < TO.roof + 700 && !sent ? '1' : '0');
        set(roof, 'transform', now > TO.roof ? 'translate(' + n((now - TO.roof) / 9) + ' ' + n(Math.pow((now - TO.roof) / 60, 2)) + ')' : '');
        set(foot, 'opacity', sent ? '0' : '1');
        set(lamps, 'opacity', /^(send|tangle|stormed|held)$/.test(s.w) ? '1' : '0');
        all('[data-l]').forEach(function (g, j) { var to = x(s.at) + (j - 1) * 46, from = [420, 900, 1290][j]; set(g, 'cx', n(mix(from, to, ease(p / 2200)))); set(g, 'cy', n(224 + 3 * Math.sin(now / 70 + j * 2))); });
        // what goes out of the window
        bags.forEach(function (g, j) {
            var y = p - 300 - j * 620, d = clamp(y / 800, 0, 1), on = /^got_/.test(s.w) && y > 0;
            set(g, 'opacity', on ? '1' : '0');
            if (on) { set(g, 'transform', 'translate(' + n(x(show.real) + 20 - j * 24 - 46 * d) + ' ' + n(224 - 40 * d + 176 * d * d) + ') rotate(' + n(-150 * d) + ')'); }
        });
        // the law, on the hill road
        var down = clamp((now - TO.law) / 3500, 0, 1), near = ease((now - TO.late) / 1800);
        set(law, 'opacity', now > Math.min(TO.law, TO.late) && now < TO.late + 600 ? n(1 - go) : '0');
        set(law, 'transform', 'translate(' + n(1300 - 190 * down) + ' ' + n(150 + 18 * down) + ') scale(' + n(0.6 + 0.2 * down) + ')');
        set(law2, 'opacity', now > TO.late ? n(1 - go) : '0'); set(law2, 'transform', 'translate(' + n(mix(1500, 890, near)) + ' 350) scale(1.5)');
        // whoever was waiting
        var here = 0, gx = 740, gy = 374, run2 = 0;
        if (now >= TO.wait) { here = 1 - ease((now - STOP - 1500) / 1300); gx = 740 - Math.max(0, far(STOP) - far(now)) * 0.42; gy = 374 - 34 * ease((now - STOP - 1100) / 1500); }
        if (now >= Math.min(TO.off, TO.quiet)) { run2 = clamp((now - Math.min(TO.off, TO.quiet) - 400) / 3000, 0, 1); here = run2 > 0 ? 1 - ease((run2 - 0.8) * 5) : 0; gx = 740 - run2 * (TO.off < Infinity ? 260 : 120); gy = 334 + 60 * run2; }
        if (now >= TO.caught) { here = ease((now - TO.caught - 300) / 600); gx = x(shots[Math.max(0, i - (s.w === 'over' ? 1 : 0))].at); gy = 376; }
        set(gang, 'opacity', n(here * (1 - go))); set(gang, 'transform', 'translate(' + n(now < STOP ? gx : clamp(gx, 330, 1170)) + ' ' + n(gy) + ')'); set(held, 'opacity', now >= TO.caught ? '1' : '0');
        men.forEach(function (g, j) { var m = /translate\(([-\d.]+)/.exec(g.getAttribute('transform')); set(g, 'transform', 'translate(' + m[1] + ' ' + n(j % 2 * 7 - (run2 > 0 && run2 < 1 ? Math.abs(Math.sin(now / 90 + j)) * 7 : 0)) + ')'); });
        set(haze, 'opacity', n(Math.max(TO.smoke < now ? 0.34 * ease((now - TO.smoke) / 1500) : 0, s.w === 'steam' ? 0.4 * Math.sin(Math.PI * clamp(p / s.ms, 0, 1)) : 0, s.w === 'blast' ? 0.5 * (1 - clamp(p / 2200, 0, 1)) : 0) * (1 - go)));
    } };
};
