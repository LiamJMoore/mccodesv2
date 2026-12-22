/* LMCodes: the sound switch in a real browser, for tests/v4/sound.py.   node tests/v4/sound_page.js http://127.0.0.1:8080 */
const { chromium } = require('playwright');
const base = process.argv[2];
const say = (ok, what, more) => console.log((ok ? 'ok    ' : 'FAIL  ') + what + (ok || more === undefined ? '' : '\n      ' + JSON.stringify(more).slice(0, 500)));
const state = (p) => p.evaluate(() => MCC.sound.state());
const until = async (p, fn, arg) => { try { await p.waitForFunction(fn, arg, { timeout: 8000 }); return true; } catch (e) { return false; } };
const SPY = () => {          // count the audio a page opens, and note every buzz
    window.opened = 0; window.buzzes = [];
    const Real = window.AudioContext;
    window.AudioContext = class extends Real { constructor(o) { super(o); window.opened++; } };
    Object.defineProperty(navigator, 'vibrate', { value: (n) => { window.buzzes.push(n); return true; }, configurable: true });
    window.look = (away) => { Object.defineProperty(document, 'hidden', { value: away, configurable: true }); document.dispatchEvent(new Event('visibilitychange')); };
};
async function login(ctx, errors) {
    const p = await ctx.newPage();
    p.on('pageerror', (e) => { if (!/ViewTransition|Transition was/.test(String(e))) { errors.push(p.url() + ' ' + e); } });
    await p.goto(base + '/login.php'); await p.fill('[name=username]', 'player1'); await p.fill('[name=password]', 'playerpass1');
    await p.press('[name=password]', 'Enter'); await p.waitForURL(/loggedin|index/); await p.goto(base + '/index.php');
    return p;
}
(async () => {
    const b = await chromium.launch(), errors = [], ctx = await b.newContext({ viewport: { width: 1280, height: 850 } });
    await ctx.addInitScript(SPY);
    const asked = []; ctx.on('request', (r) => { if (/js\/sound\//.test(r.url())) { asked.push(r.url()); } });
    const p = await login(ctx, errors);
    await p.click('.side a[href="gym.php"]'); await p.waitForURL(/gym/); await p.click('.page form[data-play] button >> nth=0'); await p.waitForSelector('.outcome.fresh');
    say(asked.length === 0 && await p.evaluate(() => opened) === 0 && !(await state(p)).on, 'the sound starts off: no audio is opened and none of it is loaded, even when an outcome plays', asked);

    await p.focus('.sound-btn'); await p.keyboard.press('Enter');
    say(await p.evaluate(() => document.activeElement.id) === 'snd-power', 'the switch opens from the keyboard, on the button that turns it on');
    const names = await p.$$eval('.snd input', (l) => l.map((i) => i.id)); say(names.join() === 'snd-vol,snd-city,snd-music,snd-fx', 'it has a volume and a switch each for the city, music and effects', names);
    await p.keyboard.press('Enter');
    say(await until(p, () => MCC.sound.state().playing && MCC.sound.state().context === 'running'), 'one press and it plays', await state(p));
    say(await until(p, () => { const w = MCC.sound.words(), t = document.getElementById('snd-hear').textContent; return w.length ? /You can hear/.test(t) && w.every((x) => t.includes(x)) : t === 'It is quiet here.'; }), 'what there is to hear is written out too', await p.textContent('.snd'));
    await p.evaluate(() => { const v = document.getElementById('snd-vol'); v.value = 40; v.dispatchEvent(new Event('input')); v.dispatchEvent(new Event('change')); });
    await p.keyboard.press('Escape');

    const one = await state(p);
    await p.evaluate(() => { window.addEventListener('beforeunload', () => sessionStorage.setItem('t', Date.now())); });
    await p.click('.side a[href="explore.php"]'); await p.waitForURL(/explore/);
    const plays = await until(p, () => MCC.sound.state().playing && MCC.sound.state().context_time > .05), gap = await p.evaluate(() => Date.now() - sessionStorage.getItem('t')), two = await state(p);
    say(plays && two.score.seed === one.score.seed && two.score.anchor.w === one.score.anchor.w && two.set.volume === .4, 'the next page plays by itself, in the same bar of the same tune at the same volume', [one, two]);
    console.log('      (from leaving one page to sound on the next: ' + gap + ' ms here)');

    const heat = (n) => p.evaluate((h) => { const l = document.querySelector('.player .heat'); l.className = 'heat h' + h; document.dispatchEvent(new CustomEvent('mcc:live', { detail: {} })); }, n);
    await heat(5); say(await until(p, () => MCC.sound.state().score.anchor.bpm > 65), 'the score picks up when the heat does', await state(p));
    await p.evaluate(() => { const d = document.createElement('div'); d.className = 'chase-call'; document.querySelector('.notices').append(d); document.dispatchEvent(new CustomEvent('mcc:live', { detail: {} })); });
    say(await until(p, () => MCC.sound.state().score.anchor.bpm === 112), 'and runs in a chase', await state(p));

    await p.evaluate(() => look(true)); await p.waitForTimeout(700);
    const h1 = await state(p); await p.waitForTimeout(400); const h2 = await state(p);
    say(h2.context === 'suspended' && !h2.playing && h2.voices === 0 && h1.context_time === h2.context_time, 'a hidden page is silent and its audio stands still', h2);
    await p.evaluate(() => look(false)); say(await until(p, () => MCC.sound.state().playing && MCC.sound.state().context === 'running'), 'and it comes back with the page', await state(p));
    await p.evaluate(() => { look(true); look(false); }); await p.waitForTimeout(900);
    say((await state(p)).playing && (await state(p)).context === 'running', 'a quick look away does not lose it', await state(p));

    const q = await ctx.newPage(); await q.goto(base + '/explore.php'); await q.waitForTimeout(700);
    say(!(await state(p)).playing, 'a second window takes the sound with it, so two never play at once', await state(p)); await q.close();
    await p.mouse.click(700, 5); say(await until(p, () => MCC.sound.state().playing), 'and the first has it back when it is touched');

    await p.click('.sound-btn'); await p.click('.snd label[for=snd-city]'); await p.click('.snd label[for=snd-music]'); await p.keyboard.press('Escape');
    say(await until(p, () => MCC.sound.state().context === 'suspended'), 'with only the effects on, the audio sleeps between them', await state(p));
    await p.evaluate(() => MCC.play('win')); const woke = await until(p, () => MCC.sound.state().context === 'running'); say(woke && await until(p, () => MCC.sound.state().context === 'suspended'), 'and wakes for each one', await state(p));
    await p.reload(); const kept = await state(p); say(kept.on && !kept.set.city && !kept.set.music && kept.set.fx, 'the switches are remembered', kept);
    await p.click('.sound-btn'); await p.click('#snd-power'); await p.reload(); asked.length = 0; await p.click('.side a[href="gym.php"]'); await p.waitForURL(/gym/); await p.waitForTimeout(300);
    say(!(await state(p)).on && asked.length === 0 && await p.evaluate(() => opened) === 0, 'and so is turning it off');

    // the look of an outcome
    const [r] = await Promise.all([p.waitForResponse((x) => x.request().method() === 'POST'), p.click('.page form[data-play] button >> nth=1')]);
    const sent = /<ul class='gains'>.*?<\/ul>/s.exec(await r.text())[0].replace(/&minus;/g, '\u2212').replace(/<[^>]+>/g, '|').replace(/\|+/g, '|');
    await p.waitForTimeout(60); const early = await p.evaluate(() => Array.from(document.querySelectorAll('.gain > span')).map((s) => (s.querySelector('.sr') || s).textContent).join('|'));
    await p.waitForTimeout(900); const shown = await p.evaluate(() => Array.from(document.querySelectorAll('.gain > span')).map((s) => s.textContent).join('|'));
    say('|' + shown + '|' === sent && early === shown, 'the figures count up to exactly what the server said, and a reader is given only the end', [sent, early, shown]);
    await p.evaluate(() => { const k = 'mcc-seen-level', v = JSON.parse(sessionStorage.getItem(k)); v[1] -= 1; sessionStorage.setItem(k, JSON.stringify(v)); }); await p.reload();
    const up = await p.textContent('.level-up').catch(() => ''); await p.reload(); say(/^Level \d+Energy and brave \+2, health \+50\.$/.test(up) && !(await p.$('.level-up')), 'a new level is announced in words, once', up);
    await ctx.close();

    const phone = await b.newContext({ viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true, reducedMotion: 'reduce' }); await phone.addInitScript(SPY);
    const m = await login(phone, errors); await m.goto(base + '/gym.php'); await m.tap('.page form[data-play] button >> nth=0'); await m.waitForSelector('.outcome.fresh');
    const calm = await m.evaluate(() => ({ calm: MCC.calm, name: getComputedStyle(document.querySelector('.outcome')).animationName, stamp: getComputedStyle(document.querySelector('.outcome'), '::before').animationName, counting: !!document.querySelector('.gain .sr'), buzzes }));
    say(calm.calm && calm.name === 'none' && calm.stamp === 'none' && !calm.counting && !calm.buzzes.length, 'under reduced motion nothing moves, counts or buzzes', calm);
    await m.tap('.sound-btn'); await m.tap('.snd label[for=snd-tap]'); await m.keyboard.press('Escape'); await m.tap('.page form[data-play] button >> nth=0'); await m.waitForTimeout(500);
    say((await m.evaluate(() => buzzes.length)) >= 2, 'unless they ask for the taps'); say(await m.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'nothing sticks out sideways on a phone');
    say(errors.length === 0, 'no script errors', errors);
    await b.close();
})().catch((e) => { say(false, 'the browser checks ran to the end', String(e)); process.exit(1); });
