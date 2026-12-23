/* LMCodes: nobody can listen in a test, so the sound is rendered to numbers and measured. Prints one JSON object a line.
       node tests/v4/sound_measure.js [name ...]        (--secs=20 caps the length of each; needs playwright and its Chromium; tests/v4/sound.py runs it if they are there)
   Loudness is ITU-R BS.1770 (K-weighted, gated), in LUFS. "quiet" is the longest stretch under -70 dBFS. */
const path = require('path');
const { chromium } = require('playwright');

const BASE = { city: 1, area: 'downtown', room: 'street', sky: 'clear', rain: 0, wind: .2, river: true, on: '', heat: 0, chase: false, fight: false, hour: 22.3 };
const S = (secs, facts, set, more) => Object.assign({ secs, facts: Object.assign({}, BASE, facts), set: Object.assign({ volume: 1, city: true, music: true }, set) }, more);
const CASES = {
    all_night: S(90, {}), all_rain: S(60, { rain: .9, area: 'back' }), music_calm: S(150, {}, { city: false }), music_hot: S(60, { heat: 4 }, { city: false }), music_chase: S(60, { chase: true, heat: 5 }, { city: false }),
    city_downtown: S(60, { hour: 13 }, { music: false }), city_docks: S(90, { area: 'docks' }, { music: false }), city_strip: S(60, { area: 'strip' }, { music: false }), city_market: S(60, { area: 'market', hour: 11 }, { music: false }),
    city_yard: S(90, { area: 'yard', hour: 2 }, { music: false }), city_back: S(60, { area: 'back', rain: .7 }, { music: false }), gym: S(45, { area: 'yard', room: 'gym' }, { music: false }), press: S(45, { area: '', room: 'press' }, { music: false }),
    bar: S(45, { area: 'strip', room: 'bar' }, { music: false }), casino: S(45, { area: 'strip', room: 'casino' }, { music: false }), cells: S(60, { area: 'yard', room: 'cells' }, { music: false }), tunnel: S(45, { area: 'yard', room: 'tunnel' }, { music: false }), room: S(45, { room: 'room' }, { music: false }),
    storm: S(60, { sky: 'storm', rain: 1, wind: .9 }, { music: false }), train: S(45, { area: 'yard', room: 'station' }, { music: false }), strip_all: S(60, { area: 'strip' }), chase_all: S(45, { chase: true, heat: 5, area: 'back', rain: 1 }), worst: S(60, { chase: true, heat: 5, area: 'yard', room: 'station', sky: 'storm', rain: 1, wind: 1 }, {}, { spam: true }),
    muted: S(10, {}, { volume: 0 }), nothing_on: S(10, {}, { city: false, music: false })
};
for (const k of ['win', 'lose', 'jackpot', 'level', 'medal', 'best', 'message', 'hit', 'info', 'card', 'coin', 'stamp']) { CASES['fx_' + k] = S(2.5, {}, { city: false, music: false }, { fx: k }); }

