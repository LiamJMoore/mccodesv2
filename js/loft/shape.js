/* LMCodes: turns the models of js/loft/things.js, and the bare rooms, into triangles for js/loft/room.js. A corner is 32 bytes: place (3 floats),
   direction and pattern (4 signed bytes), colour and stuff (4 bytes), and three floats the stuff uses as it likes. Centimetres here, metres there. */
(function () {
    'use strict';
    var FLOATS = 8;
    function Mesh() { this.f = new Float32Array(1 << 14); this.b = new Int8Array(this.f.buffer); this.u = new Uint8Array(this.f.buffer); this.n = 0; this.i = []; this.g = []; this.lights = []; }
    Mesh.prototype.room = function () { if ((this.n + 1) * FLOATS > this.f.length) { var f = new Float32Array(this.f.length * 2); f.set(this.f); this.f = f; this.b = new Int8Array(f.buffer); this.u = new Uint8Array(f.buffer); } };
    /** Put another mesh in this one, turned by quarters and moved (metres). */
    Mesh.prototype.add = function (m, turn, x, y, z) {
        var base = this.n, c = [1, 0, -1, 0][turn], s = [0, 1, 0, -1][turn], k, o, p;
        while ((this.n + m.n) * FLOATS > this.f.length) { var f = new Float32Array(this.f.length * 2); f.set(this.f); this.f = f; this.b = new Int8Array(f.buffer); this.u = new Uint8Array(f.buffer); }
        this.f.set(m.f.subarray(0, m.n * FLOATS), base * FLOATS);
        for (k = 0; k < m.n; k++) {
            o = (base + k) * FLOATS; p = m.f[k * FLOATS]; var q = m.f[k * FLOATS + 2], nx = m.b[k * 32 + 12], nz = m.b[k * 32 + 14];
            this.f[o] = p * c + q * s + x; this.f[o + 1] += y; this.f[o + 2] = -p * s + q * c + z;
            this.b[o * 4 + 12] = nx * c + nz * s; this.b[o * 4 + 14] = -nx * s + nz * c;
        }
        for (k = 0; k < m.i.length; k++) { this.i.push(m.i[k] + base); }
        for (k = 0; k < m.g.length; k++) { this.g.push(m.g[k] + base); }
        this.n += m.n;
    };

    /** detail 1 is full, less is rougher. ceil is the height of the room; have says how many trophies, relics and medals there are. */
    function Builder(detail, ceil, have) {
        var m = new Mesh(), T = [{ x: 0, y: 0, z: 0, c: 1, s: 0, k: 1 }], col = [255, 255, 255], stuff = 0, pat = 0, seed = 0, self = { mesh: m, ceil: ceil || 300 };
        function set(c, st, p) { col = [parseInt(c.substr(1, 2), 16), parseInt(c.substr(3, 2), 16), parseInt(c.substr(5, 2), 16)]; stuff = st || 0; pat = p || 0; seed = (seed * 7 + 13) % 97; }
        function v(x, y, z, nx, ny, nz, a, b, c) {
            var t = T[T.length - 1], o = m.n * FLOATS, l = Math.hypot(nx, ny, nz) || 1; m.room();
            m.f[o] = ((x * t.c + z * t.s) * t.k + t.x) / 100; m.f[o + 1] = (y * t.k + t.y) / 100; m.f[o + 2] = ((-x * t.s + z * t.c) * t.k + t.z) / 100;
            m.b[o * 4 + 12] = Math.round((nx * t.c + nz * t.s) / l * 127); m.b[o * 4 + 13] = Math.round(ny / l * 127); m.b[o * 4 + 14] = Math.round((-nx * t.s + nz * t.c) / l * 127); m.b[o * 4 + 15] = pat;
            m.u[o * 4 + 16] = col[0]; m.u[o * 4 + 17] = col[1]; m.u[o * 4 + 18] = col[2]; m.u[o * 4 + 19] = stuff;
            m.f[o + 5] = a || 0; m.f[o + 6] = b || 0; m.f[o + 7] = c === undefined ? seed : c;
            return m.n++;
        }
        /** Three corners, whichever way round they come: the side their directions point to is the front. */
        function tri(a, b, c) {
            var f = m.f, A = a * FLOATS, B = b * FLOATS, C = c * FLOATS, ux = f[B] - f[A], uy = f[B + 1] - f[A + 1], uz = f[B + 2] - f[A + 2], wx = f[C] - f[A], wy = f[C + 1] - f[A + 1], wz = f[C + 2] - f[A + 2];
            var nx = uy * wz - uz * wy, ny = uz * wx - ux * wz, nz = ux * wy - uy * wx;
            if (nx * nx + ny * ny + nz * nz < 1e-14) { return; }
            var s = 0; [a, b, c].forEach(function (i) { s += nx * m.b[i * 32 + 12] + ny * m.b[i * 32 + 13] + nz * m.b[i * 32 + 14]; });
            (stuff === 5 || stuff === 14 || stuff === 23 || stuff === 25 ? m.g : m.i).push(a, s < 0 ? c : b, s < 0 ? b : c);
        }
        function four(a, b, c, d) { tri(a, b, c); tri(a, c, d); }
        function grid(nu, nv, f) { var i, j, base = m.n; for (j = 0; j <= nv; j++) { for (i = 0; i <= nu; i++) { v.apply(null, f(i / nu, j / nv)); } } for (j = 0; j < nv; j++) { for (i = 0; i < nu; i++) { var a = base + j * (nu + 1) + i; four(a, a + 1, a + nu + 2, a + nu + 1); } } }
        function sides(n) { return Math.max(4, Math.round((n || 14) * detail)); }
        function block(x, y, z, w, h, d, r) {
            var H = [w / 2, h / 2, d / 2], C = [x, y + h / 2, z], id = {}, long = w >= h && w >= d ? 0 : (h >= d ? 1 : 2), a, s, p, q;
            r = Math.min(r, Math.min(w, h, d) * .45);
            for (a = 0; a < 3; a++) { for (s = -1; s < 2; s += 2) { for (p = -1; p < 2; p += 2) { for (q = -1; q < 2; q += 2) {
                var P = [0, 0, 0], N = [0, 0, 0], b = (a + 1) % 3, c = (a + 2) % 3; P[a] = s * H[a]; P[b] = p * (H[b] - r); P[c] = q * (H[c] - r); N[a] = s;
                id[[a, s, p, q]] = v(P[0] + C[0], P[1] + C[1], P[2] + C[2], N[0], N[1], N[2], (P[long] + C[long]) / 100, (P[(long + 1) % 3] + P[(long + 2) % 3] + (a === long ? 9 : 0)) / 100);
            } } } }
            for (a = 0; a < 3; a++) { for (s = -1; s < 2; s += 2) { four(id[[a, s, -1, -1]], id[[a, s, 1, -1]], id[[a, s, 1, 1]], id[[a, s, -1, 1]]); } }
            if (r < .01) { return; }
            // the edge between face a and face a+1, and the corners
            for (a = 0; a < 3; a++) { b = (a + 1) % 3; for (s = -1; s < 2; s += 2) { for (p = -1; p < 2; p += 2) { four(id[[a, s, p, -1]], id[[a, s, p, 1]], id[[b, p, 1, s]], id[[b, p, -1, s]]); } } }
            for (s = -1; s < 2; s += 2) { for (p = -1; p < 2; p += 2) { for (q = -1; q < 2; q += 2) { tri(id[[0, s, p, q]], id[[1, p, q, s]], id[[2, q, s, p]]); } } }
        }
        function flat() { return stuff === 11 || stuff === 9 || stuff === 8 || stuff === 6; }
        self.x = function (c, x, z, y, w, d, h, st, r) { set(c, st); block(x, y, z, w, h, d, r === undefined ? (Math.min(w, d, h) > 8 ? 1.2 : 0) : r); };
        self.l = function (c, x, z, y, prof, st, n, p, squash) {
            set(c, st, p); n = sides(n); squash = squash || 1; var k = prof.length / 2, top = prof[prof.length - 1] || 1, i, j;
            for (j = 0; j < k - 1; j++) {
                var r0 = prof[j * 2], y0 = prof[j * 2 + 1], r1 = prof[j * 2 + 2], y1 = prof[j * 2 + 3], ny = r0 - r1, nr = y1 - y0, base = m.n;
                // soft where the shape bends gently, sharp where it turns a corner
                var N = [0, 1].map(function (e) { var q = e ? j + 1 : j - 1; if (q < 0 || q >= k - 1) { return [nr, ny]; } var a = prof[q * 2] - prof[q * 2 + 2], b = prof[q * 2 + 3] - prof[q * 2 + 1], l1 = Math.hypot(a, b) || 1, l2 = Math.hypot(nr, ny) || 1; return (a * ny + b * nr) / l1 / l2 > .55 ? [b / l1 + nr / l2, a / l1 + ny / l2] : [nr, ny]; });
                for (i = 0; i <= n; i++) { var A = i / n * 6.2831853, ca = Math.cos(A), sa = Math.sin(A); [[r0, y0, N[0]], [r1, y1, N[1]]].forEach(function (e) { v(x + ca * e[0], y + e[1], z + sa * e[0] * squash, ca * e[2][0], e[2][1], sa * e[2][0] / squash, flat() ? i / n : e[1] / 100, flat() ? e[1] / top : i / n * r0 * .06); }); }
                for (i = 0; i < n; i++) { four(base + i * 2, base + i * 2 + 1, base + i * 2 + 3, base + i * 2 + 2); }
            }
        };
        self.c = function (c, x, z, y, r, h, st, r2, n) { r2 = r2 === undefined ? r : r2; if (stuff !== 15 && st !== 15) { self.l(c, x, z, y, [0, 0, r, 0, r2, h, 0, h], st, n || 12); return; } set(c, 15); n = sides(n); var b = v(x, y + h, z, 0, 1, 0, 0, 0); for (var i = 0; i <= n; i++) { var a = i / n * 6.2831853; v(x + Math.cos(a) * r, y + h, z + Math.sin(a) * r, 0, 1, 0, Math.cos(a), Math.sin(a)); if (i) { tri(b, b + i, b + i + 1); } } };
        self.o = function (c, x, z, y, rx, ry, rz, st, n, p, rough) {
            set(c, st, p); n = sides(n); var h = Math.max(3, Math.round(n * .6));
            grid(n, h, function (a, b) { var A = a * 6.2831853, B = (b - .5) * 3.14159265, C = Math.cos(B), k = rough ? 1 + .13 * Math.sin(Math.cos(A) * 9 + B * 7) * C : 1; return [x + Math.cos(A) * C * rx * k, y + Math.sin(B) * ry * k, z + Math.sin(A) * C * rz * k, Math.cos(A) * C / rx, Math.sin(B) / ry, Math.sin(A) * C / rz, a, b]; });
        };
        self.p = function (c, x, z, y, w, d, h, st, e) {
            set(c, st); e = e === undefined ? .4 : e; var big = Math.max(w, d, h), n = sides(big > 60 ? 16 : (big > 14 ? 12 : 8)), t = Math.max(4, Math.round(n * .55));
            function pw(a, k) { return (a < 0 ? -1 : 1) * Math.pow(Math.abs(a), k); }
            // the corners of the square are where the angle runs fastest, so the steps are bunched there
            grid(n, t, function (a, b) { var A = a * 6.2831853, B = (b - .5) * 3.14159265; A += Math.sin(A * 4) * -.17 * (1 - e); B += Math.sin(B * 4) * -.17 * (1 - e); var ca = Math.cos(A), sa = Math.sin(A), cb = Math.max(0, Math.cos(B)), sb = Math.sin(B), k = 2 - e;
                return [x + pw(ca, e) * pw(cb, e) * w / 2, y + h / 2 + pw(sb, e) * h / 2, z + pw(sa, e) * pw(cb, e) * d / 2, pw(ca, k) * pw(cb, k) / w, pw(sb, k) / h, pw(sa, k) * pw(cb, k) / d, (pw(ca, e) * w + pw(sa, e) * d) / 200, pw(sb, e) * h / 200]; });
        };
        self.t = function (c, pts, r, st, n, p, end) {
            set(c, st, p); n = Math.max(3, Math.round((n || 7) * detail)); end = end || 1;
            // rounded through the points
            var P = [], i, k = pts.length, steps = k > 2 && k < 12 ? 3 : 1;
            function at(j) { return pts[Math.max(0, Math.min(k - 1, j))]; }
            for (i = 0; i < k - 1; i++) { for (var s = 0; s < steps; s++) { var u = s / steps, a = at(i - 1), b = at(i), d = at(i + 1), e = at(i + 2); P.push([0, 1, 2].map(function (x) { return steps === 1 ? b[x] : .5 * (2 * b[x] + (d[x] - a[x]) * u + (2 * a[x] - 5 * b[x] + 4 * d[x] - e[x]) * u * u + (3 * b[x] - a[x] - 3 * d[x] + e[x]) * u * u * u); })); } }
            P.push(pts[k - 1]);
            var side = null, base = m.n, L = P.length, along = 0;
            for (i = 0; i < L; i++) {
                var o = P[i], q = P[Math.min(L - 1, i + 1)], w = P[Math.max(0, i - 1)], dir = [q[0] - w[0], q[2] - w[2], q[1] - w[1]], l = Math.hypot(dir[0], dir[1], dir[2]) || 1; dir = dir.map(function (g) { return g / l; });
                if (!side) { side = Math.abs(dir[1]) > .8 ? [1, 0, 0] : [0, 1, 0]; }
                var dt = side[0] * dir[0] + side[1] * dir[1] + side[2] * dir[2]; side = side.map(function (g, j) { return g - dir[j] * dt; }); l = Math.hypot(side[0], side[1], side[2]) || 1; side = side.map(function (g) { return g / l; });
                var up = [dir[1] * side[2] - dir[2] * side[1], dir[2] * side[0] - dir[0] * side[2], dir[0] * side[1] - dir[1] * side[0]], R = r * (1 + (end - 1) * i / (L - 1)); along += l;
                for (var j = 0; j <= n; j++) { var A = j / n * 6.2831853, ca = Math.cos(A), sa = Math.sin(A), N = [0, 1, 2].map(function (g) { return side[g] * ca + up[g] * sa; }); v(o[0] + N[0] * R, o[2] + N[1] * R, o[1] + N[2] * R, N[0], N[1], N[2], i / (L - 1), flat() ? j / n : j / n * r * .06); }
                if (i) { for (j = 0; j < n; j++) { var t = base + i * (n + 1) + j; four(t, t + 1, t - n, t - n - 1); } }
            }
            if (r > .5) { [[P[0], base, P[1]], [P[L - 1], base + (L - 1) * (n + 1), P[L - 2]]].forEach(function (e) { var N = [e[0][0] - e[2][0], e[0][2] - e[2][2], e[0][1] - e[2][1]], c0 = v(e[0][0], e[0][2], e[0][1], N[0], N[1], N[2]), f = m.n; for (var j = 0; j <= n; j++) { var o = (e[1] + j) * FLOATS; m.room(); m.f.copyWithin(m.n * FLOATS, o, o + FLOATS); m.b.copyWithin(m.n * 32 + 12, c0 * 32 + 12, c0 * 32 + 15); m.n++; if (j) { tri(c0, f + j - 1, f + j); } } }); }
        };
        self.q = function (c, a, b, d, e, st, p) { set(c, st, p); var u = [b[0] - a[0], b[2] - a[2], b[1] - a[1]], w = [e[0] - a[0], e[2] - a[2], e[1] - a[1]], N = [u[1] * w[2] - u[2] * w[1], u[2] * w[0] - u[0] * w[2], u[0] * w[1] - u[1] * w[0]], k = m.n; [[a, 0, 0], [b, 1, 0], [d, 1, 1], [e, 0, 1]].forEach(function (g) { v(g[0][0], g[0][2], g[0][1], N[0], N[1], N[2], g[1], g[2], Math.hypot(u[0], u[1], u[2]) / (Math.hypot(w[0], w[1], w[2]) || 1)); }); four(k, k + 1, k + 2, k + 3); };
        self.leaf = function (c, x, z, y, a, len, rise, wide, stiff) {
            set(c, 7); var ca = Math.cos(a), sa = Math.sin(a), n = 4, i, side, base;
            for (side = -1; side < 2; side += 2) { base = m.n; for (i = 0; i <= n; i++) { var u = i / n, r = len * (stiff ? u : Math.sin(u * 1.5) * .98), h = y + rise * (stiff ? u * (1.6 - u * .6) : Math.sin(u * 2.5) * 1.1), w = wide * .5 * Math.sin(Math.min(1, u * 1.08 + .05) * 3.1) * (stiff ? 1 : 1.05) + .15; [-1, 1].forEach(function (s) { v(x + ca * r - sa * w * s, h - Math.abs(w) * .16, z + sa * r + ca * w * s, -ca * .5 * side, side, -sa * .5 * side, u, s); }); if (i) { var k = base + i * 2; four(k - 2, k - 1, k + 1, k); } } }
        };
        self.flame = function (x, z, y, size) { set('#FFB050', 14); var k = m.n; [[-1, 0], [1, 0], [1, 2.6], [-1, 2.6]].forEach(function (g) { v(x, y, z, 0, 0, 1, g[0], g[1], size / 200 + Math.floor(x * 3 + z * 5 + 999)); }); m.g.push(k, k + 1, k + 2, k, k + 2, k + 3); };
        self.light = function (x, z, y, c, p) { var t = T[T.length - 1]; m.lights.push({ x: ((x * t.c + z * t.s) * t.k + t.x) / 100, y: (y * t.k + t.y) / 100, z: ((-x * t.s + z * t.c) * t.k + t.z) / 100, c: c, p: p }); };
        self.at = function (x, z, y, a, fn, k) { var t = T[T.length - 1], c = Math.cos(a), s = Math.sin(a); T.push({ x: (x * t.c + z * t.s) * t.k + t.x, y: y * t.k + t.y, z: (-x * t.s + z * t.c) * t.k + t.z, c: t.c * c - t.s * s, s: t.s * c + t.c * s, k: t.k * (k || 1) }); fn(); T.pop(); };
        /** A band of cloth or leather through a line of points, [z, y], w wide, seen from both sides. */
        self.sheet = function (c, w, pts, st) { set(c, st); var P = pts, n = P.length; [1, -1].forEach(function (side) { var base = m.n; for (var i = 0; i < n; i++) { var a = P[Math.max(0, i - 1)], b = P[Math.min(n - 1, i + 1)], dz = b[0] - a[0], dy = b[1] - a[1], ny = Math.abs(dz), nz = dz < 0 ? dy : -dy; [-1, 1].forEach(function (s) { v(s * w / 2, P[i][1] + side * 1.1, P[i][0] + (nz > 0 ? side * 1.1 : 0), 0, ny * side, nz * side, s * w / 200, i / n); }); if (i) { var k = base + i * 2; four(k - 2, k - 1, k + 1, k); } } }); };
        /** A flat thing of any outline, h thick, from points [x, z]. */
        self.blob = function (c, y, h, pts, st, top, p) {
            var n = pts.length, P = [], i, j;
            for (i = 0; i < n; i++) { for (j = 0; j < 3; j++) { var u = j / 3, g = [pts[(i + n - 1) % n], pts[i], pts[(i + 1) % n], pts[(i + 2) % n]]; P.push([0, 1].map(function (x) { return .5 * (2 * g[1][x] + (g[2][x] - g[0][x]) * u + (2 * g[0][x] - 5 * g[1][x] + 4 * g[2][x] - g[3][x]) * u * u + (3 * g[1][x] - g[0][x] - 3 * g[2][x] + g[3][x]) * u * u * u); })); } }
            n = P.length; var area = 0; for (i = 0; i < n; i++) { var q = P[(i + 1) % n]; area += P[i][0] * q[1] - q[0] * P[i][1]; }
            set(c, st === 8 ? 2 : st); for (i = 0; i <= n; i++) { var a = P[(i + n - 1) % n], b = P[(i + 1) % n], o = P[i % n], N = [(b[1] - a[1]) * Math.sign(area), -(b[0] - a[0]) * Math.sign(area)]; v(o[0], y, o[1], N[0], 0, N[1], i * .05, 0); v(o[0], y + h, o[1], N[0], 0, N[1], i * .05, h / 100); if (i) { four(m.n - 4, m.n - 3, m.n - 1, m.n - 2); } }
            set(top || c, st, p); var base = m.n; P.forEach(function (o) { v(o[0], y + h, o[1], 0, 1, 0, o[0] / 100, o[1] / 100); });
            // ears cut one at a time
            var L = P.map(function (o, k) { return k; }), guard = 0, sign = Math.sign(area);
            while (L.length > 2 && guard++ < 4000) { for (i = 0; i < L.length; i++) { var A = P[L[(i + L.length - 1) % L.length]], B = P[L[i]], C = P[L[(i + 1) % L.length]], cr = (B[0] - A[0]) * (C[1] - A[1]) - (B[1] - A[1]) * (C[0] - A[0]); if (cr * sign < -1e-9) { continue; }
                var ok = L.every(function (k) { var D = P[k]; if (D === A || D === B || D === C) { return true; } var s1 = ((B[0] - A[0]) * (D[1] - A[1]) - (B[1] - A[1]) * (D[0] - A[0])) * sign, s2 = ((C[0] - B[0]) * (D[1] - B[1]) - (C[1] - B[1]) * (D[0] - B[0])) * sign, s3 = ((A[0] - C[0]) * (D[1] - C[1]) - (A[1] - C[1]) * (D[0] - C[0])) * sign; return !(s1 > 0 && s2 > 0 && s3 > 0); });
                if (ok) { tri(base + L[(i + L.length - 1) % L.length], base + L[i], base + L[(i + 1) % L.length]); L.splice(i, 1); break; } } if (i >= L.length) { break; } }
        };
        /** Half a pipe lying along x: the shade of a banker's lamp. */
        self.arch = function (c, w, d, h, st) { set(c, st); var s = st === 6 ? -1 : 1; grid(1, 9, function (a, b) { var A = b * 3.14159265; return [(a - .5) * w, Math.sin(A) * h - 2, Math.cos(A) * d, 0, Math.sin(A) * s, Math.cos(A) * s, a, b]; }); if (s > 0) { [-1, 1].forEach(function (e) { var k = v(e * w / 2, -2, 0, e, 0, 0); for (var i = 0; i <= 9; i++) { var A = i / 9 * 3.14159265; v(e * w / 2, Math.sin(A) * h - 2, Math.cos(A) * d, e, 0, 0); if (i) { tri(k, k + i, k + i + 1); } } }); } };
        self.disc = function (c, r, deep, st, p) { var n = sides(r > 30 ? 40 : 26), i, A; set(c, p ? 4 : st); for (i = 0; i <= n; i++) { A = i / n * 6.2831853; v(Math.cos(A) * r, Math.sin(A) * r, 0, Math.cos(A), Math.sin(A), 0, .1, i / n); v(Math.cos(A) * r, Math.sin(A) * r, deep, Math.cos(A), Math.sin(A), 0, .2, i / n); if (i) { four(m.n - 4, m.n - 3, m.n - 1, m.n - 2); } } set(c, st, p); var k = v(0, 0, deep, 0, 0, 1, .5, .5); for (i = 0; i <= n; i++) { A = i / n * 6.2831853; v(Math.cos(A) * r, Math.sin(A) * r, deep, 0, 0, 1, .5 + Math.cos(A) / 2, .5 + Math.sin(A) / 2); if (i) { tri(k, k + i, k + i + 1); } } };
        self.disc2 = function (c, r, y, st, p) { set(c, st, p); var n = sides(30), k = v(0, y, 0, 0, 1, 0, 0, 0); for (var i = 0; i <= n; i++) { var A = i / n * 6.2831853; v(Math.cos(A) * r, y, Math.sin(A) * r, 0, 1, 0, Math.cos(A) * r / 100, Math.sin(A) * r / 100); if (i) { tri(k, k + i, k + i + 1); } } };
        self.dial = function (c, x, z, y, r) { self.at(x, z, y, 0, function () { self.disc(c, r, 3, 4); self.disc('#1C1C21', r * .72, 4.4, 3); for (var i = 0; i < 12; i++) { var a = i * .5236; self.x('#E6DDC6', Math.cos(a) * r * .84, 3.1, Math.sin(a) * r * .84 - .3, .6, .2, .6, 0, 0); } }); };
        /** Panes on five sides, for a case. */
        self.box5 = function (c, x, z, y, w, d, h) { set(c, 5); [[0, 1, w, d], [1, 0, d, w], [2, 1, w, d], [3, 0, d, w]].forEach(function (f) { self.at(x, z, y, f[0] * Math.PI / 2, function () { var k = m.n; [[-1, 0], [1, 0], [1, 1], [-1, 1]].forEach(function (g) { v(g[0] * f[2] / 2, g[1] * h, f[3] / 2, 0, 0, 1, g[0], g[1]); }); four(k, k + 1, k + 2, k + 3); }); }); var k = m.n; [[-1, 1], [1, 1], [1, -1], [-1, -1]].forEach(function (g) { v(x + g[0] * w / 2, y + h, z + g[1] * d / 2, 0, 1, 0, g[0], g[1]); }); four(k, k + 1, k + 2, k + 3); };
        self.horn = function (c, st) { [1, -1].forEach(function (s) { set(s > 0 ? c : '#5A3C1E', st); grid(sides(18), 9, function (a, b) { var A = a * 6.2831853, r = 1.6 + Math.pow(b, 2.6) * 25 * (1 + .035 * Math.cos(A * 9) * b), x = -b * b * 26, y = b * 26 + b * b * 8, z = b * 34 * (b * .7 + .3), t = b * 1.05; return [x + Math.cos(A) * r, y + Math.sin(A) * r * Math.cos(t), z - Math.sin(A) * r * Math.sin(t) * .7, Math.cos(A) * s, (Math.sin(A) * Math.cos(t) - b * .6) * s, (-Math.sin(A) * Math.sin(t) - b * .5) * s, b, a]; }); }); };
        self.viol = function (c) { var R = [[12, 14], [20, 27], [25, 30], [48, 23], [66, 15], [80, 17.5], [98, 20.5], [112, 16], [122, 5]]; [[1, 0], [-1, 0]].forEach(function (f) { set(c, 3); var base = m.n; R.forEach(function (r, i) { [-1, -.8, 0, .8, 1].forEach(function (s) { v(s * r[1], r[0], f[0] * (Math.abs(s) === 1 ? 7 : 9.4 - (f[0] > 0 ? 2.4 : 0)), s * .35, 0, f[0], r[0] / 100, s * r[1] / 100); }); if (i) { for (var j = 0; j < 4; j++) { var k = base + i * 5 + j; four(k - 5, k - 4, k + 1, k); } } }); }); [-1, 1].forEach(function (s) { set('#3A1E12', 3); var base = m.n; R.forEach(function (r, i) { v(s * r[1], r[0], 7.4, s, 0, .2, r[0] / 100, 0); v(s * r[1], r[0], -7.4, s, 0, -.2, r[0] / 100, .1); if (i) { var k = base + i * 2; four(k - 2, k - 1, k + 1, k); } }); }); };
        self.lid = function (c, st) { var pts = [[70, 40], [-74, 40], [-74, -70], [-62, -92], [-36, -96], [-14, -80], [2, -48], [30, -22], [62, -6], [74, 14]], a = .62; [1, -1].forEach(function (s) { set(c, st); var base = m.n; pts.forEach(function (p) { var r = p[0] + 74; v(-74 + r * Math.cos(a) - s * Math.sin(a), 99 + r * Math.sin(a) + s * Math.cos(a) * .8, p[1], -Math.sin(a) * s, Math.cos(a) * s, 0, p[1] / 100, r / 100); }); for (var i = 2; i < pts.length; i++) { tri(base, base + i - 1, base + i); } }); self.t(c, [[22, 26, 98], [38, 26, 178]], 1, 3, 6); };
        self.fin = function (c, pts, thick, st) { set(c, st); [1, -1].forEach(function (s) { var base = m.n; pts.forEach(function (p) { v(s * thick / 2, p[2], p[1], s, 0, 0, p[1] / 100, p[2] / 100); }); for (var i = 2; i < pts.length; i++) { tri(base, base + i - 1, base + i); } }); self.t(c, pts.concat([pts[0]]), thick * .5, st, 5); };
        self.cloth = function (c, x, z, y, w, h, folds, deep, st) { set(c, st === undefined ? 2 : st); grid(Math.max(8, Math.round(folds * 5 * detail)), 3, function (a, b) { var A = a * folds * 6.2831853, e = deep * (1.15 - b * .45); return [x + (a - .5) * w * (1 - .08 * Math.sin(b * 3.1)), y + b * h, z + Math.sin(A) * e, -Math.cos(A) * e * folds * 6.28 / w, 0, 1, a, b]; }); };
        self.slat = function (c, w, d, tilt) { set(c, 0); var y = Math.sin(tilt) * d / 2, z = Math.cos(tilt) * d / 2; [1, -1].forEach(function (s) { var k = m.n; [[-1, 1], [1, 1], [1, -1], [-1, -1]].forEach(function (g) { v(g[0] * w / 2, -g[1] * y, g[1] * z, 0, z * s, y * s, g[0], g[1]); }); four(k, k + 1, k + 2, k + 3); }); };
        self.fall = function (pts, w) { set('#CFE6E8', 5, 1); var base = m.n; pts.forEach(function (p, i) { [-1, 1].forEach(function (s) { v(p[0], p[2], p[1] + s * w / 2, 1, .4, 0, i / 3, s); }); if (i) { var k = base + i * 2; four(k - 2, k - 1, k + 1, k); } }); };
        self.pendulum = function (c, x, z, y, len) { self.t(c, [[x, z, y], [x, z, y - len + 8]], .5, 4, 5); self.at(x, z, y - len + 4, 0, function () { self.disc(c, 5.4, 1.2, 4); }); };
        /** One of the things the owner has won, stood up like a card. ratio is its height over its width. */
        self.card = function (sort, i, x, z, y, size, ratio) { if (!have || !(have[sort] > i)) { return; } set('#FFFFFF', 12); var cell = { trophy: 0, relic: 8, medal: 14 }[sort] + i, h = size * (ratio || 1), u = (cell % 8) / 8, w = Math.floor(cell / 8) / 4; [1, -1].forEach(function (s) { var k = m.n; [[-1, 0], [1, 0], [1, 1], [-1, 1]].forEach(function (g) { v(x + g[0] * size / 2, y + g[1] * h, z + s * .3, 0, 0, s, u + (g[0] + 1) / 16, w + (1 - g[1]) / 4); }); four(k, k + 1, k + 2, k + 3); }); };
        /** The soft dark under something that stands on the floor but is not in the worked out shadows. */
        self.dark = function (x, z, w, d) { set('#000000', 25); var k = m.n; [[-1, 1], [1, 1], [1, -1], [-1, -1]].forEach(function (g) { v(x + g[0] * w / 2, 1.3, z + g[1] * d / 2, 0, 1, 0, g[0], g[1]); }); four(k, k + 1, k + 2, k + 3); };
        self.set = set; self.v = v; self.four = four; self.grid = grid; self.block = block;
        return self;
    }

    /** A bare room, in parts: 'in' always seen, 'back', 'left' and 'right' only from the inside of that wall, 'ceil' from below. */
    function shell(s, detail) {
        var W = s.w * 50, D = s.d * 50, H = s.h, parts = {}, B = '#B98A3A', K = '#1B1A1F', trim = { ink: '#15161D', fans: '#1A1712', brick: '#2A2422', panel: '#3A2415' }[s.wall] || '#CBBFA6';
        function part(k) { return parts[k] || (parts[k] = Builder(detail, H, null)); }
        var fire = s.fire, fz = fire[0] * 50, fl = fire[1] * 50, sort = fire[2], b = part('in');
        // the floor, in one piece: its shader knows where the boards are
        b.set('#FFFFFF', 20); var k = b.mesh.n; [[0, D], [W, D], [W, 0], [0, 0]].forEach(function (p) { b.v(p[0], 0, p[1], 0, 1, 0, p[0] / 100, p[1] / 100); }); b.four(k, k + 1, k + 2, k + 3);
        b.x(K, W / 2, D + 2, -12, W + 12, 4, 12, 0, 0);
        [['back', W, 0, 0, 0], ['left', D, 0, D, Math.PI / 2], ['right', D, W, 0, -Math.PI / 2]].forEach(function (w) {
            var p = part(w[0]), long = w[1], panes = s.panes.filter(function (q) { return q[0] === w[0]; }).map(function (q) { return w[0] === 'left' ? [q[0], long - q[2], long - q[1], q[3], q[4]] : q; });
            // the wall as strips with the holes left out; along it runs from its left end as seen from inside
            p.at(w[2], w[3], 0, w[4], function () {
                var x = 0; p.set('#FFFFFF', 21);
                function piece(a, c, lo, hi) { if (c - a < .5 || hi - lo < .5) { return; } p.set('#FFFFFF', 21); var k = p.mesh.n; [[a, lo], [c, lo], [c, hi], [a, hi]].forEach(function (g) { p.v(g[0], g[1], 0, 0, 0, 1, g[0] / 100, g[1] / 100, long / 100); }); p.four(k, k + 1, k + 2, k + 3); }
                panes.slice().sort(function (a, c) { return a[1] - c[1]; }).forEach(function (q) { piece(x, q[1], 0, H); piece(q[1], q[2], 0, q[3]); piece(q[1], q[2], q[4], H); x = q[2]; });
                piece(x, long, 0, H);
                panes.forEach(function (q) {
                    var a = q[1], c = q[2], lo = q[3], hi = q[4], deep = 16, i, big = c - a > 700 || lo < 10, n = Math.max(1, Math.round((c - a) / (s.shape === 'studio' || s.shape === 'loft' ? 62 : (big ? 150 : 85)))), rows = s.shape === 'studio' ? 5 : (s.shape === 'loft' ? 5 : (big ? 1 : 2)), bar = big && rows === 1 ? 4 : (rows > 2 ? 2.6 : 5), dark = s.shape === 'rented' || s.shape === 'flat' ? '#D8CDB4' : K;
                    p.set('#FFFFFF', 23); var k = p.mesh.n; [[a, lo], [c, lo], [c, hi], [a, hi]].forEach(function (g) { p.v(g[0], g[1], -deep, 0, 0, 1, g[0] / 100, g[1] / 100, 1); }); p.four(k, k + 1, k + 2, k + 3);
                    [[a, 1], [c, -1]].forEach(function (e) { p.set(trim, 0); var k = p.mesh.n; [[0, lo], [-deep, lo], [-deep, hi], [0, hi]].forEach(function (g) { p.v(e[0], g[1], g[0], e[1], 0, 0, 0, 0); }); p.four(k, k + 1, k + 2, k + 3); });
                    p.x(dark, (a + c) / 2, -4, lo - 4, c - a + 14, lo > 20 ? 22 : 8, 4, 1, 1); p.x(dark, (a + c) / 2, -deep / 2, hi, c - a, deep, 4, 0, 0);
                    for (i = 0; i <= n; i++) { p.x(dark, a + (c - a) * i / n, -deep + 2, lo, i === 0 || i === n ? bar + 2 : bar, 5, hi - lo, rows > 2 || big ? 3 : 1, .6); }
                    for (i = 1; i < rows; i++) { p.x(dark, (a + c) / 2, -deep + 2, lo + (hi - lo) * i / rows - bar / 2, c - a, 4, bar, rows > 2 ? 3 : 1, 0); }
                    if (!big) { [[a - 5, lo - 4, 10, hi - lo + 12], [c + 5, lo - 4, 10, hi - lo + 12]].forEach(function (f) { p.x(trim, f[0], 1, f[1], f[2], 4, f[3], 1, 1); }); p.x(trim, (a + c) / 2, 2, hi + 2, c - a + 28, 6, 12, 1, 1.6); }
                });
                // skirting, and a cornice where there is wall to put it on
                x = 0; panes.filter(function (q) { return q[3] < 14; }).concat([['', long, long]]).forEach(function (q) { if (q[1] - x > 4) { p.x(trim, (x + q[1]) / 2, 1.2, 0, q[1] - x, 2.4, 14, 1, .8); } x = q[2]; });
                if (s.wall !== 'brick') { p.x(trim, long / 2, 2, H - 9, long, 4, 9, 1, 1.4); }
                if (w[0] === 'right') {                                      // the door
                    var dx = (s.d - 2) * 50, wood = s.wall === 'ink' || s.wall === 'fans' ? '#2A1D18' : '#5B3A24';
                    p.x(trim, dx, 1.4, 0, 100, 3, 216, 1, 1); p.x(wood, dx, 2.6, 0, 84, 3, 206, 1, .8); [[-19, 112, 30, 80], [19, 112, 30, 80], [-19, 16, 30, 78], [19, 16, 30, 78]].forEach(function (f) { p.x('#4A2E1C', dx + f[0], 4.2, f[1], f[2], 1.6, f[3], 1, 1.2); }); p.o(B, dx + 34, 9, 100, 3.4, 3.4, 3, 4, 10); p.x(B, dx + 34, 4.6, 90, 6, 1, 22, 4, .6);
                }
            });
        });
        // the hearth
        b = part('left'); var mid = fz + fl / 2;
        b.at(0, mid, 0, Math.PI / 2, function () {
            var stone = { brick: '#7A4836', deco: '#24232B', marble: '#CFCAC0', stove: '#26262B' }[sort], st = sort === 'marble' ? 10 : (sort === 'brick' ? 24 : 3), wide = fl - 6, i;
            if (sort === 'stove') {
                b.x('#3A2C24', 0, 24, 0, 92, 60, 4, 24, 1); b.x(stone, 0, 20, 14, 50, 40, 64, 3, 3); [-1, 1].forEach(function (e) { [6, 34].forEach(function (z) { b.t(stone, [[e * 20, z, 16], [e * 23, z, 9], [e * 25, z, 4]], 2.6, 3, 7); }); });
                b.x(stone, 0, 20, 78, 58, 46, 5, 3, 2); b.c(stone, 0, 14, 83, 8, 14, 3, 8, 16); b.t(stone, [[0, 14, 96], [0, 14, H - 4]], 7.4, 3, 16); b.c('#8C9298', 0, 14, 120, 8, 2, 4, 8, 16); b.x('#120806', 0, 38.6, 24, 36, 4, 34, 0, 0);
                [-9, 0, 9].forEach(function (x) { b.x(stone, x, 41.6, 24, 2, 1.4, 34, 3, 0); }); b.x(stone, 0, 41.6, 40, 38, 1.4, 2, 3, 0); b.o(B, 21, 43, 41, 2, 2, 2, 4, 8); b.hearth = [0, 41, 30, 13, 26];
            } else {
                var open = Math.min(96, wide * .56), hi = 76, deep = 40, side = (wide - open) / 2;
                [-1, 1].forEach(function (e) { b.x(stone, e * (open + side) / 2, deep / 2, 0, side, deep, 112, st, 1); }); b.x(stone, 0, deep / 2, hi, open, deep, 112 - hi, st, .6);
                b.x('#140D0B', 0, 2, 0, open, 2, hi, 0, 0); b.x('#1C1210', 0, 20, 0, open, 38, 3, 0, 0);
                if (sort === 'deco') { [0, 1, 2].forEach(function (i) { [-1, 1].forEach(function (e) { b.x(B, e * (open / 2 + 5 + i * 9), deep + .6, 6, 2, 1.4, 96 - i * 16, 4, 0); }); }); b.x(B, 0, deep + .6, 92, open + 46, 1.4, 2, 4, 0); b.x(stone, 0, deep / 2 + 2, 112, wide + 10, deep + 8, 6, 3, 1.4); }
                else if (sort === 'marble') { [-1, 1].forEach(function (e) { b.l(stone, e * (open / 2 + side * .5), deep + 2, 6, [9, 0, 9, 4, 6, 7, 5.6, 86, 8, 92, 10, 96, 10, 102], 10, 16); b.x(stone, e * (open / 2 + side * .5), deep + 1, 0, 24, 22, 7, 10, 1); }); b.x(stone, 0, deep / 2 + 5, 112, wide + 16, deep + 16, 7, 10, 2); }
                else { b.x('#5B3A24', 0, deep / 2 + 4, 112, wide + 14, deep + 12, 8, 1, 1.6); }
                b.x(sort === 'brick' ? '#5A3A2E' : stone, 0, deep + 20, 0, wide + 6, 40, 3, st, 1);
                for (i = 0; i < 4; i++) { b.t(['#3A2418', '#4A2E1C', '#33201A', '#2C1C16'][i], [[-24 + i * 4, 14 + i * 3, 8 + i % 2 * 6], [22 - i * 5, 18 + i * 2, 9 + (i + 1) % 2 * 7]], 5 - i * .5, 0, 8); } b.x('#FF5A1E', 0, 20, 3, open * .5, 16, 4, 6, 1);
                [-1, 1].forEach(function (e) { b.t('#1C1C21', [[e * 26, 8, 6], [e * 26, 32, 6], [e * 26, 34, 24]], 1.4, 3, 7); b.o(B, e * 26, 34, 26, 3, 3, 3, 4, 9); });
                b.hearth = [0, 20, 8, open * .3, 58];
            }
            var h = b.hearth; [[-.5, 1], [.45, .86], [0, 1.25], [-.95, .6], [.9, .64]].forEach(function (f, i) { b.set('#FF9A40', 14); var k = b.mesh.n; [[-1, 0], [1, 0], [1, 2.6], [-1, 2.6]].forEach(function (g) { b.v(h[0] + f[0] * h[3], h[2], h[1] + (i % 2 ? 3 : -3), 0, 0, 1, g[0], g[1], h[4] * f[1] / 260 + 100 + i); }); b.mesh.g.push(k, k + 1, k + 2, k, k + 2, k + 3); });
            // over it, the portrait of whoever lives here
            if (!s.panes.some(function (p) { return p[0] === 'left' && p[2] > mid - 30 && p[1] < mid + 30; })) { var pw = sort === 'stove' ? 0 : 64, y = 132; if (pw) { [[0, y, pw, 6], [0, y + pw - 6, pw, 6]].forEach(function (f) { b.x(B, f[0], 3, f[1], f[2], 6, f[3], 4, 1.6); }); [-1, 1].forEach(function (e) { b.x(B, e * (pw / 2 - 3), 3, y + 5, 6, 6, pw - 10, 4, 1.6); }); b.q('#FFFFFF', [-pw / 2 + 5, 3, y + 5], [pw / 2 - 5, 3, y + 5], [pw / 2 - 5, 3, y + pw - 5], [-pw / 2 + 5, 3, y + pw - 5], 13); } else { b.at(-80, 0, 0, 0, function () { b.x(B, 0, 1.6, 128, 46, 3, 46, 4, 1); b.q('#FFFFFF', [-20, 3.4, 131], [20, 3.4, 131], [20, 3.4, 171], [-20, 3.4, 171], 13); }); } }
            b.light(0, sort === 'stove' ? 58 : 52, sort === 'stove' ? 40 : 34, '#FF8A34', sort === 'stove' ? 1.3 : 2.1);
        });
        // posts, beams and what is overhead
        b = part('in'); s.posts.forEach(function (p) { var x = p[0] * 50 + 25, z = p[1] * 50 + 25; b.l('#34353B', x, z, 0, [18, 0, 18, 6, 11, 10, 9, 16, 8, H - 50, 11, H - 44, 11, H - 34, 20, H - 24, 20, H - 20], 3, 14); });
        b = part('ceil'); b.set(s.wall === 'brick' ? '#4A3626' : (s.wall === 'ink' || s.wall === 'fans' ? '#2A2A33' : '#B8AD96'), s.wall === 'brick' ? 1 : 22);
        var roof = s.panes.filter(function (p) { return p[0] === 'roof'; })[0];
        function slab(x0, x1, z0, z1) { if (x1 - x0 < 1 || z1 - z0 < 1) { return; } var k = b.mesh.n; [[x0, z0], [x1, z0], [x1, z1], [x0, z1]].forEach(function (p) { b.v(p[0], H, p[1], 0, -1, 0, p[0] / 100, p[1] / 100); }); b.four(k, k + 1, k + 2, k + 3); }
        if (roof) {
            slab(0, W, 0, roof[3]); slab(0, W, roof[4], D); slab(0, roof[1], roof[3], roof[4]); slab(roof[2], W, roof[3], roof[4]);
            b.set('#FFFFFF', 23); var g = b.mesh.n; [[roof[1], roof[3]], [roof[2], roof[3]], [roof[2], roof[4]], [roof[1], roof[4]]].forEach(function (p) { b.v(p[0], H + 6, p[1], 0, -1, 0, p[0] / 100, p[1] / 100, 2); }); b.four(g, g + 1, g + 2, g + 3);
            for (var i = 0, n = Math.round((roof[2] - roof[1]) / 110); i <= n; i++) { b.x(K, roof[1] + (roof[2] - roof[1]) * i / n, (roof[3] + roof[4]) / 2, H - 6, 6, roof[4] - roof[3] + 12, 12, 3, 0); } [roof[3], (roof[3] + roof[4]) / 2, roof[4]].forEach(function (z) { b.x(K, (roof[1] + roof[2]) / 2, z, H - 5, roof[2] - roof[1] + 12, 6, 10, 3, 0); });
        } else { slab(0, W, 0, D); }
        if (s.posts.length) { [3.5].forEach(function (z) { b.x('#34353B', W / 2, z * 50, H - 22, W, 20, 22, 3, 1); }); for (var j = 1; j < s.w / 3; j++) { b.x('#4A3222', j * 150, D / 2, H - 12, 14, D, 12, 1, 1); } }
        if (s.wall === 'panel' || s.shape === 'deco') { b.x(trim, W / 2, D * .55, H - 8, W * .5, D * .4, 8, 0, 2); }
        return parts;
    }
    window.MCCLoftShape = { Builder: Builder, Mesh: Mesh, shell: shell, FLOATS: FLOATS };
})();
