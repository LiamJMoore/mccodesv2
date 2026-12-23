/* LMCodes: the sound of the city, made on the spot. No recordings: everything here is oscillators, two short loops of noise
   and a made-up room to echo in. Loaded by js/shell/sound.js, and only when the player has turned the sound on.

   Two rules hold it together.
   1. What is heard is worked out from the time and a number (the seed), never kept. So the next page, asked at the next
      moment, carries on in the same bar with the same train still passing. The seed is new for each visit, and the phrases
      are numbered and never start over, so no two are the same.
   2. Everything is written a few seconds ahead with the audio clock, so a busy page cannot make it stumble.

       var m = MCCAudio.mixer(context, { seed: 7 });
       m.levels({ volume: .7, city: true, music: true });
       m.start(Date.now() / 1000, facts);  m.pump(Date.now() / 1000, 3);     // and pump again, about once a second
       m.effect('win');

   It works on an OfflineAudioContext too, which is how tests/v4/sound.py measures it. */
(function () {
    'use strict';

    // ---- numbers to tune. The levels were set by measuring (tests/v4/sound_measure.js), not by ear.
    var TRIM = 0.72;                // after the limiter
    var CITY = 1.0, MUSIC = 0.85, FX = 0.9;
    var SLOW = 56, HOT = 18, CHASE = 112;       // beats a minute: calm, what full heat adds, and a chase
    var REST = 0.16;                // share of calm phrases in which the band sits out

    // ---- chance that can be asked again and gives the same answer
    function hash() {
        var h = 2166136261;
        for (var i = 0; i < arguments.length; i++) {
            var s = String(arguments[i]) + '|';
            for (var k = 0; k < s.length; k++) { h = Math.imul(h ^ s.charCodeAt(k), 16777619); }
        }
        return h >>> 0;
    }
    function dice() {
        var a = hash.apply(null, arguments);
        return function () {
            a = a + 0x6D2B79F5 | 0;
            var t = Math.imul(a ^ a >>> 15, 1 | a);
            t = t + Math.imul(t ^ t >>> 7, 61 | t) ^ t;
            return ((t ^ t >>> 14) >>> 0) / 4294967296;
        };
    }
    function pick(r, list) { return list[Math.floor(r() * list.length)]; }
    function hz(midi) { return 440 * Math.pow(2, (midi - 69) / 12); }

    // ---- the score's raw material
    var CHORDS = {                  // steps above the key note, then the notes above that
        i: [0, [3, 7, 10, 14]], iv: [5, [3, 7, 10, 14]], ii: [2, [3, 6, 10, 15]], V: [7, [4, 10, 13, 20]],
        VI: [8, [4, 7, 11, 14]], bII: [1, [4, 7, 11, 18]], III: [3, [4, 7, 11, 14]], VII: [10, [4, 10, 14, 21]], dim: [6, [3, 6, 9, 14]]
    };
    var NEXT = { i: ['iv', 'VI', 'ii', 'i', 'bII', 'VII'], iv: ['VII', 'i', 'ii', 'V'], ii: ['V', 'V', 'bII'], V: ['i', 'i', 'VI'], VI: ['ii', 'bII', 'iv'], bII: ['i', 'V'], III: ['VI', 'iv'], VII: ['III', 'i'], dim: ['V', 'i'] };
    var TENSE = [['i', 'i', 'bII', 'i', 'iv', 'i', 'dim', 'V'], ['i', 'i', 'i', 'dim', 'i', 'VI', 'bII', 'V'], ['i', 'bII', 'i', 'dim', 'iv', 'dim', 'V', 'V']];
    var RHYTHMS = [[[0, 1.5], [1.67, .33], [2, 2]], [[1, .6], [1.67, .33], [2, 1], [3, 1]], [[0, .67], [.67, .33], [1, 3]], [[1.67, .33], [2, .67], [2.67, 1.33]], [[0, 3], [3.67, .33]], [[.67, .33], [1, .67], [1.67, 1.33], [3, 1]]];
    var RUNS = [[0, 0, 12, 0, 0, 1, 0, 0], [0, 12, 0, 0, 1, 0, 12, 1], [0, 0, 0, 12, 0, 0, 13, 12], [0, 7, 0, 6, 0, 7, 0, 1]];
    var SCALE = [0, 2, 3, 5, 7, 8, 10];

    function mixer(ctx, opt) {
        opt = opt || {};
        var set = { volume: .7, city: true, music: true }, facts = {}, deck = null;
        var seed = opt.seed === undefined ? Math.floor(Math.random() * 4294967295) : opt.seed;
        var anchor = opt.anchor || null, noise = {}, waves = {};

        // ---- things made once
        function buffer(kind) {
            if (noise[kind]) { return noise[kind]; }
            var secs = kind === 'brown' ? 7 : 4, n = Math.floor(ctx.sampleRate * secs), b = ctx.createBuffer(1, n, ctx.sampleRate), d = b.getChannelData(0), last = 0, i;
            for (i = 0; i < n; i++) {
                var w = Math.random() * 2 - 1;
                if (kind === 'brown') { last = (last + .02 * w) / 1.02; d[i] = last * 3.5; } else { d[i] = w * .5; }
            }
            for (i = 0; i < 2000; i++) { d[n - 2000 + i] = d[n - 2000 + i] * (1 - i / 2000) + d[i] * i / 2000; }       // the end runs into the beginning
            return noise[kind] = b;
        }
        function wave(name) {
            var parts = { bass: [0, 1, .62, .34, .2, .12, .07, .04], keys: [0, 1, .3, .1, .12, .02, .03], horn: [0, .7, 1, .85, .6, .42, .3, .2, .13, .08], string: [0, 1, .5, .33, .25, .2, .16, .14, .12, .1, .09], hum: [0, 1, .5, .1, .3] }[name];
            return waves[name] || (waves[name] = ctx.createPeriodicWave(new Float32Array(parts.length), new Float32Array(parts)));
        }
        /** The echo is half of what all this costs to run, so it is short: about a second. */
        function room() {
            var n = Math.floor(ctx.sampleRate * 1.1), b = ctx.createBuffer(2, n, ctx.sampleRate);
            for (var c = 0; c < 2; c++) {
                for (var d = b.getChannelData(c), lp = 0, i = 0; i < n; i++) {
                    var x = i / n, open = .5 - .42 * x;                    // it gets darker as it dies away
                    lp += open * ((Math.random() * 2 - 1) - lp);
                    d[i] = i < 400 ? 0 : lp * Math.pow(1 - x, 2.6);
                }
            }
            var v = ctx.createConvolver(); v.buffer = b; return v;
        }
        function gain(v, to) { var g = ctx.createGain(); g.gain.value = v; if (to) { g.connect(to); } return g; }
        function filter(type, f, q, to) { var n = ctx.createBiquadFilter(); n.type = type; n.frequency.value = f; n.Q.value = q; if (to) { n.connect(to); } return n; }
        /** Draw a line through [seconds, value] points that begins at t0, which may already be past: then it joins in part of the way. */
        function line(param, t0, points) {
            var now = ctx.currentTime, i = 0;
            if (t0 < now) {
                while (i < points.length && t0 + points[i][0] <= now) { i++; }
                if (i === points.length) { param.setValueAtTime(points[i - 1][1], now); return; }
                var a = points[Math.max(0, i - 1)], b = points[i], f = b[0] === a[0] ? 1 : (now - t0 - a[0]) / (b[0] - a[0]);
                param.setValueAtTime(a[1] + (b[1] - a[1]) * f, now);
            } else { param.setValueAtTime(points[0][1], t0 + points[0][0]); i = 1; }
            for (; i < points.length; i++) { param.linearRampToValueAtTime(points[i][1], t0 + points[i][0]); }
        }
        function placed(to, where) {
            if (!ctx.createStereoPanner) { return to; }
            var p = ctx.createStereoPanner(); p.pan.value = where; p.connect(to); return p;
        }

        // ---- the desk. City and score go through a limiter; effects join after the faders for those two, before it.
        var out = gain(0, ctx.destination), limit = ctx.createDynamicsCompressor(), trim = gain(TRIM, out);
        limit.threshold.value = -9; limit.ratio.value = 14; limit.knee.value = 4; limit.attack.value = .004; limit.release.value = .22;
        limit.connect(trim);
        // small speakers cannot give the bottom octave and laptops rattle with it: take it down before the limiter sees it
        var shelf = filter('lowshelf', 170, .7, limit), desk = filter('highpass', 42, .6, shelf); shelf.gain.value = -5;
        var echo = room(), wet = gain(.55, desk); echo.connect(wet);
        var fxbus = gain(FX, limit), fxwet = gain(.3, echo); fxbus.connect(fxwet);

        /** One continuous stretch of sound, from start() to stop(). Its nodes are thrown away together. */
        function Deck(w0) {
            var c0 = ctx.currentTime + .03, live = [], beds = {}, slots = {}, nextBar = null, gone = false, heard = {};
            var fade = gain(0, desk), fadewet = gain(0, echo);
            var city = gain(set.city ? CITY : 0), wall = filter('lowpass', 14000, .3, fade), inside = gain(set.city ? CITY : 0, fade), cityfar = gain(.5, fadewet), music = gain(set.music ? MUSIC : 0), door = filter('lowpass', 9000, .4, fade), hall = gain(.34, fadewet);
            city.connect(wall); wall.connect(cityfar); inside.connect(cityfar); music.connect(door); door.connect(hall);
            var bus = {};
            function at(w) { return c0 + (w - w0); }
            function keep(n, end) { live.push(n); n.onended = function () { var i = live.indexOf(n); if (i >= 0) { live.splice(i, 1); } }; if (end) { n.stop(end); } }
            function osc(shape, f, t, len, to) {
                if (t + len <= ctx.currentTime + .02) { return null; }
                var o = ctx.createOscillator();
                if (shape === 'sine' || shape === 'triangle' || shape === 'sawtooth') { o.type = shape; } else { o.setPeriodicWave(wave(shape)); }
                if (typeof f === 'number') { o.frequency.value = f; } else { line(o.frequency, t, f); }
                o.connect(to); o.start(Math.max(t, ctx.currentTime)); keep(o, t + len);
                return o;
            }
            /** One note: a shape, a pitch (or a line of them), when, and its loudness as a line. */
            function note(shape, f, t, env, to) {
                var len = env[env.length - 1][0];
                if (t + len <= ctx.currentTime + .02) { return null; }
                var g = gain(0, to); line(g.gain, t, env);
                return osc(shape, f, t, len, g);
            }
            function hiss(kind, t, env, type, f, q, to, rate) {
                var len = env[env.length - 1][0];
                if (t + len <= ctx.currentTime + .02) { return; }
                var g = gain(0, to), fl = filter(type, typeof f === 'number' ? f : f[0][1], q, g), b = ctx.createBufferSource();
                if (typeof f !== 'number') { line(fl.frequency, t, f); }
                b.buffer = buffer(kind); b.loop = true; b.playbackRate.value = rate || 1; b.connect(fl); line(g.gain, t, env);
                b.start(Math.max(t, ctx.currentTime), (hash(t.toFixed(3)) % 3000) / 1000); keep(b, t + len);
            }

            // ---- beds: what goes on all the time. Each is built the first time it is wanted.
            function loop(kind, to, rate) { var b = ctx.createBufferSource(); b.buffer = buffer(kind); b.loop = true; b.playbackRate.value = rate || 1; b.connect(to); b.start(ctx.currentTime, Math.random() * 3); keep(b); return b; }
            /** A slow wander, made by playing the brown noise far too slowly. */
            function wander(param, depth, rate) { loop('brown', gain(depth, param), rate); }
            var BEDS = {
                traffic: function (g) { var a = gain(1, g); loop('brown', filter('lowpass', 260, .4, a)); loop('brown', filter('bandpass', 760, .5, gain(.7, a))); wander(a.gain, .7, .003); },
                rain: function (g) { loop('white', filter('highpass', 1500, .2, filter('lowpass', 6500, .2, gain(.2, g)))); loop('white', filter('bandpass', 480, .5, gain(.22, g)), .8); },
                murmur: function (g) { [[430, .9, .021], [760, .5, .027], [1250, .2, .033]].forEach(function (v) { var a = gain(v[1] * .5, g); loop('white', filter('bandpass', v[0], 2.2, a)); wander(a.gain, v[1] * 1.6, v[2]); }); },
                water: function (g) { var a = gain(.5, g); loop('brown', filter('bandpass', 420, .7, a)); wander(a.gain, 1.1, .004); },
                wind: function (g) { var f = filter('bandpass', 420, 2.4, g); loop('brown', f, 1.6); wander(f.frequency, 380, .002); },
                hum: function (g) { var o = ctx.createOscillator(); o.setPeriodicWave(wave('hum')); o.frequency.value = 60; o.connect(g); o.start(); keep(o); },
                hollow: function (g) { var a = gain(.8, g); loop('brown', filter('bandpass', 150, 3, a)); loop('brown', filter('bandpass', 610, 6, gain(.5, a))); wander(a.gain, .8, .002); }
            };
            /** How loud each bed is, here and now. The second number says whether it is in the room with the player. */
            function bedLevels(f) {
                var h = hour(), day = h >= 7 && h < 20, night = h >= 22 || h < 5, r = f.room, a = f.area, street = r === 'street';
                var t = { downtown: .85, market: .6, strip: .7, docks: .4, yard: .35, back: .3 }[a] || .5;
                t *= (day ? 1 : night ? .55 : .85) * (f.on === 'blackout' ? .6 : 1) * (f.sky === 'snow' ? .45 : f.sky === 'fog' ? .7 : 1);       // snow takes the noise out of a street
                return {
                    traffic: [r === 'tunnel' ? 0 : .34 * t, 0],
                    rain: [r === 'tunnel' ? 0 : .42 * f.rain * (r === 'still' ? .6 : 1), 0],
                    water: [a === 'docks' ? .3 : f.river && a === 'back' ? .12 : 0, 0],
                    wind: [.35 * (f.wind || 0) * ({ docks: 1, yard: .9, back: .5 }[a] || .25), 0],
                    murmur: [street && a === 'market' && day ? .24 : street && a === 'strip' ? (night || !day ? .24 : .1) : 0, 0],
                    crowd: [{ casino: .2, bar: .19, crowd: .2, floor: .22, station: .14, hall: .05 }[r] || 0, 1],
                    hum: [{ press: .014, works: .03, ward: .025, still: .02, cells: .018, gym: .01, room: .008, hall: .008 }[r] || 0, 1],
                    hollow: [r === 'tunnel' ? .5 : 0, 1]
                };
            }

            // ---- events: things that happen now and then. [seconds in a slot, longest it lasts, chance (facts, hour), what, words]
            var EVENTS = {
                car: [13, 7, function (f, h) { return f.room === 'tunnel' ? 0 : ({ downtown: .9, strip: .8, market: .6, docks: .45, yard: .4, back: .3 }[f.area] || .5) * (h > 1 && h < 5 ? .35 : 1); }, function (t, r) {
                    var len = 4 + r() * 3, way = r() < .5 ? 1 : -1, v = .07 + r() * .07, p = placed(city, way * .75);
                    if (p.pan) { line(p.pan, t, [[0, way * .75], [len, -way * .75]]); }
                    hiss('brown', t, [[0, 0], [len * .35, v * .5], [len * .48, v * 2.2], [len * .62, v * .7], [len, 0]], 'bandpass', [[0, 420], [len * .46, 1000], [len * .6, 560], [len, 260]], .7, p);
                    if (facts.rain > .3) { hiss('white', t, [[0, 0], [len * .48, v * .35], [len, 0]], 'highpass', 2600, .3, p); }
                }],
                horn: [100, 1, function (f, h) { return f.room !== 'tunnel' && (f.area === 'downtown' || f.area === 'market') && h > 6 && h < 23 ? .45 : 0; }, function (t, r) {
                    var p = filter('lowpass', 1100, .5, placed(city, r() * 1.4 - .7)), f = 330 + r() * 80, two = r() < .4;
                    [[0, .22], [.32, .3]].slice(0, two ? 2 : 1).forEach(function (b) { [f, f * 1.26].forEach(function (x) { note('horn', x, t + b[0], [[0, 0], [.02, .022], [b[1], .02], [b[1] + .06, 0]], p); }); });
                }, 'a car horn'],
                train: [200, 26, function (f, h) { return f.room === 'station' ? 1 : f.room === 'tunnel' ? .5 : f.area === 'yard' || f.area === 'back' ? .65 : h > 20 || h < 7 ? .5 : .25; }, function (t, r) {
                    var near = facts.room === 'station' || facts.room === 'tunnel' ? 2.2 : 1, p = placed(city, r() * 1.6 - .8), i;
                    hiss('brown', t, [[0, 0], [8, .13 * near], [15, .15 * near], [25, 0]], 'lowpass', 170, .8, p);
                    for (i = 0; i < 20; i++) {                             // over the joins, two wheels at a time
                        var v = .05 * near * Math.sin(Math.PI * (i + 1) / 21);
                        [0, .16].forEach(function (d) { hiss('brown', t + 3 + i * 1.02 + d, [[0, 0], [.012, v * 2], [.11, 0]], 'bandpass', 480, 1, p); });
                    }
                    if (r() < .75) { [[4.5, 1.1], [6, 2.2]].forEach(function (b) { [311, 370, 466].forEach(function (x) { note('horn', x, t + b[0], [[0, 0], [.18, .012 * near], [b[1], .011 * near], [b[1] + .5, 0]], p); }); }); }
                }, 'a train a long way off'],
                thunder: [48, 9, function (f) { return f.sky === 'storm' && f.room !== 'tunnel' ? .75 : 0; }, function (t, r) {
                    var p = placed(city, r() * 1.6 - .8), v = .3 + r() * .25, env = [[0, 0], [.08 + r() * .4, v]], u = 1;
                    while (u < 6) { env.push([u, v * (.25 + r() * .6) * (1 - u / 7)]); u += .4 + r() * .7; }
                    env.push([8, 0]);
                    hiss('brown', t, env, 'lowpass', [[0, 700], [1.2, 260], [8, 120]], .5, p);
                }, 'thunder'],
                foghorn: [80, 6, function (f) { return f.room === 'tunnel' || f.area !== 'docks' && !(f.sky === 'fog' && f.room === 'street') ? 0 : f.sky === 'fog' ? .8 : .4; }, function (t, r) {
                    var p = filter('lowpass', 340, .6, placed(city, r() - .5));
                    note('horn', [[0, 92], [.3, 98], [2.8, 97], [3.4, 90]], t, [[0, 0], [.35, .12], [2.8, .11], [3.6, 0]], p);
                }, 'a foghorn'],
                buoy: [23, 4, function (f) { return f.area === 'docks' && f.room === 'street' ? .5 : 0; }, function (t, r) { bell(t, 620, .012 + r() * .01, 3.2, placed(city, .6)); }, 'a bell on the water'],
                strikes: [3600, 32, function (f) { return f.room === 'tunnel' || f.room === 'press' ? 0 : 1; }, function (t) {
                    var n = Math.round(hour()) % 12 || 12;
                    for (var i = 0; i < n; i++) { bell(t + i * 2.5, 196, .05, 4, placed(city, -.4)); }
                }, 'the City Hall clock', true],
                dog: [140, 2, function (f, h) { return f.room === 'street' && (f.area === 'yard' || f.area === 'back') ? (h > 20 || h < 6 ? .7 : .3) : 0; }, function (t, r) {
                    var p = filter('bandpass', 700, .9, placed(city, r() * 1.8 - .9)), n = 1 + Math.floor(r() * 3), f = 300 + r() * 90;
                    for (var i = 0; i < n; i++) { note('string', [[0, f], [.04, f * 1.35], [.15, f * .7]], t + i * .42, [[0, 0], [.015, .07], [.07, .05], [.16, 0]], p); }
                }, 'a dog'],
                siren: [170, 14, function (f) { return f.room === 'tunnel' ? 0 : f.chase ? 0 : Math.min(.85, .06 + (f.heat || 0) * .13 + (f.on === 'sweep' ? .4 : 0)); }, function (t, r) {
                    var p = filter('lowpass', 900, .5, placed(city, r() * 1.6 - .8)), way = [];
                    for (var i = 0; i <= 6; i++) { way.push([i * 2, i % 2 ? 640 : 380]); }
                    note('triangle', way, t, [[0, 0], [4, .035], [8, .04], [12, 0]], p);
                }, 'a siren, streets away'],
                steps: [45, 7, function (f, h) { return f.room === 'cells' || f.room === 'hall' ? .7 : f.room === 'street' && (h > 19 || h < 7) ? .55 : 0; }, function (t, r) {
                    var to = facts.room === 'street' ? city : inside, way = r() < .5 ? 1 : -1, p = placed(to, way * .7), n = 7 + Math.floor(r() * 5), gap = .5 + r() * .12;
                    if (p.pan) { line(p.pan, t, [[0, way * .7], [n * gap, -way * .5]]); }
                    for (var i = 0; i < n; i++) { var v = .11 * Math.sin(Math.PI * (i + 1) / (n + 1)); hiss('white', t + i * gap + r() * .02, [[0, 0], [.004, v], [.05, v * .2], [.09, 0]], 'bandpass', i % 2 ? 900 : 760, 1.4, p); }
                }, 'somebody walking'],
                drip: [1.9, 1, function (f) { return f.room === 'tunnel' ? .8 : f.room === 'cells' ? .25 : f.rain > .2 && f.room !== 'floor' ? .5 * f.rain : 0; }, function (t, r) {
                    var f = 700 + r() * 900; note('sine', [[0, f], [.05, f * 1.7]], t, [[0, 0], [.004, .028], [.05, .01], [.09, 0]], placed(facts.room === 'tunnel' || facts.room === 'cells' ? inside : city, r() * 1.8 - .9));
                }, 'water dripping'],
                bag: [6.2, 3, function (f) { return f.room === 'gym' ? .85 : 0; }, function (t, r) {
                    for (var i = 0, n = 1 + Math.floor(r() * 4), p = placed(inside, r() * .8 - .4); i < n; i++) {
                        var u = t + i * (.24 + r() * .1), v = .2 + r() * .14;
                        note('sine', [[0, 130], [.09, 58]], u, [[0, 0], [.004, v], [.09, v * .4], [.2, 0]], p);
                        hiss('white', u, [[0, 0], [.002, v * 1.3], [.025, v * .35], [.06, 0]], 'bandpass', 1000, .7, p);
                        for (var k = 0; k < 3; k++) { hiss('white', u + .08 + k * .06 + r() * .02, [[0, 0], [.002, .018], [.03, 0]], 'bandpass', 4200, 6, p); }
                    }
                }, 'somebody on the heavy bag'],
                press: [1.92, 2.2, function (f) { return f.room === 'press' ? 1 : 0; }, function (t) {
                    [0, .48, .96, 1.44].forEach(function (d, i) {
                        hiss('white', t + d, [[0, 0], [.003, .32], [.03, .08], [.07, 0]], 'bandpass', i % 2 ? 1500 : 2100, 1.6, inside);
                        note('sine', [[0, 140], [.1, 88]], t + d + .05, [[0, 0], [.006, .09], [.14, 0]], inside);
                        hiss('white', t + d + .17, [[0, 0], [.09, .05], [.22, 0]], 'highpass', 3000, .4, inside);
                    });
                }, 'the printing press'],
                typing: [11, 5, function (f) { return f.room === 'press' ? .6 : f.room === 'room' || f.room === 'floor' ? .18 : 0; }, function (t, r) {
                    for (var i = 0, u = t, n = 12 + Math.floor(r() * 14); i < n; i++) { u += .07 + r() * r() * .3; hiss('white', u, [[0, 0], [.002, .03 + r() * .02], [.02, 0]], 'bandpass', 2300 + r() * 700, 3, inside); }
                    bell(u + .15, 1900, .012, .9, inside);
                }, 'a typewriter'],
                ticker: [6, 3, function (f) { return f.room === 'floor' ? .8 : 0; }, function (t, r) { for (var i = 0, n = 14 + Math.floor(r() * 16); i < n; i++) { hiss('white', t + i * .075, [[0, 0], [.002, .03], [.012, 0]], 'bandpass', 3400, 4, inside); } }, 'the ticker'],
                chips: [5, 1.5, function (f) { return f.room === 'casino' || f.room === 'bar' ? .6 : 0; }, function (t, r) {
                    for (var i = 0, n = 2 + Math.floor(r() * 5), p = placed(inside, r() * 1.4 - .7); i < n; i++) { note('sine', 2300 + r() * 1500, t + i * (.05 + r() * .05), [[0, 0], [.002, .014], [.03, .004], [.09, 0]], p); }
                }, 'glasses and chips'],
                clock: [2, 1.2, function (f) { return f.room === 'room' || f.room === 'hall' ? 1 : 0; }, function (t) { [[0, 1900], [1, 1500]].forEach(function (k) { hiss('white', t + k[0], [[0, 0], [.002, .02], [.02, 0]], 'bandpass', k[1], 5, inside); }); }, 'a clock', true],
                door: [58, 4, function (f) { return f.room === 'cells' ? .6 : 0; }, function (t) {
                    [211, 347, 562, 893, 1310].forEach(function (x, i) { note('sine', x, t, [[0, 0], [.003, .035 / (i + 1)], [.25, .014 / (i + 1)], [1.6 - i * .2, 0]], inside); });
                    hiss('white', t, [[0, 0], [.003, .16], [.05, .03], [.14, 0]], 'lowpass', 700, .5, inside);
                }, 'a steel door'],
                bubbles: [1.5, 1, function (f) { return f.room === 'still' ? .85 : 0; }, function (t, r) { for (var i = 0; i < 3; i++) { var f = 180 + r() * 160; note('sine', [[0, f], [.07, f * 1.9]], t + i * (.09 + r() * .1), [[0, 0], [.01, .06], [.07, 0]], inside); } }, 'something bubbling'],
                hammer: [9, 4, function (f) { return f.room === 'works' ? .6 : 0; }, function (t, r) { for (var i = 0, n = 2 + Math.floor(r() * 4); i < n; i++) { var u = t + i * .62; [820, 1370, 2210].forEach(function (x, k) { note('sine', x, u, [[0, 0], [.002, .03 / (k + 1)], [.08, .008 / (k + 1)], [.5, 0]], inside); }); } }, 'a hammer on metal'],
                ward: [3.2, 1, function (f) { return f.room === 'ward' ? 1 : 0; }, function (t) { note('sine', 880, t, [[0, 0], [.02, .008], [.12, .008], [.16, 0]], inside); }, 'a machine counting', true]
            };
            function bell(t, f, v, len, to) { [[1, 1], [2.01, .6], [2.76, .4], [5.4, .18]].forEach(function (p, i) { var l = len / (1 + i * .6); note('sine', f * p[0], t, [[0, 0], [.004, v * p[1]], [l * .2, v * p[1] * .4], [l * .5, v * p[1] * .12], [l, 0]], to); }); }

            function hour() { return (((lastW + clock()) % 86400) + 86400) % 86400 / 3600; }
            function clock() { return facts.clock || 0; }                 // seconds to add to the time to get the city's time of day
            var lastW = w0;

            function events(now, end) {
                if (!set.city) { slots = {}; return; }
                Object.keys(EVENTS).forEach(function (id) {
                    var e = EVENTS[id], len = e[0], shift = id === 'strikes' ? clock() % 3600 : 0;
                    if (slots[id] === undefined) { slots[id] = Math.floor((now + shift - e[1]) / len); }
                    for (;;) {
                        var r = dice(seed, id, slots[id]), luck = r(), t = slots[id] * len - shift + (e[5] ? 0 : r() * Math.max(0, len - 1));
                        if (t > end) { break; }
                        slots[id]++;
                        if (t + e[1] < now || luck >= e[2](facts, hour())) { continue; }
                        if (e[4]) { heard[id] = t; }
                        e[3](at(t), r);
                    }
                });
            }

            // ---- the band
            function band() {
                if (bus.keys) { return; }
                bus.bass = filter('lowpass', 900, .5, gain(1, music));
                bus.keys = filter('lowpass', 2100, .4, placed(music, -.22));
                bus.brush = placed(music, .25);
                bus.horn = filter('highpass', 320, .4, filter('bandpass', 1150, .7, gain(1.5, placed(music, .12))));
                bus.vibes = placed(music, .3);
                bus.shake = gain(1, music); bus.string = filter('lowpass', 1000, .5, bus.shake);
                bus.trem = gain(0, bus.shake.gain); osc0(9.5).connect(bus.trem);
                bus.vib = gain(9); osc0(5.3).connect(bus.vib);
            }
            function osc0(f) { var o = ctx.createOscillator(); o.frequency.value = f; o.start(); keep(o); return o; }
            function tension() { return facts.chase ? 1 : Math.max((facts.heat || 0) / 5 * .7, facts.fight ? .6 : 0); }
            function pace(t) { return t >= 1 ? CHASE : SLOW + HOT * t + { 0: 0, 1: 3, 2: -3 }[(facts.city || 0) % 3]; }
            function phrase(p) {
                var r = dice(seed, 'phrase', p), sec = dice(seed, 'key', Math.floor(p / 3)), T = tension();
                var key = 38 + ((facts.city || 1) * 5 + pick(sec, [0, 0, 5, -2, 3, 7])) % 12, chords = [pick(r, ['i', 'i', 'i', 'iv'])], i;
                for (i = 1; i < 7; i++) { chords.push(pick(r, NEXT[chords[i - 1]])); }
                chords.push(pick(r, ['V', 'V', 'bII', 'ii']));
                if (T >= .4) { chords = pick(r, TENSE); }
                var night = hour() >= 19 || hour() < 6;
                return { key: key, chords: chords, rest: r() < REST && T < .15, lead: r() < (night ? .72 : .5) ? pick(r, ['horn', 'horn', 'vibes']) : '', bars: pick(r, [[0, 1, 4, 5], [2, 3, 6], [1, 5, 6], [0, 2, 4], [3, 7]]),
                    rhythm: [pick(r, RHYTHMS), pick(r, RHYTHMS)], shape: [r(), r(), r(), r(), r(), r(), r(), r()].map(function (x) { return Math.floor(x * 5) - 2; }), from: Math.floor(r() * 4), comp: r(), brush: r() < .8, run: pick(r, RUNS) };
            }
            function near(n, lo) { while (n < lo) { n += 12; } while (n >= lo + 12) { n -= 12; } return n; }
            function bar(n, w, bpm) {
                band();
                var p = Math.floor(n / 8), k = n % 8, ph = phrase(p), r = dice(seed, 'bar', n), T = tension(), beat = 60 / bpm, t = at(w);
                var ch = CHORDS[ph.chords[k]], root = near(ph.key + ch[0], 29), tones = ch[1].map(function (x) { return near(ph.key + ch[0] + x, 53); }), full = beat * 4;
                function when(b) { return t + b * beat + (r() - .5) * (T >= 1 ? .008 : .024); }
                line(bus.trem.gain, t, [[0, T >= .4 ? .5 : .12], [full, T >= .4 ? .5 : .12]]);
                if (T >= 1) { run(ph, k, r, t, beat, root, tones, when); return; }
                if (ph.rest) { if (k === 0 || k === 5) { strings([root + 12, root + 19], t, full * 1.6, .03); } return; }
                // the bass: a held note when it is quiet, walking as the heat comes up
                var walk = T >= .28 || ph.comp > .8;
                if (walk) {
                    var to = near(ph.key + CHORDS[ph.chords[(k + 1) % 8]][0], 29);
                    [root, root + pick(r, [7, 3 + (ch[1][0] - 3), 12]), root + pick(r, [10, 7, 5]), to + pick(r, [-1, 1, 2])].forEach(function (m, i) { bass(m, when(i), beat * .95, i ? .17 : .21); });
                } else {
                    bass(root, when(0), beat * 2.6, .22);
                    if (r() < .7) { bass(r() < .6 ? root + 7 : root - (root > 33 ? 5 : -12), when(r() < .5 ? 2.67 : 3), beat * 1.1, .16); }
                }
                // the piano, or whatever is left of it
                var hits = ph.comp < .25 ? [[0, 3.4]] : ph.comp < .55 ? [[0, 2.2], [2.67, 1.2]] : [[.67, 1.6], [3, 1]];
                if (T >= .4) { hits = [[.67, .5], [2.67, .5]]; }
                hits.forEach(function (x, i) { if (i && r() < .25) { return; } var u = when(x[0]); tones.forEach(function (m, j) { keys(m, u + j * .013, x[1] * beat, (i ? .056 : .072) * (.8 + r() * .3)); }); });
                if (ph.brush || T > .2) {
                    [0, 2].forEach(function (b) { hiss('white', when(b), [[0, 0], [beat * .5, .017], [beat * 1.3, 0]], 'bandpass', 3300, .5, bus.brush); });
                    (T >= .4 ? [1, 1.67, 3, 3.67] : [1, 3]).forEach(function (b) { hiss('white', when(b), [[0, 0], [.004, .05], [.05, .014], [.16, 0]], 'bandpass', 4600, .6, bus.brush); });
                }
                if (T >= .28) { strings([root + 12, root + (k % 4 === 3 ? 18 : 19)].concat(T >= .55 ? [root + 25] : []), t, full * 1.05, .022 + .03 * T); }
                if (ph.lead && T < .55 && ph.bars.indexOf(k) >= 0) { lead(ph, k, r, ch, when, beat); }
            }
            function lead(ph, k, r, ch, when, beat) {
                var turn = ph.bars.indexOf(k), rhythm = ph.rhythm[turn % 2], base = ph.lead === 'horn' ? 62 : 70, at = 7 * 2 + ph.from + (turn % 3 === 2 ? -1 : turn % 2);
                var chord = ch[1].map(function (x) { return (ph.key + ch[0] + x) % 12; }).concat([(ph.key + ch[0]) % 12]);
                rhythm.forEach(function (x, i) {
                    if (i && turn > 1 && r() < .2) { return; }           // it is never told quite the same way twice
                    at += i ? ph.shape[(i + turn) % 8] || 1 : 0;
                    var m = ph.key + SCALE[((at % 7) + 7) % 7] + 12 * Math.floor(at / 7);
                    m = near(m, base - 3);
                    if (x[1] >= .9) { for (var d = 0; d < 4; d++) { if (chord.indexOf((m + d) % 12) >= 0) { m += d; break; } if (chord.indexOf((m - d + 12) % 12) >= 0) { m -= d; break; } } }
                    var u = when(x[0]), len = x[1] * beat * (ph.lead === 'horn' ? .95 : 1.6), v = ph.lead === 'horn' ? .125 : .075;
                    if (ph.lead === 'horn') {
                        var o = note('horn', [[0, hz(m) * .972], [.09, hz(m)]], u, [[0, 0], [.05, v], [len * .5, v * .8], [Math.max(len - .08, len * .6), v * .6], [len + .12, 0]], bus.horn);
                        if (o && len > .8) { bus.vib.connect(o.detune); }
                    } else { vibes(m, u, len + 1, v); }
                });
            }
            /** A chase: the same key, twice the speed, and no manners. */
            function run(ph, k, r, t, beat, root, tones, when) {
                for (var i = 0; i < 8; i++) { bass(root + ph.run[i], when(i / 2), beat * .42, i % 2 ? .13 : .19); }
                for (i = 0; i < 8; i++) { hiss('white', when(i / 2), [[0, 0], [.003, i % 4 === 2 ? .075 : .03], [.03, .01], [.07, 0]], 'bandpass', 5200, .7, bus.brush); }
                [0].concat(k % 2 ? [2.5, 3] : [2]).forEach(function (b) { note('sine', [[0, 98], [.12, 49]], when(b), [[0, 0], [.005, .17], [.12, .07], [.34, 0]], music); });
                strings([root + 24, root + 31, root + (k % 2 ? 36 : 37)], t, beat * 4.1, .034 + .008 * (k % 4));
                if (k % 4 === 3) { [2.5, 3.5].forEach(function (b) { tones.slice(0, 3).forEach(function (m) { note('horn', hz(m + 1), when(b), [[0, 0], [.02, .035], [.16, .02], [.24, 0]], bus.string); }); }); }
            }
            function bass(m, t, len, v) { note('bass', hz(m), t, [[0, 0], [.012, v], [.14, v * .62], [len * .8, v * .3], [len, 0]], bus.bass); }
            function keys(m, t, len, v) { note('keys', hz(m), t, [[0, 0], [.008, v], [.22, v * .55], [len, v * .22], [len + .5, 0]], bus.keys); }
            function vibes(m, t, len, v) { note('sine', hz(m), t, [[0, 0], [.006, v], [len * .3, v * .5], [len, 0]], bus.vibes); note('sine', hz(m) * 4, t, [[0, 0], [.004, v * .3], [.35, 0]], bus.vibes); }
            function strings(ms, t, len, v) { ms.forEach(function (m) { [-6, 6].forEach(function (c) { var o = note('string', hz(m), t, [[0, 0], [len * .35, v], [len * .8, v * .8], [len, 0]], bus.string); if (o) { o.detune.value = c; } }); }); }

            /** Set the beat going again from this bar when the pace has to change; otherwise leave it alone. */
            function aim(w, n) { anchor = { w: w, n: n, bpm: pace(tension()), t: tension() }; }
            function starts(n) { return anchor.w + (n - anchor.n) * 240 / anchor.bpm; }
            function score(now, end) {
                if (!set.music) { nextBar = null; return; }
                if (!anchor || now - anchor.w > 7200 || now < anchor.w - 60) { aim(now + .4, anchor ? (Math.floor(anchor.n / 8) + 1) * 8 : 0); nextBar = null; }
                if (nextBar === null) {
                    nextBar = Math.max(anchor.n, anchor.n + Math.floor((now - anchor.w) * anchor.bpm / 240));
                    if (Math.abs(anchor.t - tension()) > .01) { nextBar++; aim(now + .15, nextBar); }        // arrived somewhere worse: it changes at once
                }
                while (starts(nextBar) < end) {
                    if (Math.abs(anchor.t - tension()) > .01) { aim(starts(nextBar), nextBar); }
                    bar(nextBar, starts(nextBar), anchor.bpm);
                    nextBar++;
                }
            }

            // ---- what the outside may do with a deck
            this.pump = function (w, ahead) { lastW = w; if (gone) { return; } events(w, w + ahead); score(w, w + ahead); };
            this.place = function (quick) {
                var t = ctx.currentTime, s = quick ? .01 : 1.2, L = bedLevels(facts), muffled = facts.room !== 'street';
                Object.keys(L).forEach(function (id) {
                    var v = L[id][0];
                    if (!beds[id]) {
                        if (!v || !set.city) { return; }
                        beds[id] = gain(0, L[id][1] ? inside : city);
                        BEDS[id === 'crowd' ? 'murmur' : id](beds[id]);
                    }
                    beds[id].gain.setTargetAtTime(v, t, s);
                });
                wall.frequency.setTargetAtTime(muffled ? (facts.room === 'tunnel' ? 260 : 620) : 14000, t, s);
                // on the Strip the band is not in your head: it is behind a wall, and you are outside
                door.frequency.setTargetAtTime(facts.area === 'strip' && facts.room === 'street' ? 620 : 9000, t, s);
            };
            this.levels = function () {
                var t = ctx.currentTime;
                [city, inside].forEach(function (g) { g.gain.setTargetAtTime(set.city ? CITY : 0, t, .1); });
                music.gain.setTargetAtTime(set.music ? MUSIC : 0, t, .1);
                this.place();
            };
            this.fade = function (to, secs) { [fade, fadewet].forEach(function (g) { var t = ctx.currentTime; g.gain.cancelScheduledValues(t); g.gain.setValueAtTime(g.gain.value, t); g.gain.linearRampToValueAtTime(to, t + secs); }); };
            this.end = function () { gone = true; live.slice().forEach(function (n) { try { n.onended = null; n.stop(); n.disconnect(); } catch (e) { /* had not begun */ } }); live = []; [fade, fadewet].forEach(function (g) { g.disconnect(); }); };
            this.phrase = phrase;
            this.voices = function () { return live.length; };
            this.key = function () { return anchor ? phrase(Math.floor((nextBar || 0) / 8)).key : 38; };
            this.words = function (w) {
                var L = bedLevels(facts), say = [], names = { rain: 'rain', traffic: 'traffic', murmur: 'people', crowd: 'people talking', water: 'water', wind: 'wind', hollow: 'the tunnels breathing' };
                Object.keys(names).forEach(function (id) { if (L[id][0] > (id === 'wind' ? .1 : .07)) { say.push(names[id]); } });
                Object.keys(heard).forEach(function (id) { if (heard[id] <= w && w - heard[id] < 45) { say.push(EVENTS[id][4]); } });
                return say;
            };
        }

        // ---- effects: short, in the key the band is in, and never more than a second or so
        function effect(kind) {
            var t = ctx.currentTime + .012, key = deck ? deck.key() : 38, to = fxbus;
            while (key < 57) { key += 12; }
            function n(shape, f, at, env, bus) { var g = gain(0, bus || to), o = ctx.createOscillator(); if (shape === 'sine' || shape === 'triangle') { o.type = shape; } else { o.setPeriodicWave(wave(shape)); } if (typeof f === 'number') { o.frequency.value = f; } else { line(o.frequency, t + at, f); } line(g.gain, t + at, env); o.connect(g); o.start(t + at); o.stop(t + at + env[env.length - 1][0]); }
            function h(at, env, type, f, q) { var g = gain(0, to), fl = filter(type, f, q, g), b = ctx.createBufferSource(); b.buffer = buffer('white'); b.connect(fl); line(g.gain, t + at, env); b.start(t + at, Math.random() * 2); b.stop(t + at + env[env.length - 1][0]); }
            function chime(m, at, v, len) { n('sine', hz(m), at, [[0, 0], [.005, v], [len * .3, v * .45], [len, 0]]); n('sine', hz(m) * 4, at, [[0, 0], [.003, v * .16], [.22, 0]]); n('keys', hz(m), at, [[0, 0], [.006, v * .5], [len * .5, 0]]); }
            var all = {
                win: function () { chime(key + 7, 0, .13, .5); chime(key + 12, .11, .15, .8); },
                lose: function () { [[key - 9, 0], [key - 12, .19]].forEach(function (x, i) { n('horn', [[0, hz(x[0]) * 1.01], [.5, hz(x[0]) * .97]], x[1], [[0, 0], [.03, .11], [.2, .07], [i ? .62 : .24, 0]], low); }); n('sine', [[0, 95], [.16, 46]], .19, [[0, 0], [.005, .3], [.3, 0]]); },
                jackpot: function () { [0, 3, 7, 10, 14].forEach(function (x, i) { chime(key + 12 + x, i * .085, .11, .9); }); for (var i = 0; i < 7; i++) { n('sine', 2400 + Math.random() * 1900, .42 + i * .05, [[0, 0], [.002, .035], [.09, 0]]); } },
                level: function () { [[0, 7, 12], [1, 8, 13], [4, 7, 12]].forEach(function (c, i) { c.forEach(function (x) { n('horn', hz(key + x), i * .2, [[0, 0], [.04, .085], [i < 2 ? .16 : .6, .06], [i < 2 ? .22 : 1.1, 0]], low); }); }); chime(key + 24, .4, .07, 1); },
                // a pin through cloth, then two horns and a bell: small and dry, not a fanfare
                medal: function () { h(0, [[0, 0], [.002, 1], [.03, 0]], 'bandpass', 2600, 2); [[7, 0, .3], [12, .22, .9]].forEach(function (x) { n('horn', hz(key + x[0]), x[1], [[0, 0], [.04, .1], [x[2] * .6, .06], [x[2], 0]], low); }); chime(key + 19, .3, .09, 1.2); chime(key + 24, .42, .06, 1.2); },
                best: function () { chime(key + 7, 0, .12, .5); chime(key + 12, .11, .13, .7); chime(key + 16, .22, .12, .8); chime(key + 19, .36, .13, 1.3); n('horn', hz(key), .36, [[0, 0], [.06, .07], [.5, .05], [1, 0]], low); },
                message: function () { [0, .16].forEach(function (a) { [[1568, .13], [2093, .075], [3951, .02]].forEach(function (p) { n('sine', p[0], a, [[0, 0], [.003, p[1]], [.1, p[1] * .4], [.42, 0]]); }); }); },
                hit: function () { n('sine', [[0, 210], [.08, 66]], 0, [[0, 0], [.003, .7], [.08, .25], [.17, 0]]); h(0, [[0, 0], [.002, .75], [.03, .16], [.07, 0]], 'bandpass', 900, .7); },
                info: function () { h(0, [[0, 0], [.002, 1.6], [.035, 0]], 'bandpass', 1250, 4); n('sine', 620, 0, [[0, 0], [.002, .42], [.07, 0]]); },
                card: function () { h(0, [[0, 0], [.012, .7], [.07, 0]], 'bandpass', 3000, .5); h(.06, [[0, 0], [.002, 2.2], [.03, 0]], 'bandpass', 1600, 1.5); },
                coin: function () { [0, .07].forEach(function (a) { n('sine', 3100 + a * 6000, a, [[0, 0], [.002, .12], [.05, .05], [.22, 0]]); }); },
                stamp: function () { n('sine', [[0, 160], [.06, 75]], 0, [[0, 0], [.003, .5], [.11, 0]]); h(0, [[0, 0], [.002, .8], [.045, 0]], 'lowpass', 1500, .5); }
            };
            var low = filter('lowpass', 1500, .4, to);
            (all[kind] || all.info)();
        }

        return {
            context: ctx,
            start: function (w, f) { if (f) { facts = f; } if (deck) { deck.end(); } deck = new Deck(w); deck.place(true); deck.fade(1, opt.fadeIn || 1.1); },
            facts: function (f) { facts = f; if (deck) { deck.place(); } },
            levels: function (s) { Object.assign(set, s); out.gain.setTargetAtTime(set.volume * set.volume, ctx.currentTime, .03); if (deck) { deck.levels(); } },
            pump: function (w, ahead) { if (deck) { deck.pump(w, ahead); } },
            fade: function (to, secs) { if (deck) { deck.fade(to, secs); } },
            stop: function () { if (deck) { deck.end(); deck = null; } },
            effect: effect,
            playing: function () { return !!deck; },
            state: function () { return { seed: seed, anchor: anchor }; },
            voices: function () { return deck ? deck.voices() : 0; },
            words: function (w) { return deck ? deck.words(w) : []; },
            phrase: function (p) { return deck ? deck.phrase(p) : null; }              // for the tests: what the band means to play
        };
    }

    window.MCCAudio = { mixer: mixer };
})();
