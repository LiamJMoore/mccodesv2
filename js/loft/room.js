/* LMCodes: a home in the round. Hand written WebGL 2, no libraries: a furnished room at night over a wet city, with every lamp's shadows.
   How a picture is made: the city outside at half size, the room upside down for the floor, the room back to front for the window glass, the room
   itself, then what glows is spread and the whole is toned like film. The shadows are worked out on the graphics chip when something is moved and
   kept: how much of each lamp a point can see does not change when the fire flickers, only how bright the fire is.
   Everything that stands still is one list of triangles. js/loft/shape.js makes them, js/loft/things.js says what they are, js/loft/glass.js has the shaders. */
(function () {
    'use strict';
    var NIGHT = { dusk: .75, night: 1, deep: 1, dawn: .55, day: 0 };
    function hex(c, k) { return [1, 3, 5].map(function (i) { return Math.pow(parseInt(c.substr(i, 2), 16) / 255, 2.2) * (k === undefined ? 1 : k); }); }
    function mul(a, b) { var o = new Float32Array(16); for (var c = 0; c < 4; c++) { for (var r = 0; r < 4; r++) { for (var k = 0; k < 4; k++) { o[c * 4 + r] += a[k * 4 + r] * b[c * 4 + k]; } } } return o; }
    function persp(f, a, n, z) { var t = 1 / Math.tan(f / 2); return new Float32Array([t / a, 0, 0, 0, 0, t, 0, 0, 0, 0, (z + n) / (n - z), -1, 0, 0, 2 * z * n / (n - z), 0]); }
    function norm(v) { var l = Math.hypot(v[0], v[1], v[2]) || 1; return [v[0] / l, v[1] / l, v[2] / l]; }
    function cross(a, b) { return [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]]; }
    function dot(a, b) { return a[0] * b[0] + a[1] * b[1] + a[2] * b[2]; }
    function look(e, t) { var z = norm([e[0] - t[0], e[1] - t[1], e[2] - t[2]]), x = norm(cross([0, 1, 0], z)), y = cross(z, x); return new Float32Array([x[0], y[0], z[0], 0, x[1], y[1], z[1], 0, x[2], y[2], z[2], 0, -dot(x, e), -dot(y, e), -dot(z, e), 1]); }
    function inverse(m) { var a = m, o = new Float32Array(16), i, d; function c(r, k) { var s = []; for (var x = 0; x < 4; x++) { if (x !== r) { for (var y = 0; y < 4; y++) { if (y !== k) { s.push(a[x * 4 + y]); } } } } return (s[0] * (s[4] * s[8] - s[5] * s[7]) - s[1] * (s[3] * s[8] - s[5] * s[6]) + s[2] * (s[3] * s[7] - s[4] * s[6])) * ((r + k) % 2 ? -1 : 1); } d = 0; for (i = 0; i < 4; i++) { d += a[i] * c(0, i); } for (i = 0; i < 16; i++) { o[i] = c(i % 4, i >> 2) / d; } return o; }
    var ONE = new Float32Array([1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1]);
    function place(x, y, z, a) { var c = Math.cos(a), s = Math.sin(a); return new Float32Array([c, 0, -s, 0, 0, 1, 0, 0, s, 0, c, 0, x, y, z, 1]); }
    function seeded(n) { var x = n * 9301 + 49297; return function () { x = (x * 1103515245 + 12345) & 0x7fffffff; return (x >> 8) / 8388608; }; }

    function make(canvas, opt) {
        opt = opt || {};
        var gl = canvas.getContext('webgl2', { alpha: false, antialias: false, depth: false, stencil: false, powerPreference: 'high-performance', preserveDrawingBuffer: !!opt.still });
        var Sh = window.MCCLoftShape, T = window.MCCLoftThings, G = window.MCCLoftGlass;
        if (!gl || !Sh || !T || !G) { return null; }
        var hdr = !!gl.getExtension('EXT_color_buffer_float'), slow = false, dead = false, R = {}, s = null, progs = {}, enc = hdr ? 1 : 6;
        gl.getExtension('OES_texture_float_linear');
        function program(v, f) {
            var p = gl.createProgram(), ok = true; [[gl.VERTEX_SHADER, v], [gl.FRAGMENT_SHADER, f]].forEach(function (d) { var h = gl.createShader(d[0]); gl.shaderSource(h, d[1]); gl.compileShader(h); gl.attachShader(p, h); if (!gl.isContextLost() && !gl.getShaderParameter(h, gl.COMPILE_STATUS)) { ok = false; if (window.console) { console.warn('loft: ' + gl.getShaderInfoLog(h)); } } });
            gl.linkProgram(p); if (!ok || !gl.getProgramParameter(p, gl.LINK_STATUS)) { throw new Error('shader ' + gl.getProgramInfoLog(p)); }
            var u = {}, n = gl.getProgramParameter(p, gl.ACTIVE_UNIFORMS); for (var i = 0; i < n; i++) { var a = gl.getActiveUniform(p, i), k = a.name.replace('[0]', ''); u[k] = { at: gl.getUniformLocation(p, a.name), t: a.type }; }
            return { p: p, u: u };
        }
        function use(p, vals) { gl.useProgram(p.p); if (vals) { set(p, vals); } return p; }
        function set(p, vals) { for (var k in vals) { var u = p.u[k], v = vals[k]; if (!u) { continue; } switch (u.t) { case gl.FLOAT: gl.uniform1fv(u.at, typeof v === 'number' ? [v] : v); break; case gl.FLOAT_VEC2: gl.uniform2fv(u.at, v); break; case gl.FLOAT_VEC3: gl.uniform3fv(u.at, v); break; case gl.FLOAT_VEC4: gl.uniform4fv(u.at, v); break; case gl.FLOAT_MAT4: gl.uniformMatrix4fv(u.at, false, v); break; default: gl.uniform1i(u.at, v); } } }
        function tex(target, wrap, filter) { var t = gl.createTexture(); gl.bindTexture(target, t); [gl.TEXTURE_WRAP_S, gl.TEXTURE_WRAP_T].forEach(function (w) { gl.texParameteri(target, w, wrap || gl.CLAMP_TO_EDGE); }); if (target === gl.TEXTURE_3D) { gl.texParameteri(target, gl.TEXTURE_WRAP_R, gl.CLAMP_TO_EDGE); } gl.texParameteri(target, gl.TEXTURE_MIN_FILTER, filter || gl.LINEAR); gl.texParameteri(target, gl.TEXTURE_MAG_FILTER, filter || gl.LINEAR); return t; }
        var FMT = hdr ? [gl.RGBA16F, gl.RGBA, gl.HALF_FLOAT] : [gl.RGBA8, gl.RGBA, gl.UNSIGNED_BYTE];
        function target(w, h, depth, fmt) { fmt = fmt || FMT; var o = { w: w, h: h, t: tex(gl.TEXTURE_2D), f: gl.createFramebuffer(), d: null }; gl.texImage2D(gl.TEXTURE_2D, 0, fmt[0], w, h, 0, fmt[1], fmt[2], null); gl.bindFramebuffer(gl.FRAMEBUFFER, o.f); gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, o.t, 0); if (depth) { o.d = gl.createRenderbuffer(); gl.bindRenderbuffer(gl.RENDERBUFFER, o.d); gl.renderbufferStorage(gl.RENDERBUFFER, gl.DEPTH_COMPONENT24, w, h); gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.RENDERBUFFER, o.d); } return o; }
        function multi(w, h, n) { var o = { w: w, h: h, f: gl.createFramebuffer(), c: gl.createRenderbuffer(), d: gl.createRenderbuffer() }; gl.bindFramebuffer(gl.FRAMEBUFFER, o.f); gl.bindRenderbuffer(gl.RENDERBUFFER, o.c); gl.renderbufferStorageMultisample(gl.RENDERBUFFER, n, FMT[0], w, h); gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.RENDERBUFFER, o.c); gl.bindRenderbuffer(gl.RENDERBUFFER, o.d); gl.renderbufferStorageMultisample(gl.RENDERBUFFER, n, gl.DEPTH_COMPONENT24, w, h); gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.RENDERBUFFER, o.d); return o; }
        function drop(o) { if (o) { if (o.t) { gl.deleteTexture(o.t); } if (o.c) { gl.deleteRenderbuffer(o.c); } if (o.d) { gl.deleteRenderbuffer(o.d); } gl.deleteFramebuffer(o.f); } }
        function bind(unit, t, kind) { gl.activeTexture(gl.TEXTURE0 + unit); gl.bindTexture(kind || gl.TEXTURE_2D, t); }
        /** A list of triangles on the chip. ranges: name => [first, count] for what is solid and what is clear. */
        function upload(f, n, idx, old) { var o = old || { v: gl.createVertexArray(), b: gl.createBuffer(), i: gl.createBuffer() }; gl.bindVertexArray(o.v); gl.bindBuffer(gl.ARRAY_BUFFER, o.b); gl.bufferData(gl.ARRAY_BUFFER, f.subarray(0, n * 8), gl.STATIC_DRAW); gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, o.i); gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, idx, gl.STATIC_DRAW); [[0, 3, gl.FLOAT, false, 0], [1, 4, gl.BYTE, true, 12], [2, 4, gl.UNSIGNED_BYTE, true, 16], [3, 3, gl.FLOAT, false, 20]].forEach(function (a) { gl.enableVertexAttribArray(a[0]); gl.vertexAttribPointer(a[0], a[1], a[2], a[3], 32, a[4]); }); gl.bindVertexArray(null); return o; }
        function single(mesh) { var i = new Uint32Array(mesh.i.length + mesh.g.length); i.set(mesh.i); i.set(mesh.g, mesh.i.length); var o = upload(mesh.f, mesh.n, i); o.solid = mesh.i.length; o.clear = mesh.g.length; o.lights = mesh.lights; return o; }
        function forget(o) { if (o) { gl.deleteVertexArray(o.v); gl.deleteBuffer(o.b); gl.deleteBuffer(o.i); } }

        // ---- the room as it stands
        var W, D, H, detail = opt.detail || 1, meshes = {}, parts = null, world = null, ranges = {}, tall = {}, lights = [], boxes = [], panes = [], movers = [], people = [], held = null, sel = 0, frameMesh = {}, fromShape = '', city = null, black = null, cards = null, cardsOn = 0, face = null, sign = null, car = null, pet = null;
        var bake = { v: [], f: [], fb: gl.createFramebuffer(), box: null, jobs: [], nx: 0, ny: 0, nz: 0, fw: 0, fh: 0 };
        function kind(k) { return s.kinds[k]; }
        function thing(id) { return s.things.filter(function (t) { return t[0] === id; })[0] || null; }
        function foot(t) { var k = kind(t[1]), odd = t[6] % 2; return [t[4], t[5], odd ? k.d : k.w, odd ? k.w : k.d]; }
        function meet(a, b) { return a[0] < b[0] + b[2] && b[0] < a[0] + a[2] && a[1] < b[1] + b[3] && b[1] < a[1] + a[3]; }
        /** How high a small thing stands: on the highest top under it. */
        function lift(t, list) { if (kind(t[1]).layer !== 'top') { return 0; } var r = foot(t), up = 0; (list || s.things).forEach(function (o) { var k = kind(o[1]); if (o[3] && o[0] !== t[0] && k.top > up && meet(r, foot(o))) { up = k.top; } }); return up / 100; }
        function model(k, col) { var key = k + ':' + col + ':' + (kind(k).layer === 'ceil' ? H : 0); if (!meshes[key]) { var b = Sh.Builder(detail, H * 100, have()); if (T[k]) { T[k](b, kind(k).cols[col] || kind(k).cols[0]); } meshes[key] = b.mesh; } return meshes[key]; }
        function have() { var d = s.deeds; return { trophy: (d.trophies || []).length, relic: (d.relics || []).length, medal: (d.medals || []).length }; }
        function turnBox(b, t, x, z, up) { var w = b[4], d = b[5], q = t % 2 ? [d, w] : [w, d], p = [[b[1], b[2]], [b[2], -b[1]], [-b[1], -b[2]], [-b[2], b[1]]][t]; return [x + (p[0] - q[0] / 2) / 100, up + b[3] / 100, z + (p[1] - q[1] / 2) / 100, x + (p[0] + q[0] / 2) / 100, up + (b[3] + b[6]) / 100, z + (p[1] + q[1] / 2) / 100]; }
        function build() {
            var key = s.shape + s.wall + s.floor + detail; if (fromShape !== key) { parts = Sh.shell(s, detail); fromShape = key; }
            var groups = { back: new Sh.Mesh(), left: new Sh.Mesh(), right: new Sh.Mesh(), ceil: new Sh.Mesh(), 'in': new Sh.Mesh() }, all = [], k; boxes = []; tall = {};
            for (k in parts) { groups[k].add(parts[k].mesh, 0, 0, 0, 0); all = all.concat(parts[k].mesh.lights); }
            s.things.forEach(function (t) {
                if (!t[3] || (held && held.id === t[0]) || !kind(t[1])) { return; }
                var m = model(t[1], t[2]), f = foot(t), x = (f[0] + f[2] / 2) / 2, z = (f[1] + f[3] / 2) / 2, up = lift(t), l = kind(t[1]).layer, big = kind(t[1]).tall > 105 && l === 'floor' && z > D * .4 || l === 'ceil' && kind(t[1]).solids.some(function (b) { return b[3] < 150; }), g = big ? 'f' + t[0] : l === 'ceil' ? 'ceil' : (l === 'wall' || l === 'glass' ? ['back', 'left', 'in', 'right'][t[6]] : 'in');
                if (big) { groups[g] = new Sh.Mesh(); tall[g] = [x, z]; }
                groups[g].add(m, t[6], x, up, z);
                m.lights.forEach(function (q) { var c = [1, 0, -1, 0][t[6]], n = [0, 1, 0, -1][t[6]]; all.push({ x: q.x * c + q.z * n + x, y: q.y + up, z: -q.x * n + q.z * c + z, c: q.c, p: q.p }); });
                if (l !== 'rug' && l !== 'glass') { kind(t[1]).solids.forEach(function (b) { if (b[0] !== 'l' && b[0] !== 'v' && b[6] > 3) { boxes.push(turnBox(b, t[6], x, z, up)); } }); }
            });
            // what is built in throws shadows too
            var fz = s.fire[0] / 2, fl = s.fire[1] / 2; if (s.fire[2] === 'stove') { boxes.push([0, .14, fz + fl / 2 - .25, .3, .78, fz + fl / 2 + .25], [.06, .8, fz + fl / 2 - .08, .22, H, fz + fl / 2 + .08]); } else { var o = Math.min(.96, (fl - .06) * .56), a = fz + .03, e = fz + fl - .03, m = fz + fl / 2; boxes.push([0, 0, a, .4, 1.12, m - o / 2], [0, 0, m + o / 2, .4, 1.12, e], [0, .76, m - o / 2, .4, 1.18, m + o / 2]); }
            s.posts.forEach(function (p) { boxes.push([p[0] / 2 + .16, 0, p[1] / 2 + .16, p[0] / 2 + .34, H, p[1] / 2 + .34]); });
            boxes = boxes.slice(0, 380);
            // six lamps cast shadows: the fire and the five brightest. The rest lend their light to the nearest of those
            var fire = all.shift(); all.sort(function (a, b) { return b.p - a.p; }); lights = [fire].concat(all.slice(0, 5)).map(function (l) { return { x: l.x, y: l.y, z: l.z, c: hex(l.c, l.p * 1.5) }; });
            all.slice(5).forEach(function (l) { var best = 1, far = 1e9; for (var i = 1; i < lights.length; i++) { var d = Math.hypot(lights[i].x - l.x, lights[i].y - l.y, lights[i].z - l.z); if (d < far) { far = d; best = i; } } var c = hex(l.c, l.p * .8); lights[best].c = lights[best].c.map(function (v, i) { return v + c[i]; }); });
            panes = s.panes.map(function (p) { return p[0] === 'back' ? [[p[1] / 100, p[3] / 100, -.1, 0], [p[2] / 100, p[4] / 100, -.1, 0]] : (p[0] === 'left' ? [[-.1, p[3] / 100, p[1] / 100, 0], [-.1, p[4] / 100, p[2] / 100, 0]] : (p[0] === 'right' ? [[W + .1, p[3] / 100, p[1] / 100, 0], [W + .1, p[4] / 100, p[2] / 100, 0]] : [[p[1] / 100, H, p[3] / 100, 1], [p[2] / 100, H + .05, p[4] / 100, 1]])); }).slice(0, 6);
            // one list for all of it
            var n = 0, ni = 0; for (k in groups) { n += groups[k].n; ni += groups[k].i.length + groups[k].g.length; }
            var f32 = new Float32Array(n * 8), idx = new Uint32Array(ni), base = 0, at = 0; ranges = {}; R.stats.triangles = ni / 3;
            ['i', 'g'].forEach(function (which) { base = 0; for (var k in groups) { var g = groups[k]; if (which === 'i') { f32.set(g.f.subarray(0, g.n * 8), base * 8); ranges[k] = { i: null, g: null }; } var from = at; for (var j = 0; j < g[which].length; j++) { idx[at++] = g[which][j] + base; } ranges[k][which] = [from * 4, at - from]; base += g.n; } });
            world = upload(f32, n, idx, world); shadows();
        }

        // ---- the shadows
        function shadows() {
            var nx = Math.min(56, Math.ceil(W / .2)), nz = Math.min(40, Math.ceil(D / .2)), ny = Math.min(20, Math.ceil(H / .24)), fw = Math.round(W * (opt.small ? 22 : 34)), fh = Math.round(D * (opt.small ? 22 : 34)), i;
            if (bake.nx !== nx || bake.ny !== ny || bake.nz !== nz || bake.fw !== fw) {
                bake.v.concat(bake.f).forEach(function (t) { gl.deleteTexture(t); }); bake.v = []; bake.f = [];
                for (i = 0; i < 2; i++) { bake.v.push(tex(gl.TEXTURE_3D)); gl.texImage3D(gl.TEXTURE_3D, 0, gl.RGBA8, nx, nz, ny, 0, gl.RGBA, gl.UNSIGNED_BYTE, null); bake.f.push(tex(gl.TEXTURE_2D)); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA8, fw, fh, 0, gl.RGBA, gl.UNSIGNED_BYTE, null); }
                bake.nx = nx; bake.ny = ny; bake.nz = nz; bake.fw = fw; bake.fh = fh;
            }
            if (!bake.box) { bake.box = tex(gl.TEXTURE_2D, 0, gl.NEAREST); }
            var d = new Float32Array(Math.max(1, boxes.length) * 8); boxes.forEach(function (b, i) { d.set([b[0], b[1], b[2], 0, b[3], b[4], b[5], 0], i * 8); });
            gl.bindTexture(gl.TEXTURE_2D, bake.box); gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, false); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA32F, 2, Math.max(1, boxes.length), 0, gl.RGBA, gl.FLOAT, d);
            bake.jobs = []; for (i = 0; i < 8; i++) { bake.jobs.push([1, i]); } for (i = 0; i < ny; i++) { bake.jobs.push([0, i]); }
        }
        function shade(n) {
            if (!bake.jobs.length) { return false; }
            var p = use(progs.bake), a = [], b = [], l = []; panes.forEach(function (q) { a = a.concat(q[0]); b = b.concat(q[1]); }); while (a.length < 24) { a.push(0); b.push(0); } for (var i = 0; i < 6; i++) { var q = lights[i]; l.push(q ? q.x : 0, q ? q.y : 0, q ? q.z : 0, q ? (i ? .07 : .16) : 0); }
            gl.disable(gl.DEPTH_TEST); gl.disable(gl.BLEND); gl.disable(gl.CULL_FACE); gl.bindFramebuffer(gl.FRAMEBUFFER, bake.fb); bind(0, bake.box); gl.bindVertexArray(empty);
            while (n-- > 0 && bake.jobs.length) {
                var j = bake.jobs.shift(), flat = j[0], w = flat ? bake.fw : bake.nx, h = flat ? bake.fh : bake.nz;
                for (i = 0; i < 2; i++) { if (flat) { gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0 + i, gl.TEXTURE_2D, bake.f[i], 0); } else { gl.framebufferTextureLayer(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0 + i, bake.v[i], 0, j[1]); } }
                gl.drawBuffers([gl.COLOR_ATTACHMENT0, gl.COLOR_ATTACHMENT1]); gl.viewport(0, 0, w, h); if (flat) { gl.enable(gl.SCISSOR_TEST); gl.scissor(0, Math.floor(h * j[1] / 8), w, Math.ceil(h / 8) + 1); }
                set(p, { uBox: 0, uN: boxes.length, uFlat: flat, uPanes: panes.length, uCell: [W / w, 0, D / h], uRoom: [W, H, D], uLayer: (j[1] + .5) * H / bake.ny, uL: l, uPa: a, uPb: b }); gl.drawArrays(gl.TRIANGLES, 0, 3); gl.disable(gl.SCISSOR_TEST);
            }
            return true;
        }

        // ---- the city: blocks of houses either side of streets that run past the windows
        var STREET = -12;
        function town() {
            var up = s.up, r = seeded(s.city * 97 + up), cx = W / 2 + 23, A = [], dots = [], near = 0, i, j, a, b, k, night = NIGHT[s.hour] > 0;
            function box(x, z, w, d, h, y, what) { A.push(x, z, w, d, h, r() * 90, y, what); }
            box(0, -150, 1600, 1600, .01, -.01, -1);
            for (j = -1; j < 9; j++) { for (i = -7; i < 8; i++) {
                var bx = cx - 23 + i * 46, bz = STREET - 23 - j * 46; if (j === -1 && (i === 0 || bz > 60)) { continue; }
                for (a = 0; a < 2; a++) { for (b = 0; b < 2; b++) {
                    var x = bx - 8.6 + a * 17.2, z = bz - 8.6 + b * 17.2, d = Math.hypot(x - W / 2, z), w = 14 + r() * 3.2, e = 14 + r() * 3.2, mid = Math.exp(-Math.pow((x - W / 2 - 70) / 130, 2) - Math.pow((z + 230) / 120, 2)), h = 11 + Math.pow(r(), 2.4) * 34 + mid * (30 + r() * 120);
                    if (d < 90) { h = Math.min(h, Math.max(13 + r() * 9, up * .5 + r() * 12)); }
                    box(x, z, w, e, h, 0, 0); if (r() < .3 && h > 30) { box(x, z, w * .6, e * .6, 5 + r() * 12, h, 0); } if (r() < .55) { box(x + (r() - .5) * 6, z + (r() - .5) * 6, 2.4, 2.4, 2 + r() * 3, h, 2); }
                    if (h > 85) { dots.push(x, h + 9, z, 1.1, .9, .06, .03, 2); box(x, z, .5, .5, 9, h, 2); }
                    if (d < 60 && z < -14 && b === 1) { near = Math.max(near, h); }
                } }
            } }
            for (k = -9; k < 10; k++) { [-1, 1].forEach(function (q) { for (j = 0; j < 7; j++) { var lx = cx + 23 * k, lz = STREET - 46 * j + q * 5.6; if (Math.abs(lx - W / 2) > 190) { continue; } if (night && !s.out) { dots.push(lx, 5.9, lz, .9, 1, .62, .26, 1); } if (j === 0 && Math.abs(lx - W / 2) < 50) { box(lx, lz, .16, .16, 5.8, 0, 2); } } }); }
            for (k = 0; k < 9; k++) { [-1, 1].forEach(function (q) { for (j = 1; j < 9; j++) { var lz = STREET - 23 * j; if (night && !s.out) { dots.push(cx + (k - 4) * 46 + q * 5.6, 5.9, lz, .9, 1, .62, .26, 1); } } }); }
            for (k = 0; k < 40; k++) { j = Math.floor(r() * 5); var way = r() < .5 ? 1 : -1, v = way * (7 + r() * 6), px = r() * 300, pz = STREET - 46 * j + way * 2.3; [-.7, .7].forEach(function (o) { dots.push(px, .7, pz + o, v, way > 0 ? .8 : .9, way > 0 ? .74 : .08, way > 0 ? .58 : .04, 3); }); }
            for (k = 0; k < 26; k++) { way = r() < .5 ? 1 : -1; v = 8 + r() * 6; [-.7, .7].forEach(function (o) { dots.push(cx + (Math.floor(r() * 5) - 2) * 46 + way * 2.3 + o, .7, -r() * 280, v * way, way > 0 ? .9 : .8, way > 0 ? .08 : .74, way > 0 ? .04 : .58, 4); }); }
            var o = { n: A.length / 8, dots: dots.length / 8, street: [cx, STREET] };
            o.v = gl.createVertexArray(); gl.bindVertexArray(o.v); var V = [], F = [[[1, 0, 0], [0, 1]], [[-1, 0, 0], [0, 1]], [[0, 0, 1]], [[0, 0, -1]], [[0, 1, 0]]];
            F.forEach(function (f) { var n = f[0], u = n[1] ? [1, 0, 0] : [0, 1, 0], t = cross(u, n); [[-1, -1], [1, -1], [1, 1], [-1, -1], [1, 1], [-1, 1]].forEach(function (c) { var p = [0, 1, 2].map(function (q) { return (n[q] + t[q] * c[0] + u[q] * c[1]) / 2; }); V.push(p[0], p[1] + .5, p[2], n[0], n[1], n[2]); }); });
            o.b = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, o.b); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(V), gl.STATIC_DRAW); gl.enableVertexAttribArray(0); gl.vertexAttribPointer(0, 3, gl.FLOAT, false, 24, 0); gl.enableVertexAttribArray(1); gl.vertexAttribPointer(1, 3, gl.FLOAT, false, 24, 12);
            o.ib = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, o.ib); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(A), gl.STATIC_DRAW); [2, 3].forEach(function (l) { gl.enableVertexAttribArray(l); gl.vertexAttribPointer(l, 4, gl.FLOAT, false, 32, (l - 2) * 16); gl.vertexAttribDivisor(l, 1); });
            o.dv = gl.createVertexArray(); gl.bindVertexArray(o.dv); o.db = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, o.db); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(dots), gl.STATIC_DRAW); [0, 1].forEach(function (l) { gl.enableVertexAttribArray(l); gl.vertexAttribPointer(l, 4, gl.FLOAT, false, 32, l * 16); }); gl.bindVertexArray(null);
            o.key = s.city + ':' + s.up + ':' + s.hour + ':' + s.out + ':' + W; o.signs = [[W / 2 - 3, 6.1, STREET - 5.6, 0], [W * .5 + 14, up * .72 + 6, -64, 0]]; return o;
        }
        /** A car of the owner's own paint, a good deal like the ones in motors.php. */
        function carMesh(body, paint) {
            var b = Sh.Builder(1), K = '#141418', S = '#8C9298', low = /^(roadster|coupe|supercar|hypercar)$/.test(body), len = low ? 430 : 470, tall = { roadster: 92, coupe: 142, van: 196, pickup: 160, suv: 186, supercar: 118, hypercar: 118 }[body] || 156; b.dark(0, 0, len * 1.12, 230);
            b.p(paint, 0, 0, 30, len, 150, 46, 3, .5); b.p(paint, len * .29, 0, 52, len * .4, 104, 48, 3, .6); b.p(paint, -len * .3, 0, 50, len * .38, 118, 42, 3, .7); b.p(K, 0, 0, 22, len * .8, 130, 16, 0, .1);
            if (body !== 'roadster') {
                var cab = body === 'van' ? len * .58 : (body === 'pickup' ? len * .26 : (body === 'wagon' || body === 'suv' || body === 'estate' || body === 'hatch' || body === 'city' ? len * .54 : len * .4)), cx = body === 'pickup' ? 0 : (/van|wagon|suv|estate|hatch|city/.test(body) ? -len * .16 : -len * .07), g = tall - 88;
                b.p(paint, cx, 0, 66, cab + 26, 138, 24, 3, .5); b.p('#10161D', cx, 0, 84, cab - 4, 122, g - 4, 3, .22); b.p(paint, cx, 0, tall - 14, cab + 4, 128, 16, 3, .8);
                [-1, 1].forEach(function (z) { [-.5, -.02, .5].forEach(function (q) { b.x(paint, cx + q * (cab - 6), z * 60, 84, 8, 5, g, 3, 1); }); }); if (body === 'van') { b.p(paint, cx - cab * .14, 0, 80, cab * .74, 134, tall - 84, 3, .2); }
            } else { b.p('#10161D', len * .08, 0, 84, 6, 116, 30, 3, .4); b.p('#7A3B22', -len * .1, 0, 70, 70, 112, 24, 3, .5); }
            [-1, 1].forEach(function (z) { [-1, 1].forEach(function (x) { b.at(x * len * .31, z * 78, 34, z > 0 ? 0 : Math.PI, function () { b.disc(K, 34, 16, 0); b.disc(S, 20, 17.4, 4); }); b.p(paint, x * len * .31, z * 74, 40, 112, 40, 40, 3, .7); }); b.o('#FFE7B0', len * .47, z * 52, 74, 7, 11, 11, 6, 12); b.o('#C0201A', -len * .495, z * 58, 62, 4, 7, 7, 6, 9); b.x(S, 0, z * 86, 34, len * .4, 14, 4, 4, 1); }); b.p(S, len * .5, 0, 40, 14, 170, 14, 4, .6); b.p(S, -len * .5, 0, 40, 14, 170, 14, 4, .6); b.x(S, len * .487, 0, 54, 6, 60, 34, 4, 2); return single(b.mesh);
        }
        function signTexture(name, colour) {
            var c = document.createElement('canvas'), g; c.width = 1024; c.height = 192; g = c.getContext('2d'); g.fillStyle = '#08080A'; g.globalAlpha = .7; g.fillRect(6, 6, 1012, 180); g.globalAlpha = 1; g.textAlign = 'center'; g.textBaseline = 'middle'; var z = 128; do { g.font = '900 ' + z + 'px "Big Shoulders", "Big Shoulders Display", Impact, sans-serif'; z -= 6; } while (g.measureText(name).width > 900 && z > 30);
            g.lineJoin = 'round'; g.shadowColor = colour; g.shadowBlur = 34; g.strokeStyle = colour; g.lineWidth = 9; g.strokeText(name, 512, 100); g.strokeRect(24, 22, 976, 148); g.shadowBlur = 8; g.strokeStyle = '#FFF4E6'; g.lineWidth = 2.4; g.strokeText(name, 512, 100); g.lineWidth = 2; g.strokeRect(24, 22, 976, 148);
            var t = tex(gl.TEXTURE_2D); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, c); return t;
        }

        // ---- pictures of what the owner has done, and their face, drawn on a canvas from the pages' own SVG
        var STYLE = '<style>.a{fill:#E3B53A}.b{fill:#17334A}.c{fill:#A9C4D8}.d{fill:#181204}.e{fill:#7A3B22}.p{fill:#F1EDE2}.r{fill:#EF6A62}.l{fill:none;stroke:#181204;stroke-width:1.8}.g{fill:none;stroke:#E3B53A;stroke-width:4}.g2{fill:none;stroke:#E3B53A;stroke-width:1.5}.h{fill:none;stroke:#F1EDE2;stroke-width:2}.s{fill:none;stroke:#17334A;stroke-width:1.5}text{font:900 14px sans-serif;fill:#17334A;text-anchor:middle}.n{font-size:10px;fill:#E3B53A}</style>';
        function svgUrl(svg, style) { svg = svg.replace(/<svg /, '<svg ' + (/xmlns=/.test(svg) ? '' : 'xmlns="http://www.w3.org/2000/svg" ')); if (style) { svg = svg.replace(/>/, '>' + STYLE); } return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg); }
        function picture(src, done, no) { var i = new Image(); function then(f) { return function () { if (f && !dead && !gl.isContextLost()) { f(i); wake(); } }; } i.onload = then(done); i.onerror = then(no); i.src = src; }
        function shelf() {
            var c = document.createElement('canvas'), g, left = 0; c.width = 1024; c.height = 512; g = c.getContext('2d'); cardsOn = 0; function one() { if (--left === 0) { send(); } }
            function send() { if (!cards) { cards = tex(gl.TEXTURE_2D); } gl.bindTexture(gl.TEXTURE_2D, cards); gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL, true); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, c); gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL, false); cardsOn = 1; if (sky.u) { sky.u.uCardsOn = 1; } }
            [['trophies', 0, 1], ['relics', 8, 0], ['medals', 14, 0]].forEach(function (k) { (s.deeds[k[0]] || []).forEach(function (svg, i) { left++; picture(svgUrl(svg, k[2]), function (im) { var n = k[1] + i; g.drawImage(im, (n % 8) * 128 + 4, Math.floor(n / 8) * 128 + 4 + k[2] * 10, 120, 120); one(); }, one); }); });
        }
        function portrait() { var src = s.deeds.face || (s.deeds.faceSvg ? svgUrl(s.deeds.faceSvg) : ''); if (!src) { return; } picture(src, function (im) { var c = document.createElement('canvas'); c.width = c.height = 256; c.getContext('2d').drawImage(im, 0, 0, 256, 256); if (!face) { face = tex(gl.TEXTURE_2D); } gl.bindTexture(gl.TEXTURE_2D, face); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, c); }); }

        // ---- who is in: each stands on squares nobody has put anything on
        function company() {
            var cells = [], x, z, floor = s.things.filter(function (t) { return t[3] && (['floor', 'top'].indexOf(kind(t[1]).layer) >= 0 || kind(t[1]).layer === 'ceil' && kind(t[1]).solids.some(function (b) { return b[3] < 190; })); }).map(foot).concat([[0, s.fire[0], 1, s.fire[1]], [s.w - 1, s.d - 3, 1, 2]], s.posts.map(function (p) { return [p[0], p[1], 1, 1]; }));
            for (z = 0; z < s.d; z++) { for (x = 0; x < s.w; x++) { if (!floor.some(function (f) { return meet([x - .25, z - .25, 1.5, 1.5], f); })) { cells.push([x / 2 + .25, z / 2 + .25]); } } }
            if (!cells.length) { for (z = 1; z < s.d; z += 2) { cells.push([s.w / 4, z / 2]); } }
            var fire = [1.1, (s.fire[0] + s.fire[1] / 2) / 2], used = [], r = seeded(s.home + 5);
            people.forEach(function (p) { forget(p.mesh); }); people = (s.people || []).map(function (p, i) {
                var best = null; cells.forEach(function (c) { var gap = Math.min.apply(null, used.map(function (u) { return Math.hypot(u[0] - c[0], u[1] - c[1]); }).concat([9])); if (gap < .55) { return; } var v = p[3] === 'host' ? -Math.hypot(c[0] - fire[0] - .3, c[1] - fire[1] - .9) : Math.min(gap, 1.6) * 1.3 - Math.abs(c[0] - W * .5) / W * 2 - Math.abs(c[1] - D * .48) / D * 3 + r() * .7; if (best === null || v > best[0]) { best = [v, c]; } });
                var c = best ? best[1] : cells[i % cells.length]; used.push(c); var b = Sh.Builder((s.people.length > 5 ? .62 : .85) * detail, H * 100); b.dark(0, 4, 92, 84); window.MCCLoftPerson(b, p[2], p[3] === 'host');
                return { key: p[0], name: p[1], x: c[0], z: c[1], a: Math.atan2(W * .5 - c[0], D * (p[3] === 'host' ? .8 : .5) - c[1] + .4) + (r() - .5) * .7, seed: r() * 9, mesh: single(b.mesh) };
            });
            if (pet) { forget(pet.mesh); pet = null; } if (s.deeds.pet && window.MCCLoftPet) { var c = null; cells.forEach(function (q) { var d = Math.hypot(q[0] - fire[0] - .5, q[1] - fire[1]) + (used.some(function (u) { return Math.hypot(u[0] - q[0], u[1] - q[1]) < .6; }) ? 5 : 0); if (!c || d < c[0]) { c = [d, q]; } }); c = c ? c[1] : [1.4, fire[1]]; var b = Sh.Builder(detail); b.dark(0, 0, 70, 90); window.MCCLoftPet(b, s.deeds.pet[0]); pet = { key: 'pet', name: s.deeds.pet[1], x: c[0], z: c[1], a: 1.1, mesh: single(b.mesh) }; }
        }

        // ---- where it is seen from
        var cam = null, want = null, view = 'room', auto = 0, eye = [0, 0, 0], VP = ONE, street = false, fov = .62;
        /** Inside the room, back against the front of it: near enough that the walls go off the edges of the picture. */
        function home() { var a = canvas.width / Math.max(1, canvas.height), tall = a < 1.1; fov = tall ? .92 : .74; var d = tall ? D * .8 + W * .06 : D * .68 + W * .475 / Math.min(a, 1.9); return { yaw: tall ? .2 : .26, pitch: tall ? .21 : .23, d: Math.max(3.4, Math.min(d, 13)), x: W * (tall ? .5 : .46), y: Math.min(1.15, H * .4), z: D * .36 }; }
        function views(name) {
            var h = home(), fz = (s.fire[0] + s.fire[1] / 2) / 2, t; street = name === 'street';
            if (name === 'window') { var p = panes.filter(function (q) { return q[0][2] === -.1; })[0] || panes[0]; return { yaw: .16, pitch: .02, d: Math.min(D * .62, 3.6), x: p ? (p[0][0] + p[1][0]) / 2 : W / 2, y: 1.6, z: .3 }; }
            if (name === 'fire') { return { yaw: .86, pitch: .12, d: 3.5, x: .7, y: .92, z: fz }; }
            if (name === 'shelf') { t = ['trophyshelf', 'cabinet', 'medalboard'].map(function (k) { return s.things.filter(function (q) { return q[1] === k && q[3]; })[0]; }).filter(Boolean)[0]; if (t) { var f = foot(t), a = t[6]; return { yaw: a === 3 ? -1.2 : (a === 1 ? 1.2 : .12), pitch: .03, d: 2.7, x: (f[0] + f[2] / 2) / 2, y: 1.6, z: (f[1] + f[3] / 2) / 2 }; } }
            if (name === 'street') { return { yaw: -.4, pitch: .09, d: 13, x: W / 2 - 1.2, y: 3.3 - s.up, z: -14.5 }; }
            return h;
        }
        function clampCam(c) { c.pitch = Math.max(street ? .02 : -.03, Math.min(street ? .5 : 1.2, c.pitch)); c.yaw = Math.max(-1.35, Math.min(1.35, c.yaw)); c.d = Math.max(1.1, Math.min(street ? 16 : 19, c.d)); if (!street) { c.x = Math.max(.2, Math.min(W - .2, c.x)); c.z = Math.max(-.2, Math.min(D, c.z)); } }
        function camera() {
            var c = cam; eye = [c.x + c.d * Math.sin(c.yaw) * Math.cos(c.pitch), Math.max(street ? 1 - s.up : .25, c.y + c.d * Math.sin(c.pitch)), c.z + c.d * Math.cos(c.yaw) * Math.cos(c.pitch)];
            VP = mul(persp(fov, F.w / F.h, .12, 60), look(eye, [c.x, c.y, c.z]));
        }

        // ---- the pictures a picture is made of
        var F = { w: 0, h: 0 }, q = 1, empty = gl.createVertexArray(), sky = {}, flash = 0, nextFlash = 6;
        function size() {
            var b = canvas.getBoundingClientRect(), r = Math.min(window.devicePixelRatio || 1, opt.small ? 1.35 : 1.75) * q, w = Math.max(64, Math.round((b.width || 300) * r)), h = Math.max(64, Math.round((b.height || 200) * r)); if (F.w === w && F.h === h) { return; }
            ['ms', 'out', 'city', 'mirror', 'glass', 'b1', 'b2'].forEach(function (k) { drop(F[k]); }); canvas.width = w; canvas.height = h; F = { w: w, h: h };
            var n = Math.min(opt.small ? 2 : 4, gl.getParameter(gl.MAX_SAMPLES)); if (hdr) { var ok = gl.getInternalformatParameter(gl.RENDERBUFFER, gl.RGBA16F, gl.SAMPLES); n = ok && ok.length ? Math.min(n, ok[0]) : 0; }
            F.ms = multi(w, h, n); F.out = target(w, h); F.city = target(w >> 1, h >> 1, 1); gl.bindTexture(gl.TEXTURE_2D, F.city.t); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR); F.mirror = target(w >> 1, h >> 1, 1); F.glass = target(Math.max(32, w / 3 | 0), Math.max(32, h / 3 | 0), 1); F.b1 = target(Math.max(16, w >> 2), Math.max(16, h >> 2)); F.b2 = target(F.b1.w, F.b1.h);
        }
        function quad(p, vals, to) { gl.bindFramebuffer(gl.FRAMEBUFFER, to ? to.f : null); gl.viewport(0, 0, to ? to.w : F.w, to ? to.h : F.h); gl.disable(gl.DEPTH_TEST); gl.disable(gl.BLEND); gl.disable(gl.CULL_FACE); use(p, vals); gl.bindVertexArray(empty); gl.drawArrays(gl.TRIANGLES, 0, 3); R.stats.draws++; }
        function outside(to, t) {
            var c = cam, V = mul(persp(fov, F.w / F.h, .8, 1200), look(eye, [c.x, c.y, c.z])), flat = look(eye, [c.x, c.y, c.z]); flat[12] = flat[13] = flat[14] = 0;
            quad(progs.sky, { uInv: inverse(mul(persp(fov, F.w / F.h, .8, 1200), flat)), uTop: sky.top, uMid: sky.mid, uLow: sky.low, uOrb: sky.orb, uMoon: sky.moon, uCloud: sky.cloud, uT: t, uNight: sky.night, uClear: sky.clear, uFlash: flash, uRes: [to.w, to.h] }, to);
            gl.enable(gl.DEPTH_TEST); gl.depthMask(true); gl.clear(gl.DEPTH_BUFFER_BIT); gl.enable(gl.CULL_FACE); gl.frontFace(gl.CCW);
            use(progs.city, { uVP: V, uUp: s.up, uEye: eye, uFar: sky.far, uNear: sky.near, uLamp: sky.lamp, uLow: sky.low, uSkyM: sky.mid, uLit: s.sky[6] / 130, uNight: sky.night, uWet: sky.wet, uT: t, uOut: s.out ? 1 : 0, uFog: sky.fog, uFlash: flash, uStreet: city.street }); gl.disable(gl.CULL_FACE); gl.bindVertexArray(city.v); gl.drawArraysInstanced(gl.TRIANGLES, 0, 30, city.n); R.stats.draws++;
            if (car && (street || s.up < 45)) { gl.enable(gl.CULL_FACE); use(progs.main, { uVP: V, uM: place(W / 2 + .2, -s.up, STREET - 3.3, 0), uEye: eye, uPass: 4, uAmb: sky.mid.map(function (v) { return v * .25 + .006; }), uSky: sky.mid, uSkyLow: sky.low, uNight: sky.night, uLc: sky.night && !s.out ? [1, .62, .27, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0] : [.25, .25, .25, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0], uT: t, uRight: [1, 0, 0] }); idle(); gl.bindVertexArray(car.v); gl.drawElements(gl.TRIANGLES, car.solid, gl.UNSIGNED_INT, 0); gl.enable(gl.BLEND); gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA); gl.depthMask(false); gl.drawElements(gl.TRIANGLES, car.clear, gl.UNSIGNED_INT, car.solid * 4); gl.depthMask(true); R.stats.draws += 2; }
            gl.disable(gl.CULL_FACE); gl.enable(gl.BLEND); gl.depthMask(false);
            if (sign) { gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA); bind(0, sign); city.signs.forEach(function (at, i) { if (i && s.up < 45) { return; } use(progs.sign, { uVP: V, uAt: [at[0], at[1] - s.up, at[2], 0], uSize: i ? [22, 4.2] : [7.4, 1.4], uTex: 0, uT: t, uOn: s.deeds.club[2] && !s.out ? 1 : 0 }); gl.bindVertexArray(empty); gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4); R.stats.draws++; }); }
            gl.blendFunc(gl.ONE, gl.ONE); if (city.dots && sky.night) { use(progs.dots, { uVP: V, uUp: s.up, uT: t, uH: to.h * 1.5 }); gl.bindVertexArray(city.dv); gl.drawArrays(gl.POINTS, 0, city.dots); R.stats.draws++; }
            gl.depthMask(true); gl.disable(gl.BLEND);
        }
        /** Whether something tall would not stand between us and what we are looking at. It is left out of the picture if it would. */
        function clearOf(x, z) { var dx = cam.x - eye[0], dz = cam.z - eye[2], l = Math.hypot(dx, dz) || 1, a = ((x - eye[0]) * dx + (z - eye[2]) * dz) / l, b = Math.abs((x - eye[0]) * dz - (z - eye[2]) * dx) / l; return a < 0 || a > l * .74 || a > 1.2 && b > a * .42 + .35; }
        /** While one of the mirrors is being painted it cannot be read as well. */
        function idle() { [4, 5, 6].forEach(function (u) { bind(u, black); }); }
        function inside(t, pass, vp, flip, tint) {
            var base = { uVP: vp, uM: ONE, uEye: pass === 1 ? [eye[0], -eye[1], eye[2]] : (pass === 2 ? [eye[0], eye[1], -eye[2]] : eye), uPass: pass, uMain: VP, uT: t, uRight: [Math.cos(cam.yaw), 0, -Math.sin(cam.yaw)] };
            bind(0, bake.v[0], gl.TEXTURE_3D); bind(1, bake.v[1], gl.TEXTURE_3D); bind(2, bake.f[0]); bind(3, bake.f[1]); if (pass) { idle(); bind(4, F.city.t); } else { bind(4, F.city.t); bind(5, F.mirror.t); bind(6, F.glass.t); } bind(7, cards || black); bind(8, face || black);
            use(progs.main, base); set(progs.main, sky.u);
            var lc = [], lp = [], i; for (i = 0; i < 6; i++) { var l = lights[i], k = i ? 1 : sky.fire; lc.push(l ? l.c[0] * k : 0, l ? l.c[1] * k : 0, l ? l.c[2] * k : 0); lp.push(l ? l.x + (i ? 0 : sky.sway * .02) : 0, l ? l.y : 0, l ? l.z + (i ? 0 : sky.sway * .03) : 0); } set(progs.main, { uLc: lc, uLp: lp, uFlash: flash, uRes: [pass === 1 ? F.mirror.w : (pass === 2 ? F.glass.w : F.w), pass === 1 ? F.mirror.h : (pass === 2 ? F.glass.h : F.h)], uTint: [0, 0, 0] });
            gl.enable(gl.DEPTH_TEST); gl.enable(gl.CULL_FACE); gl.cullFace(gl.BACK); gl.frontFace(flip ? gl.CW : gl.CCW); gl.disable(gl.BLEND); gl.depthMask(true);
            var seen = { back: eye[2] > -.05, left: eye[0] > 0, right: eye[0] < W, ceil: eye[1] < H, 'in': true }, k2; for (k2 in tall) { seen[k2] = clearOf(tall[k2][0], tall[k2][1]); }
            function run(which) { for (k2 in ranges) { if (seen[k2] && ranges[k2][which][1]) { gl.drawElements(gl.TRIANGLES, ranges[k2][which][1], gl.UNSIGNED_INT, ranges[k2][which][0]); R.stats.draws++; } } }
            gl.bindVertexArray(world.v); run('i');
            var move = []; people.forEach(function (p) { if (!clearOf(p.x, p.z)) { return; } var w = s.party ? Math.sin(t * 2.1 + p.seed) : 0; move.push([p.mesh, place(p.x + w * .03, Math.abs(w) * .012, p.z, p.a + Math.sin(t * (s.party ? 1.05 : .31) + p.seed) * (s.party ? .16 : .05)), 0]); }); if (pet) { move.push([pet.mesh, place(pet.x, 0, pet.z, pet.a), 0]); }
            if (held) { move.push([held.mesh, held.m, held.bad ? [.16, .012, .008] : [.03, .02, .004]]); if (!pass) { var fr = outline(held); move.push([fr, held.f, held.bad ? [.7, .04, .02] : [.5, .3, .05]]); } }
            move.forEach(function (o) { set(progs.main, { uM: o[1], uTint: o[2] || [0, 0, 0] }); gl.bindVertexArray(o[0].v); if (o[0].solid) { gl.drawElements(gl.TRIANGLES, o[0].solid, gl.UNSIGNED_INT, 0); R.stats.draws++; } });
            gl.enable(gl.BLEND); gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA); gl.depthMask(false); set(progs.main, { uM: ONE, uTint: [0, 0, 0] }); gl.disable(gl.CULL_FACE); gl.bindVertexArray(world.v); run('g');
            move.forEach(function (o) { if (o[0].clear) { set(progs.main, { uM: o[1] }); gl.bindVertexArray(o[0].v); gl.drawElements(gl.TRIANGLES, o[0].clear, gl.UNSIGNED_INT, o[0].solid * 4); R.stats.draws++; } }); gl.depthMask(true); gl.disable(gl.BLEND); gl.frontFace(gl.CCW);
        }
        function outline(h) { var k = h.w + 'x' + h.d; if (!frameMesh[k]) { var b = Sh.Builder(1), w = h.w * 50, d = h.d * 50; [[0, -d / 2, w + 3, 3], [0, d / 2, w + 3, 3], [-w / 2, 0, 3, d], [w / 2, 0, 3, d]].forEach(function (e) { b.x('#241804', e[0], e[1], 1.4, e[2], e[3], 1, 6, 0); }); frameMesh[k] = single(b.mesh); } return frameMesh[k]; }

        function draw(t) {
            size(); camera(); R.stats.draws = 0;
            sky.fire = 1 + .17 * Math.sin(t * 9.1) * Math.sin(t * 5.3 + 1) + .1 * Math.sin(t * 17.7 + 2) + .05 * Math.sin(t * 31); sky.sway = Math.sin(t * 7.7) + Math.sin(t * 13.1);
            if (street) { outside({ f: F.ms.f, w: F.w, h: F.h }, t); }
            else {
                outside(F.city, t); gl.bindTexture(gl.TEXTURE_2D, F.city.t); gl.generateMipmap(gl.TEXTURE_2D);
                if (frames % 2 === 0 || !running) { gl.bindFramebuffer(gl.FRAMEBUFFER, F.glass.f); gl.viewport(0, 0, F.glass.w, F.glass.h); gl.clearColor(0, 0, 0, 1); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT); inside(t, 2, mul(VP, new Float32Array([1, 0, 0, 0, 0, 1, 0, 0, 0, 0, -1, 0, 0, 0, 0, 1])), true); }
                gl.bindFramebuffer(gl.FRAMEBUFFER, F.mirror.f); gl.viewport(0, 0, F.mirror.w, F.mirror.h); gl.clearColor(0, 0, 0, 1); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT); inside(t, 1, mul(VP, new Float32Array([1, 0, 0, 0, 0, -1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1])), true);
                gl.bindFramebuffer(gl.FRAMEBUFFER, F.ms.f); gl.viewport(0, 0, F.w, F.h); gl.clearColor(.0035, .003, .0045, 1); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT); inside(t, 0, VP, false);
            }
            gl.bindFramebuffer(gl.READ_FRAMEBUFFER, F.ms.f); gl.bindFramebuffer(gl.DRAW_FRAMEBUFFER, F.out.f); gl.blitFramebuffer(0, 0, F.w, F.h, 0, 0, F.w, F.h, gl.COLOR_BUFFER_BIT, gl.NEAREST);
            bind(0, F.out.t); bind(1, black); quad(progs.post, { uTex: 0, uB: 1, uStep: 0, uPx: [1 / F.b1.w, 1 / F.b1.h], uEnc: enc }, F.b1); bind(0, F.b1.t); quad(progs.post, { uStep: 1 }, F.b2); bind(0, F.b2.t); quad(progs.post, { uStep: 2 }, F.b1); bind(0, F.out.t); bind(1, F.b1.t); quad(progs.post, { uStep: 3, uPx: [1 / F.w, 1 / F.h], uSeed: running ? t : 1 }, null);
        }

        // ---- time
        var running = false, still = !!opt.still, frames = 0, last = 0, busyUntil = 0, handle = 0, seen = true, slowN = 0, quickN = 0, began = 0, ready = false, spent = 0;
        function wake() { if (dead || !s) { return; } if (!handle) { handle = requestAnimationFrame(step); } }
        function step(now) {
            handle = 0; if (dead || gl.isContextLost() || !seen || !s) { running = false; return; }
            var moving = false; if (!began) { began = now; } var t = (now - began) / 1000 + 20;
            if (cam && want) { ['yaw', 'pitch', 'd', 'x', 'y', 'z'].forEach(function (k) { var e = want[k] - cam[k]; if (Math.abs(e) > .0008) { cam[k] += still || !running ? e : e * Math.min(1, (now - last) / 1000 * 7); moving = true; } }); }
            // when nobody is touching it thirty pictures a second are plenty
            if (!still && running && !moving && !held && now > busyUntil && now - last < 30) { handle = requestAnimationFrame(step); return; }
            var gap = now - last; last = now; running = !still;
            if (sky.storm && !still) { if (t > nextFlash) { nextFlash = t + 7 + Math.random() * 16; flash = 1; } flash *= .84; if (flash > .3 && Math.random() < .2) { flash = Math.min(1, flash + .35); } if (flash < .01) { flash = 0; } }
            // the first shadows a few at a time, with nothing drawn until they are done: all of them in one go is what gets a page stopped on a weak machine
            if (!ready && bake.jobs.length) { shade(2); gl.flush(); handle = requestAnimationFrame(step); return; }
            var baking = shade(3); var a = performance.now(); draw(still ? 26.2 : t); spent = spent * .9 + (performance.now() - a) * .1; frames++; R.stats.ms = spent;
            if (!ready) { ready = true; if (R.onready) { R.onready(); } } if (R.onframe) { R.onframe(); }
            // too slow for this machine: fewer dots, then fewer still, and in the end a picture that only changes when it is touched
            if (!still && frames > 6 && gap < 1500) { if (gap > 46) { slowN++; quickN = 0; } else { quickN++; slowN = Math.max(0, slowN - .5); } if (slowN > 9) { slowN = 0; if (q > .45) { q = Math.max(.42, q * .8); } else if (gap > 260) { still = true; R.stats.stopped = true; } } if (quickN > 400 && q < 1 && spent < 6) { quickN = 0; q = Math.min(1, q * 1.12); } }
            if (!still || moving || baking || bake.jobs.length || held && held.fresh) { if (held) { held.fresh = false; } handle = requestAnimationFrame(step); } else { running = false; }
        }

        R.stats = { draws: 0, triangles: 0, ms: 0, size: function () { return [F.w, F.h, q]; } };
        R.touch = function () { busyUntil = performance.now() + 2500; wake(); };
        /** Give it a home, or the same one after something has changed. */
        R.set = function (scene, keep) {
            var other = !s || s.shape !== scene.shape || s.home !== scene.home || s.city !== scene.city, deeds = !s || JSON.stringify(s.deeds) !== JSON.stringify(scene.deeds), folk = !s || other || JSON.stringify(s.people) !== JSON.stringify(scene.people); s = scene; W = s.w / 2; D = s.d / 2; H = s.h / 100; if (deeds) { meshes = {}; }
            var night = NIGHT[s.hour], c = s.sky, wet = { rain: 1, storm: 1, snow: .5, fog: .4 }[s.weather] || .3; detail = (opt.detail || 1) * (s.things.length > 90 ? .7 : (s.things.length > 60 ? .85 : 1));
            var lum = night > .5 ? [.9, 1, 1.25] : (night > 0 ? [.9, .95, 1.1] : [.42, .45, .5]); function col(i, k) { var h = hex(c[i], k), l = h[0] * .3 + h[1] * .5 + h[2] * .2, m = night > .5 && !s.out ? .6 : 0; return h.map(function (v, j) { return (v * (1 - m) + l * [.5, .92, 1.75][j] * m) * lum[j]; }); }
            sky = { night: night > 0 ? 1 : 0, top: col(0, night ? .9 : 1), mid: col(1, 1), low: col(2, night ? .8 : 1), far: col(3, 1), near: col(4, 1), lamp: hex(c[5], 1.1), orb: hex(c[7]), moon: s.hour === 'dawn' || s.hour === 'dusk' ? [.62, .1, -1] : [.45, .5, -1], cloud: { clear: .15, cloud: .62, rain: .95, storm: 1, snow: .9, fog: .8, heat: .1 }[s.weather] || .3, clear: { clear: 1, heat: .8, cloud: .4 }[s.weather] || .06, wet: wet, fog: { fog: .02, snow: .007, rain: .0052, storm: .006 }[s.weather] || .0028, storm: s.weather === 'storm', fire: 1, sway: 0 };
            var day = 1 - night, k = night > .5 ? 1.5 : 1, lift2 = night > .5 ? .05 : .5, day2 = new Date(), wallC = { sprig: '#8A8268', cream: '#B4A486', white: '#C4BEB0', stripe: '#46706A', oxblood: '#8A3236', bottle: '#356556', brick: '#9A5C44', panel: '#7A4E30', ink: '#2A2D40', fans: '#3A3020' }[s.wall] || '#8A8268';
            sky.u = { uV0: 0, uV1: 1, uF0: 2, uF1: 3, uCity: 4, uMirror: 5, uGlass: 6, uCards: 7, uFace: 8, uRoom: [W, H, D], uAmb: [.028 + day * .055, .0225 + day * .054, .0195 + day * .056].map(function (v) { return v * (s.out ? .5 : 1); }), uSky: sky.mid.map(function (v, i) { return (v * 1.4 + sky.low[i] * .7 + lift2 * [.09, .12, .2][i]) * (night > .5 ? 1.7 : 6.4) * k * .8; }), uSkyLow: sky.low.map(function (v) { return v + .08; }), uWallC: hex(wallC), uFloorC: [1, 1, 1], uWall: ['sprig', 'cream', 'white', 'stripe', 'oxblood', 'bottle', 'brick', 'panel', 'ink', 'fans'].indexOf(s.wall), uFloor: ['boards', 'planks', 'parquet', 'check', 'lacquer', 'marble'].indexOf(s.floor), uNight: sky.night, uRain: { rain: 1, storm: 1.25, snow: .25, fog: .3 }[s.weather] || 0, uSnow: s.weather === 'snow' ? 1 : 0, uClock: day2.getHours() % 12 + day2.getMinutes() / 60, uGloss: { boards: .34, planks: .24, parquet: .62, check: .72, lacquer: 1, marble: .8 }[s.floor] || .4, uFade: 1, uParty: s.party ? 1 : 0, uFlood: 0, uWarm: night > .4 ? 1 : .8, uCardsOn: cardsOn };
            var pa = [], pb = [];
            if (!progs.main) { progs = { bake: program(G.bakeV, G.bakeF), main: program(G.mainV, G.mainF), city: program(G.cityV, G.cityF), sky: program(G.bakeV, G.skyF), dots: program(G.dotV, G.dotF), sign: program(G.signV, G.signF), post: program(G.bakeV, G.postF) }; use(progs.main, { uV0: 0, uV1: 1, uF0: 2, uF1: 3, uCity: 4, uMirror: 5, uGlass: 6, uCards: 7, uFace: 8 }); }
            if (!black) { black = tex(gl.TEXTURE_2D); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, 1, 1, 0, gl.RGBA, gl.UNSIGNED_BYTE, new Uint8Array([0, 0, 0, 255])); }
            if (held && !keep) { held = null; } build(); panes.forEach(function (p) { pa = pa.concat(p[0]); pb = pb.concat(p[1]); }); while (pa.length < 24) { pa.push(0); pb.push(0); } sky.u.uPa = pa; sky.u.uPb = pb; sky.u.uPanes = panes.length;
            if (!city || city.key !== s.city + ':' + s.up + ':' + s.hour + ':' + s.out + ':' + W) { city = town(); }
            if (deeds) { shelf(); portrait(); if (sign) { gl.deleteTexture(sign); sign = null; } if (s.deeds.club) { sign = signTexture(s.deeds.club[0], s.deeds.club[1]); } forget(car); car = s.deeds.car ? carMesh(s.deeds.car[1], s.deeds.car[2]) : null; }
            if (folk || !keep) { company(); }
            size(); if (other || !cam) { ready = false; view = 'room'; street = false; want = home(); cam = Object.assign({}, want); } R.touch();
        };
        Object.defineProperty(R, 'view', { get: function () { return view; } });
        R.go = function (name) { var was = street; view = name; want = views(name); if (still || was !== street) { cam = Object.assign({}, want); } R.touch(); };
        R.orbit = function (x, y) { want.yaw -= x; want.pitch += y; clampCam(want); R.touch(); };
        R.zoom = function (k) { want.d *= k; clampCam(want); R.touch(); };
        R.pan = function (x, z) { want.x += x; want.z += z; clampCam(want); R.touch(); };
        R.resize = function () { if (s && view === 'room') { var h = home(); want.d = h.d; want.y = h.y; } R.touch(); };
        R.show = function (on) { seen = on; if (on) { last = 0; wake(); } };
        R.still = function (on) { still = on; wake(); };
        function ray(px, py) { var b = canvas.getBoundingClientRect(), n = [(px - b.left) / b.width * 2 - 1, 1 - (py - b.top) / b.height * 2], I = inverse(VP); function un(z) { var v = [0, 1, 2, 3].map(function (r) { return I[r] * n[0] + I[4 + r] * n[1] + I[8 + r] * z + I[12 + r]; }); return [v[0] / v[3], v[1] / v[3], v[2] / v[3]]; } var a = un(-1), z = un(1); return { o: a, d: norm([z[0] - a[0], z[1] - a[1], z[2] - a[2]]) }; }
        /** Where a thing is on the glass of the screen, or null when it is behind us. */
        R.point = function (x, y, z) { var c = [0, 1, 3].map(function (r) { return VP[r] * x + VP[4 + r] * y + VP[8 + r] * z + VP[12 + r]; }), b = canvas; return c[2] < .1 ? null : [(c[0] / c[2] * .5 + .5) * b.clientWidth, (.5 - c[1] / c[2] * .5) * b.clientHeight, c[2]]; };
        /** The thing under a finger: its number, or 0. */
        R.pick = function (px, py) {
            var r = ray(px, py), best = 0, far = 1e9; if (street) { return 0; }
            s.things.forEach(function (t) { if (!t[3]) { return; } var f = foot(t), x = (f[0] + f[2] / 2) / 2, z = (f[1] + f[3] / 2) / 2, up = lift(t), l = kind(t[1]).layer; if (l === 'wall' || l === 'glass') { if (t[6] === 3 && eye[0] > W || t[6] === 1 && eye[0] < 0) { return; } } kind(t[1]).solids.forEach(function (b) { var q = turnBox(b, t[6], x, z, up), lo = 0, hi = 1e9; for (var i = 0; i < 3; i++) { var a = (q[i] - .02 - r.o[i]) / r.d[i], e = (q[i + 3] + .02 - r.o[i]) / r.d[i]; lo = Math.max(lo, Math.min(a, e)); hi = Math.min(hi, Math.max(a, e)); } if (lo < hi && lo + (l === 'rug' ? .3 : 0) < far) { far = lo; best = t[0]; } }); }); return best;
        };
        /** The square a finger points at, for a thing of a layer: [x, y, turn or -1], in squares. */
        R.aim = function (px, py, layer, y) {
            var r = ray(px, py), k, p; if (layer === 'wall' || layer === 'glass') { var best = null; [[2, 0, 0], [0, 0, 1], [0, W, 3]].forEach(function (w) { var t = (w[1] - r.o[w[0]]) / r.d[w[0]]; if (t < 0) { return; } var q = [r.o[0] + r.d[0] * t, r.o[1] + r.d[1] * t, r.o[2] + r.d[2] * t]; if (q[1] < -.6 || q[1] > H + .6 || q[0] < -.3 || q[0] > W + .3 || q[2] < -.3 || q[2] > D + .3 || w[2] === 3 && eye[0] > W || w[2] === 1 && eye[0] < 0) { return; } if (!best || t < best[0]) { best = [t, q[0] * 2, q[2] * 2, w[2]]; } }); return best ? best.slice(1) : null; }
            k = ((y || 0) - r.o[1]) / r.d[1]; if (k < 0) { return null; } p = [r.o[0] + r.d[0] * k, r.o[2] + r.d[2] * k]; return [p[0] * 2, p[1] * 2, -1];
        };
        /** Lift a thing out of the room to be moved about: {id, x, y, turn, bad}. null puts it back. */
        R.hold = function (h) {
            if (!h) { if (held) { held = null; build(); R.touch(); } return; } var t = thing(h.id), k = kind(t[1]), fresh = !held || held.id !== h.id, m = fresh ? null : held.mesh; held = { id: h.id, bad: h.bad, mesh: m, fresh: true }; if (fresh) { build(); held.mesh = single(model(t[1], t[2])); }
            var now = [t[0], t[1], t[2], 1, h.x, h.y, h.turn], f = foot(now), up = lift(now); held.w = f[2]; held.d = f[3]; held.m = place((f[0] + f[2] / 2) / 2, up + (k.layer === 'ceil' || k.layer === 'wall' || k.layer === 'glass' ? 0 : .02), (f[1] + f[3] / 2) / 2, h.turn * Math.PI / 2); held.f = place((f[0] + f[2] / 2) / 2, up, (f[1] + f[3] / 2) / 2, 0); R.touch();
        };
        R.people = function () { return people.concat(pet ? [pet] : []).filter(function (p) { return clearOf(p.x, p.z); }).map(function (p) { return { key: p.key, name: p.name, at: R.point(p.x, p.key === 'pet' ? .7 : 1.9, p.z) }; }); };
        /** A picture of one piece on its own, for the furniture book. Gives back a canvas. */
        R.piece = function (k, col, of, px) {
            var b = Sh.Builder(.9, 300, { trophy: 0, relic: 0, medal: 0 }), t, o; if (!T[k] || dead) { return null; } T[k](b, of.cols[col] || of.cols[0]); var m = b.mesh, lo = [9, 9, 9], hi = [-9, -9, -9], i, j; for (i = 0; i < m.n; i++) { if (m.u[i * 32 + 19] === 14) { continue; } for (j = 0; j < 3; j++) { lo[j] = Math.min(lo[j], m.f[i * 8 + j]); hi[j] = Math.max(hi[j], m.f[i * 8 + j]); } }
            if (of.layer === 'ceil') { hi[1] = Math.min(hi[1], lo[1] + 1); } var c = [0, 1, 2].map(function (j) { return (lo[j] + hi[j]) / 2; }), r = Math.hypot(hi[0] - lo[0], hi[1] - lo[1], hi[2] - lo[2]) / 2, wall = of.layer === 'wall' || of.layer === 'glass', dir = norm(of.layer === 'rug' ? [.35, .9, .8] : (wall ? [.4, .12, 1] : [.62, .5, 1])), e = [0, 1, 2].map(function (j) { return c[j] + dir[j] * r * 4.1; });
            o = single(m); var fb = multi(px, px, 4 > gl.getParameter(gl.MAX_SAMPLES) ? 0 : 4), out = target(px, px, 0, [gl.RGBA8, gl.RGBA, gl.UNSIGNED_BYTE]);
            if (hdr) { gl.bindRenderbuffer(gl.RENDERBUFFER, fb.c); gl.renderbufferStorageMultisample(gl.RENDERBUFFER, Math.min(4, gl.getParameter(gl.MAX_SAMPLES)), gl.RGBA8, px, px); }
            gl.bindFramebuffer(gl.FRAMEBUFFER, fb.f); gl.viewport(0, 0, px, px); gl.clearColor(0, 0, 0, 0); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT); gl.enable(gl.DEPTH_TEST); gl.enable(gl.CULL_FACE); gl.disable(gl.BLEND); gl.depthMask(true); idle();
            use(progs.main, { uVP: mul(persp(.5, 1, r, r * 9), look(e, c)), uM: ONE, uEye: e, uPass: 3, uT: 3, uRight: norm([dir[2], 0, -dir[0]]), uClock: 10.15, uTint: [0, 0, 0] }); gl.bindVertexArray(o.v); gl.drawElements(gl.TRIANGLES, o.solid, gl.UNSIGNED_INT, 0); if (o.clear) { gl.enable(gl.BLEND); gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA); gl.depthMask(false); gl.disable(gl.CULL_FACE); gl.drawElements(gl.TRIANGLES, o.clear, gl.UNSIGNED_INT, o.solid * 4); gl.depthMask(true); gl.disable(gl.BLEND); }
            gl.bindFramebuffer(gl.READ_FRAMEBUFFER, fb.f); gl.bindFramebuffer(gl.DRAW_FRAMEBUFFER, out.f); gl.blitFramebuffer(0, 0, px, px, 0, 0, px, px, gl.COLOR_BUFFER_BIT, gl.NEAREST); gl.bindFramebuffer(gl.FRAMEBUFFER, out.f); var d = new Uint8Array(px * px * 4); gl.readPixels(0, 0, px, px, gl.RGBA, gl.UNSIGNED_BYTE, d);
            forget(o); drop(fb); drop(out); t = document.createElement('canvas'); t.width = t.height = px; var g = t.getContext('2d'), im = g.createImageData(px, px); for (i = 0; i < px; i++) { im.data.set(d.subarray((px - 1 - i) * px * 4, (px - i) * px * 4), i * px * 4); } for (i = 0; i < im.data.length; i += 4) { var al = im.data[i + 3]; if (al && al < 255) { for (j = 0; j < 3; j++) { im.data[i + j] = Math.min(255, im.data[i + j] * 255 / al); } } } g.putImageData(im, 0, 0); wake(); return t;
        };
        R.end = function () { if (dead) { return; } dead = true; if (handle) { cancelAnimationFrame(handle); } var x = gl.getExtension('WEBGL_lose_context'); if (x) { x.loseContext(); } };
        canvas.addEventListener('webglcontextlost', function (e) { e.preventDefault(); if (handle) { cancelAnimationFrame(handle); handle = 0; } if (!dead) { dead = true; if (R.onlost) { R.onlost(); } } });
        return R;
    }
    window.MCCLoft = { make: make };
})();