/* runs in the page */
async function render(c) {
    const rate = 48000, ctx = new OfflineAudioContext(2, rate * c.secs, rate), w = c.at || 1.8e9, f = Object.assign({ clock: ((c.facts.hour * 3600 - w) % 86400 + 86400) % 86400 }, c.facts);
    const m = MCCAudio.mixer(ctx, { seed: c.seed || 11, anchor: c.anchor });
    m.levels(c.set);
    if (!c.fx) { m.start(w, f); m.pump(w, 3);
        for (let t = 1; t < c.secs; t++) { ctx.suspend(t).then(() => { m.pump(w + t, 3); ctx.resume(); }); }           // written ahead a little at a time, as in the game
    }
    if (c.fx) { m.effect(c.fx); }
    if (c.spam) { for (let i = 0; i < 6; i++) { m.effect('jackpot'); m.effect('hit'); m.effect('level'); } }
    const began = performance.now(), b = await ctx.startRendering(), took = (performance.now() - began) / 1000;
    const ch = [b.getChannelData(0), b.getChannelData(1)], n = b.length;
    let peak = 0, jump = 0, over = 0, dc = 0;
    for (const d of ch) { for (let i = 1; i < n; i++) { const a = Math.abs(d[i]); if (a > peak) { peak = a; } if (a >= 1) { over++; } const j = Math.abs(d[i] - d[i - 1]); if (j > jump) { jump = j; } dc += d[i]; } }
    const kw = ch.map((d) => {
        const o = new Float64Array(n); let x1 = 0, x2 = 0, y1 = 0, y2 = 0, u1 = 0, u2 = 0, v1 = 0, v2 = 0;
        for (let i = 0; i < n; i++) {
            const x = d[i], y = 1.53512485958697 * x - 2.69169618940638 * x1 + 1.19839281085285 * x2 + 1.69065929318241 * y1 - 0.73248077421585 * y2;
            const v = y - 2 * u1 + u2 + 1.99004745483398 * v1 - 0.99007225036621 * v2;
            x2 = x1; x1 = x; y2 = y1; y1 = y; u2 = u1; u1 = y; v2 = v1; v1 = v; o[i] = v;
        }
        return o;
    });
    const loud = (len, hop) => { const out = []; for (let s = 0; s + len <= n; s += hop) { let e = 0; for (const o of kw) { let z = 0; for (let i = s; i < s + len; i++) { z += o[i] * o[i]; } e += z / len; } out.push(e); } return out; };
    const db = (e) => -0.691 + 10 * Math.log10(e + 1e-12), blocks = loud(rate * .4, rate * .1), mean = (a) => a.reduce((x, y) => x + y, 0) / Math.max(1, a.length);
    const first = blocks.filter((e) => db(e) > -70), gate = db(mean(first)) - 10, lufs = first.length ? db(mean(first.filter((e) => db(e) > gate))) : -99;
    let quiet = 0, run = 0; const step = rate / 10;
    for (let s = 0; s + step <= n; s += step) { let e = 0; for (const d of ch) { for (let i = s; i < s + step; i++) { e += d[i] * d[i]; } } if (10 * Math.log10(e / step / 2 + 1e-12) < -70) { run += .1; quiet = Math.max(quiet, run); } else { run = 0; } }
    // the share of the power in each band
    const N = 4096, bands = { sub60: 0, low250: 0, mid1k: 0, high4k: 0, air: 0 }; let all = 0;
    for (let s = 0; s + N <= n; s += Math.max(N, Math.floor(n / 400))) {
        const re = new Float64Array(N), im = new Float64Array(N);
        for (let i = 0; i < N; i++) { let j = 0; for (let k = 0, x = i; k < 12; k++, x >>= 1) { j = j << 1 | x & 1; } re[j] = (ch[0][s + i] + ch[1][s + i]) * .5 * (.5 - .5 * Math.cos(2 * Math.PI * i / N)); }
        for (let L = 2; L <= N; L <<= 1) { const a = -2 * Math.PI / L; for (let i = 0; i < N; i += L) { for (let k = 0; k < L / 2; k++) { const cr = Math.cos(a * k), ci = Math.sin(a * k), p = i + k, q = p + L / 2, tr = re[q] * cr - im[q] * ci, ti = re[q] * ci + im[q] * cr; re[q] = re[p] - tr; im[q] = im[p] - ti; re[p] += tr; im[p] += ti; } } }
        for (let i = 1; i < N / 2; i++) { const p = re[i] * re[i] + im[i] * im[i], hz = i * rate / N; all += p; bands[hz < 60 ? 'sub60' : hz < 250 ? 'low250' : hz < 1000 ? 'mid1k' : hz < 4000 ? 'high4k' : 'air'] += p; }
    }
    for (const k in bands) { bands[k] = Math.round(100 * bands[k] / (all || 1)); }
    let end = n; while (end > 0 && Math.abs(ch[0][end - 1]) < .001) { end--; }
    const env = c.env ? loud(rate * .4, rate * .4).map((e) => +db(e).toFixed(1)) : undefined;
    const print = c.print ? Array.from({ length: Math.floor(n / 2400) }, (_, i) => { let e = 0; for (let k = i * 2400; k < i * 2400 + 2400; k++) { e += ch[0][k] ** 2; } return +Math.sqrt(e / 2400).toFixed(4); }) : undefined;
    return { lufs: +lufs.toFixed(1), top: +db(Math.max(1e-12, ...blocks)).toFixed(1), peak: +(20 * Math.log10(peak + 1e-9)).toFixed(1), over, jump: +jump.toFixed(3), dc: +(dc / n / 2).toFixed(5), quiet: +quiet.toFixed(1), bands, ends: +(end / rate).toFixed(2), realtime: +(c.secs / took).toFixed(0), env, print, state: m.state() };
}

(async () => {
    const args = process.argv.slice(2), cap = Number((args.find((a) => a.startsWith('--secs=')) || '').slice(7)) || 1e9, want = args.filter((a) => !a.startsWith('--')), browser = await chromium.launch(), page = await browser.newPage();
    page.on('pageerror', (e) => { console.log(JSON.stringify({ name: 'error', error: String(e) })); });
    await page.addScriptTag({ path: path.join(__dirname, '../../js/sound/engine.js') });
    await page.evaluate('window.render = ' + render.toString());
    for (const name of Object.keys(CASES)) {
        if (want.length && !want.some((w) => name.startsWith(w))) { continue; }
        console.log(JSON.stringify(Object.assign({ name }, await page.evaluate((c) => window.render(c), Object.assign({}, CASES[name], { secs: Math.min(cap, CASES[name].secs) })))));
    }
    if (!want.length || want.includes('carry')) {
        // the next page picks up the same bars; the next visit plays something else; and one visit does not come round again
        const c = Object.assign(S(24, {}, { city: false }), { print: true }), one = await page.evaluate((x) => window.render(x), c), join = 12;
        const two = await page.evaluate((x) => window.render(x), Object.assign({}, c, { at: 1.8e9 + join, secs: 12, anchor: one.state.anchor })), other = await page.evaluate((x) => window.render(x), Object.assign({}, c, { seed: 12 }));
        const later = await page.evaluate((x) => window.render(x), Object.assign({}, c, { at: 1.8e9 + 3600, anchor: one.state.anchor }));
        const like = (a, b) => { const ma = a.reduce((x, y) => x + y) / a.length, mb = b.reduce((x, y) => x + y) / b.length; let ab = 0, aa = 0, bb = 0; a.forEach((x, i) => { ab += (x - ma) * (b[i] - mb); aa += (x - ma) ** 2; bb += (b[i] - mb) ** 2; }); return +(ab / Math.sqrt(aa * bb)).toFixed(3); };
        const cut = (r, from, secs) => r.print.slice(from * 20, (from + secs) * 20);
        const phrases = await page.evaluate(() => { const m = MCCAudio.mixer(new OfflineAudioContext(2, 4800, 48000), { seed: 5 }); m.start(1.8e9, { city: 1, area: 'back', room: 'street', heat: 0, clock: 0 }); const seen = new Set(); for (let p = 0; p < 2000; p++) { seen.add(JSON.stringify(m.phrase(p))); } return seen.size; });
        console.log(JSON.stringify({ name: 'carry', phrases, same: like(cut(one, join + 2, 9), cut(two, 2, 9)), other: like(cut(one, 2, 21), cut(other, 2, 21)), later: like(cut(one, 2, 21), cut(later, 2, 21)) }));
    }
    await browser.close();
})();
