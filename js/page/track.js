/* LMCodes: plays a race that has been run. The server decided it at the off and the result is in the page, under a lid,
   until the horses have come home or the player lifts it. With no script, or with reduced motion asked for, the lid opens by
   hand and nothing moves. Also: the slip works out what it would come back as while you fill it in. */
(function () {
    'use strict';
    var token = 0, TAU = Math.PI * 2;
    var TRUNK = new Path2D('M30 62C36 50 56 48 76 50C98 53 116 52 134 44C150 37 166 28 182 22L187 13L192 22C202 26 212 34 221 42C224 46 223 51 218 52C210 54 202 50 194 49C184 52 176 60 168 72C160 84 146 90 124 92C100 95 72 92 52 88C34 84 24 74 30 62z');
    var BELLY = new Path2D('M50 82C80 90 120 88 150 74C164 68 172 60 178 54C176 62 170 70 166 76C158 86 144 90 124 92C100 95 72 92 52 88z');
    var MANE = new Path2D('M186 17C174 19 160 26 148 33C140 37 132 41 126 42C132 47 142 46 150 41C160 37 174 32 184 26z');
    var TAIL = new Path2D('M36 54C22 44 4 47 -16 56C-6 58 0 62 6 68C16 66 28 68 34 66z');
    var MUZZLE = new Path2D('M211 35C216 38 220 41 222 45C223 50 220 52 214 53L207 51z');
    var BLAZE = [null, new Path2D('M192 27l4 3-1 4-4-2z'), new Path2D('M193 24C201 29 209 35 217 42L214 43C206 37 198 31 192 27z'), new Path2D('M192 22C203 27 212 34 221 42C222 45 219 46 215 44C207 38 199 32 190 27z')];

    function calm() { return !!(window.MCC && MCC.calm) || (window.matchMedia && matchMedia('(prefers-reduced-motion:reduce)').matches); }
    function seen(id, set) { try { if (set) { sessionStorage.setItem('tk-seen', String(id)); } return sessionStorage.getItem('tk-seen') === String(id); } catch (e) { return false; } }
    function rnd(seed) { var x = seed * 9301 + 49297; return function () { x = (x * 9301 + 49297) % 233280; return x / 233280; }; }

    function leg(c, x, y, ph, far, paint, sock, hind) {
        var a = .82 * Math.cos(ph) + (hind ? .1 : -.05), bend = Math.max(0, Math.sin(ph)) * (hind ? 1.1 : 1.35) + .12, l1 = hind ? 34 : 32, l2 = 38;
        var kx = x + Math.sin(a) * l1, ky = y + Math.cos(a) * l1, b = hind ? a - bend * .9 + .25 : a - bend, fx = kx + Math.sin(b) * l2, fy = ky + Math.cos(b) * l2;
        c.lineCap = 'round'; c.strokeStyle = far ? paint[1] : paint[0];
        c.lineWidth = hind ? 15 : 12; c.beginPath(); c.moveTo(x, y); c.lineTo((x + kx) / 2, (y + ky) / 2); c.stroke();
        c.lineWidth = 9; c.beginPath(); c.moveTo((x + kx) / 2, (y + ky) / 2); c.lineTo(kx, ky); c.stroke();
        c.lineWidth = 6.5; c.strokeStyle = far ? paint[1] : paint[3]; c.beginPath(); c.moveTo(kx, ky); c.lineTo(fx, fy); c.stroke();
        if (sock) { c.strokeStyle = far ? '#A9A498' : '#E9E4D8'; c.beginPath(); c.moveTo(kx + (fx - kx) * .6, ky + (fy - ky) * .6); c.lineTo(fx, fy); c.stroke(); }
        c.lineWidth = 7; c.strokeStyle = '#141110'; c.beginPath(); c.moveTo(fx, fy); c.lineTo(fx + 4, fy + 2); c.stroke();
    }
    function silk(c, s) {
        c.save();
        var j = new Path2D('M84 20C92 6 112 0 130 4C138 7 138 16 130 20C118 24 108 32 98 38C88 36 80 30 84 20z');
        c.fillStyle = s[0]; c.fill(j); c.clip(j); c.fillStyle = s[1]; c.strokeStyle = s[1]; c.lineWidth = 6;
        if (s[2] === 'hoops') { [92, 106, 120].forEach(function (x) { c.fillRect(x, 0, 6, 40); }); }
        else if (s[2] === 'halves') { c.fillRect(108, 0, 40, 40); }
        else if (s[2] === 'sash' || s[2] === 'cross') { c.beginPath(); c.moveTo(88, 34); c.lineTo(134, 2); if (s[2] === 'cross') { c.moveTo(92, 4); c.lineTo(126, 28); } c.stroke(); }
        else if (s[2] === 'spots' || s[2] === 'stars') { [[94, 22], [106, 12], [106, 26], [120, 10], [121, 20]].forEach(function (p) { c.beginPath(); c.arc(p[0], p[1], 3, 0, TAU); c.fill(); }); }
        else { c.fillRect(124, 0, 20, 30); }
        c.restore();
    }
    function horse(c, x, y, k, h, ph, stretch) {
        c.save(); c.translate(x, y); c.scale(k, k); c.rotate(Math.sin(ph + .6) * .035);
        c.translate(-110, -122 - Math.max(0, Math.sin(ph)) * 7);
        var p = h.coat, s = h.marks[1];
        c.fillStyle = p[2]; c.save(); c.translate(36, 58); c.rotate(Math.sin(ph * 1) * .1); c.translate(-36, -58); c.fill(TAIL); c.restore();
        leg(c, 58, 74, ph + .7, true, p, s & 1, true); leg(c, 152, 74, ph + Math.PI + .8, true, p, s & 2, false);
        c.fillStyle = p[0]; c.fill(TRUNK); c.fillStyle = p[1]; c.globalAlpha = .75; c.fill(BELLY); c.fill(MUZZLE); c.globalAlpha = 1;
        c.fillStyle = p[2]; c.fill(MANE);
        if (BLAZE[h.marks[0]]) { c.fillStyle = '#EFEBE0'; c.fill(BLAZE[h.marks[0]]); }
        c.fillStyle = '#0E0B0A'; c.beginPath(); c.arc(198, 32, 2.6, 0, TAU); c.fill();
        leg(c, 50, 74, ph, false, p, s & 4, true); leg(c, 146, 76, ph + Math.PI, false, p, s & 8, false);
        c.strokeStyle = '#1A1512'; c.lineWidth = 2; c.beginPath(); c.moveTo(212, 48); c.quadraticCurveTo(170, 44, 136, 26); c.stroke();
        // the cloth with its number, and the rider
        c.fillStyle = '#F1EDE2'; c.fillRect(88, 47, 26, 20); c.fillStyle = '#141416'; c.font = '900 17px "Big Shoulders",sans-serif'; c.textAlign = 'center'; c.fillText(h.no, 101, 63);
        c.translate(0, Math.sin(ph) * 3);
        c.strokeStyle = '#E9E4D8'; c.lineWidth = 10; c.lineJoin = 'round'; c.beginPath(); c.moveTo(92, 32); c.lineTo(116, 40); c.lineTo(104, 58); c.stroke();
        c.strokeStyle = '#1A1512'; c.lineWidth = 7; c.beginPath(); c.moveTo(106, 56); c.lineTo(102, 72); c.lineTo(110, 73); c.stroke();
        silk(c, h.silk);
        c.strokeStyle = h.silk[0]; c.lineWidth = 7; c.beginPath(); c.moveTo(126, 14); c.lineTo(136 + stretch * 4, 27); c.stroke();
        c.fillStyle = '#C99A78'; c.beginPath(); c.arc(139, 1, 7, 0, TAU); c.fill();
        c.fillStyle = h.silk[3] || h.silk[1]; c.beginPath(); c.arc(138, -2, 8.5, Math.PI, TAU); c.fill(); c.fillRect(138, -4, 16, 3);
        c.restore();
    }

    var SKY = { night: ['#0D1020', '#171B31', '#232741'], dusk: ['#2A2140', '#5A3550', '#B06A4A'], dawn: ['#283350', '#6B6480', '#D09A72'], day: ['#5B7C96', '#7F9CAE', '#B4C2C6'] };
    var TURF = ['#7D8A4C', '#4E7A45', '#44703F', '#3D5F39', '#4A4D34'];

    function scene(canvas, d) {
        var c = canvas.getContext('2d'), sky = SKY[d.night] || SKY.night, r = rnd(d.id), city = [], x = 0, dark = d.night === 'night' || d.night === 'dusk';
        while (x < 2600) { var w = 28 + r() * 60; city.push([x, w, 26 + r() * 74, r()]); x += w + (r() < .2 ? 12 : 0); }
        var bits = [], drops = [], turf = TURF[d.ground] || TURF[1], W, H, L, k;
        for (var i = 0; i < 90; i++) { drops.push([r(), r(), .6 + r() * .6]); }
        function size() {
            var box = canvas.getBoundingClientRect(), q = Math.min(2, window.devicePixelRatio || 1);
            W = Math.max(300, box.width); H = Math.max(200, box.height); canvas.width = W * q; canvas.height = H * q; c.setTransform(q, 0, 0, q, 0, 0);
            k = Math.min(.62, W / 1050 + .1); L = 104 * k;              // a length on the screen
        }
        size();
        return {
            size: size,
            draw: function (t, at, ms) {
                var span = d.secs * 560 * (.6 + k), run = t * span, front = W * .76, h = H * .42;
                c.fillStyle = sky[0]; c.fillRect(0, 0, W, H); c.fillStyle = sky[1]; c.fillRect(0, h * .42, W, H); c.fillStyle = sky[2]; c.fillRect(0, h * .78, W, H);
                c.fillStyle = dark ? '#E9DFC0' : '#F5E9C2'; c.beginPath(); c.arc(W * .16, h * .3, 15, 0, TAU); c.fill();
                if (dark) { c.fillStyle = sky[0]; c.beginPath(); c.arc(W * .16 + 7, h * .3 - 4, 13, 0, TAU); c.fill(); }
                // the city behind
                city.forEach(function (b) {
                    var bx = ((b[0] - run * .06) % 2600 + 2600) % 2600 - 90;
                    if (bx > W) { return; }
                    c.fillStyle = dark ? '#101322' : '#3F5262'; c.fillRect(bx, h - b[2], b[1], b[2] + 4);
                    if (b[3] > .75) { c.fillRect(bx + b[1] / 2 - 2, h - b[2] - 16, 4, 16); }
                    c.fillStyle = dark ? '#E3B53A' : '#6D8290';
                    for (var wy = h - b[2] + 8; wy < h - 10; wy += 13) { for (var wx = bx + 6; wx < bx + b[1] - 7; wx += 11) { if (Math.sin(wx - bx + wy * 3 + b[0]) > .35) { c.globalAlpha = .55; c.fillRect(wx, wy, 4, 6); c.globalAlpha = 1; } } }
                });
                // hedges, then the far rail
                c.fillStyle = dark ? '#16241A' : '#2F4B34'; c.fillRect(0, h - 5, W, 26);
                for (var i = Math.floor(run * .3 / 70); i < Math.floor(run * .3 / 70) + W / 70 + 2; i++) { var hx = i * 70 - run * .3; c.beginPath(); c.arc(hx, h, 20 + (i * 7 % 5) * 3, Math.PI, TAU); c.fill(); }
                var stand = front + (1 - t) * span * .97 - 430 * k * 1.6;
                if (stand < W + 60) { crowd(stand, h, ms); }
                c.fillStyle = turf; c.fillRect(0, h + 18, W, H);
                c.fillStyle = 'rgba(0,0,0,.13)';
                for (i = Math.floor(run / 180); i < Math.floor(run / 180) + W / 180 + 3; i++) { if (i % 2 === 0) { var sx = i * 180 - run; c.beginPath(); c.moveTo(sx, h + 18); c.lineTo(sx + 180, h + 18); c.lineTo(sx + 130, H); c.lineTo(sx - 60, H); c.fill(); } }
                rail(h + 22, run, .75, 90);
                // furlong posts, and the winning one
                for (i = 0; i <= d.dist; i++) {
                    var px = front + (i / d.dist - t) * span;
                    if (px < -60 || px > W + 60) { continue; }
                    if (i === d.dist) {
                        c.fillStyle = '#F1EDE2'; c.fillRect(px - 3, h - 46, 6, H * .3 + 30); c.fillStyle = '#B8413B'; c.beginPath(); c.arc(px, h - 52, 15, 0, TAU); c.fill(); c.fillStyle = '#F1EDE2'; c.beginPath(); c.arc(px, h - 52, 7, 0, TAU); c.fill();
                        c.globalAlpha = .7; c.beginPath(); c.moveTo(px - 1, h + 24); c.lineTo(px + 3, h + 24); c.lineTo(px - 32, H); c.lineTo(px - 40, H); c.fill(); c.globalAlpha = 1;
                    } else if (i > 0) { c.fillStyle = '#E9E4D8'; c.fillRect(px - 2, h - 4, 4, 30); c.fillStyle = '#141416'; c.fillRect(px - 9, h - 16, 18, 15); c.fillStyle = '#F2CF6B'; c.font = '900 13px "Big Shoulders",sans-serif'; c.textAlign = 'center'; c.fillText(d.dist - i, px, h - 4); }
                }
                var n = d.field.length, room = H - h - 70;
                d.field.forEach(function (f, i) { f.lane = i; });
                d.field.slice().sort(function (a, b) { return a.lane - b.lane; }).forEach(function (f) {
                    var x = front - at[f.lane] * L - 70 * k, y = h + 62 * k + 26 + f.lane / Math.max(1, n - 1) * room, ph = ms / 1000 * (12.2 + f.no % 4 * .35) * Math.min(1, .25 + t * 14) + f.no * 1.9;
                    if (x < -170 * k || x > W + 170 * k) { return; }
                    c.fillStyle = 'rgba(0,0,0,.3)'; c.beginPath(); c.ellipse(x, y + 2, 80 * k, 6 * k, 0, 0, TAU); c.fill();
                    if (f.mine) { c.strokeStyle = '#E3B53A'; c.lineWidth = 2.5; c.beginPath(); c.ellipse(x, y + 3, 92 * k, 9 * k, 0, 0, TAU); c.stroke(); }
                    horse(c, x, y, k, f, ph, Math.sin(ph) > 0 ? 1 : 0);
                    if (bits.length < 70 && t > 0 && t < 1.06 && Math.random() < (d.ground > 1 ? .3 : .12)) { bits.push([x - 60 * k, y, -60 - Math.random() * 150, -60 - Math.random() * 110, 1.2 + Math.random() * 2.2, ms]); }
                });
                c.fillStyle = d.ground > 2 ? '#2A2418' : (d.ground < 1 ? '#A5976A' : '#33402A');
                bits = bits.filter(function (b) { var s = (ms - b[5]) / 1000; if (s > .55) { return false; } c.beginPath(); c.arc(b[0] + b[2] * s, b[1] + b[3] * s + 420 * s * s, b[4], 0, TAU); c.fill(); return true; });
                rail(H - 26, run, 1.25, 150);
                if (d.wet) {
                    c.strokeStyle = 'rgba(200,215,230,.32)'; c.lineWidth = 1; c.beginPath();
                    drops.forEach(function (p) { var x = ((p[0] * W * 1.3 - ms * .28 * p[2]) % (W * 1.3) + W * 1.3) % (W * 1.3), y = (p[1] * H + ms * .7 * p[2]) % H; c.moveTo(x, y); c.lineTo(x - 5, y + 14); });
                    c.stroke();
                }
            }
        };
        function rail(y, run, k2, gap) {
            c.fillStyle = '#E9E4D8'; c.fillRect(0, y - 14 * k2, W, 4 * k2);
            for (var i = Math.floor(run * k2 / gap); i < Math.floor(run * k2 / gap) + W / gap + 2; i++) { c.fillRect(i * gap - run * k2, y - 14 * k2, 4 * k2, 24 * k2); }
        }
        function crowd(x, h, ms) {
            var w = 520 * k * 1.6, top = h - 92;
            c.fillStyle = '#1C1A20'; c.fillRect(x, top, w, 110); c.fillStyle = '#B8413B'; c.beginPath(); c.moveTo(x - 14, top); c.lineTo(x + w + 14, top); c.lineTo(x + w - 6, top - 24); c.lineTo(x + 6, top - 24); c.fill();
            c.fillStyle = '#F1EDE2'; for (var i = 0; i < w; i += 34) { c.fillRect(x + i, top - 24, 14, 24); }
            for (var row = 0; row < 4; row++) { for (i = 6; i < w - 6; i += 11) {
                var up = Math.sin(ms / 130 + i * 1.7 + row) > .5 ? 3 : 0, q = (i * 13 + row * 29) % 7;
                c.fillStyle = ['#7A1F2B', '#24406E', '#3B3A3C', '#5A4A32', '#2F5E4B', '#6B6A70', '#44304F'][q]; c.fillRect(x + i, top + 22 + row * 20 - up, 8, 12);
                c.fillStyle = ['#D9B08C', '#A97852', '#7B5236', '#E2C3A0'][q % 4]; c.beginPath(); c.arc(x + i + 4, top + 18 + row * 20 - up, 3.4, 0, TAU); c.fill();
            } }
        }
    }

    function setup(box) {
        if (box.getAttribute('data-ready')) { return; }
        box.setAttribute('data-ready', '1');
        var d, canvas = box.querySelector('canvas'), lid = document.getElementById('tk-result'), talk = box.querySelector('[data-talk]'), list = box.querySelector('[data-order]'), go = box.querySelector('[data-go]'), skip = box.querySelector('[data-skip]'), bar = box.querySelector('[data-bar]');
        try { d = JSON.parse(box.getAttribute('data-race')); } catch (e) { return; }
        if (!canvas || !canvas.getContext || !lid) { return; }
        box.classList.add('can');
        d.talk = d.talk.map(function (x) { return [x[0], x[1]]; });
        var s = scene(canvas, d), mine = 0, landed = Date.now(), late = d.now - d.off;
        d.field.forEach(function (f) { var dot = document.createElement('i'); dot.style.background = f.silk[0]; dot.style.borderColor = f.mine ? '#E3B53A' : f.silk[1]; dot.textContent = f.no; f.dot = dot; bar.appendChild(dot); });
        function lags(t) {
            return d.field.map(function (f) {
                var x = Math.min(1, Math.max(0, t)) * (f.path.length - 1), i = Math.min(f.path.length - 2, Math.floor(x)), u = x - i, p = f.path, a = p[Math.max(0, i - 1)], b = p[i], q = p[i + 1], z = p[Math.min(p.length - 1, i + 2)];
                return Math.max(0, b + .5 * u * (q - a + u * (2 * a - 5 * b + 4 * q - z + u * (3 * (b - q) + z - a))));
            });
        }
        function show(t, ms) {
            var at = lags(t);
            s.draw(t, at, ms);
            d.field.forEach(function (f, i) { f.dot.style.left = Math.max(0, Math.min(100, t * 100 - at[i] * .55)) + '%'; });
            return at;
        }
        function names(at) {
            list.replaceChildren.apply(list, d.field.map(function (f, i) { return [f, at[i]]; }).sort(function (a, b) { return a[1] - b[1]; }).slice(0, 4).map(function (x) { var li = document.createElement('li'); li.textContent = x[0].no + ' ' + x[0].name; if (x[0].mine) { li.className = 'me'; } return li; }));
        }
        function finish(quick) {
            token += 1; mine = 0; seen(d.id, true); lid.open = true; lid.classList.add('up'); box.classList.remove('on');
            var at = show(1, 1000); names(at);
            talk.innerHTML = d.talk[d.talk.length - 1][1];
            skip.hidden = true; go.hidden = false; go.textContent = 'Watch it again';
            if (quick) { lid.querySelector('summary').focus({ preventScroll: true }); }
            var wait = parseInt(box.getAttribute('data-pays') || '0', 10);
            if (wait > 0) { box.removeAttribute('data-pays'); setTimeout(function () { if (box.isConnected) { location.reload(); } }, Math.max(500, wait * 1000 - (Date.now() - landed))); }
        }
        function play(from) {
            var me = mine = ++token, began = null, said = -1, last = 0;
            lid.open = false; go.hidden = true; skip.hidden = false; box.classList.add('on');
            function frame(now) {
                if (me !== token || !box.isConnected) { return; }
                if (began === null) { began = now - from * 1000; }
                var t = (now - began) / 1000 / d.secs, at = show(Math.min(t, 1.09), now);
                d.talk.forEach(function (x, i) { if (i > said && t >= x[0]) { said = i; talk.innerHTML = x[1]; } });
                if (now - last > 350) { last = now; names(at); }
                if (t > 1.09) { finish(false); return; }
                requestAnimationFrame(frame);
            }
            requestAnimationFrame(frame);
        }
        go.hidden = false; go.onclick = function () { play(0); }; skip.onclick = function () { finish(true); };
        window.addEventListener('resize', function () { if (box.isConnected) { s.size(); if (!mine) { show(lid.open ? 1 : 0, 1000); } } });
        if (document.fonts && document.fonts.ready) { document.fonts.ready.then(function () { if (!mine) { show(lid.open ? 1 : 0, 1000); } }); }
        if (seen(d.id) || calm()) { finish(false); return; }
        show(0, 1000);
        if (late < d.secs) { play(Math.max(0, late)); }
    }

    // ---- the slip
    var LADDER = null;
    function odds(p) { LADDER = LADDER || JSON.parse(document.querySelector('[data-ladder]').getAttribute('data-ladder')); return LADDER[p] || (p / 100 - 1) + '/1'; }
    function money(n) { return '$' + Math.floor(n).toLocaleString('en-US'); }
    function slip(form) {
        var kind = (form.querySelector('[name=kind]:checked') || {}).value, pick = form.querySelector('[name=horse]:checked'), out = form.querySelector('[data-back]'), stake = parseInt((form.querySelector('[name=stake]') || {}).value, 10) || 0;
        var second = form.querySelector('[data-second]'), press = form.querySelector('[data-press]');
        if (second) { second.hidden = kind !== 'two'; }
        if (press) { press.textContent = kind === 'two' ? 'Ask the price' : 'Write the slip'; }
        form.classList.toggle('placing', kind === 'place');
        if (!out) { return; }
        if (!pick) { out.textContent = 'Pick a horse.'; return; }
        var name = pick.getAttribute('data-name'), p = parseInt(pick.getAttribute('data-' + kind), 10);
        if (kind === 'two') { out.textContent = name + ' to win, and the one you name behind it. The price depends on the pair.'; return; }
        out.textContent = p ? name + ' at ' + odds(p) + (stake ? ': ' + money(stake) + ' comes back as ' + money(stake * p / 100) + '.' : '.') : 'No price on ' + name + '.';
    }
    function init() {
        document.querySelectorAll('.tk-play').forEach(setup);
        document.querySelectorAll('form.tk-slip').forEach(slip);
    }
    ['input', 'change'].forEach(function (e) { document.addEventListener(e, function (ev) { var f = ev.target.closest && ev.target.closest('form.tk-slip'); if (f) { slip(f); } }); });
    document.addEventListener('mcc:swap', init);
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
}());
