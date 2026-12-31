/* LMCodes: a press of a button on a bad line, in a real browser, for tests/v4/up_mercy.py.   node tests/v4/up_mercy_page.js http://127.0.0.1:8080
   The player owes the loan shark $5,000 more than they will pay here, and pays him $100 at a time. */
const { chromium } = require('playwright');
const base = process.argv[2];
const say = (ok, what, more) => console.log((ok ? 'ok    ' : 'FAIL  ') + what + (ok || more === undefined ? '' : '\n      ' + JSON.stringify(more).slice(0, 500)));
(async () => {
    const b = await chromium.launch(), errors = [], ctx = await b.newContext({ viewport: { width: 390, height: 844 }, serviceWorkers: 'block' });
    const p = await ctx.newPage();
    p.on('pageerror', (e) => { if (!/ViewTransition|Transition was/.test(String(e))) { errors.push(p.url() + ' ' + e); } });
    await p.goto(base + '/login.php'); await p.fill('[name=username]', 'player1'); await p.fill('[name=password]', 'playerpass1');
    await p.press('[name=password]', 'Enter'); await p.waitForURL(/loggedin|index/);
    const press = async () => { await p.fill('#amt-amount', '100'); await p.click('.loan-form button.big'); };
    const cash = async () => { const c = await ctx.newPage(); await c.goto(base + '/bars.php'); const t = await c.textContent('.wallet [data-live=money]'); await c.close(); return parseInt(t.replace(/\D/g, ''), 10); };
    const box = (words) => p.waitForFunction((w) => { const n = document.querySelector('.lost'); return n && n.textContent.includes(w); }, words, { timeout: 15000 }).then(() => true, () => false);
    const card = () => p.waitForSelector('.page .outcome', { timeout: 15000 }).then((n) => n.textContent(), () => '');
    const isPost = (r) => r.method() === 'POST';
    let posts = 0;

    // it arrived, and the answer was lost
    await p.goto(base + '/loanshark.php');
    let had = await cash();
    await p.goto(base + '/loanshark.php');
    await p.route('**/loanshark.php*', async (route) => { if (!isPost(route.request())) { return route.continue(); } posts++; await route.fetch(); return route.abort('connectionreset'); });
    await press();
    let said = await card();
    say(/\$100/.test(said) && !(await p.$('.lost')), 'it arrived and the answer was lost: the player is shown the card it made', said);
    say(posts === 1 && await cash() === had - 100, 'and it was paid once, with nothing sent again', [posts, had, await cash()]);

    // it never arrived
    await p.unroute('**/loanshark.php*'); posts = 0; had -= 100;
    await p.goto(base + '/loanshark.php');
    await p.route('**/loanshark.php*', (route) => { if (!isPost(route.request())) { return route.continue(); } posts++; return route.abort('internetdisconnected'); });
    await press();
    say(await box('It never arrived') && await box('nothing was taken'), 'it never arrived: that is what the player is told', await p.evaluate(() => (document.querySelector('.lost') || {}).textContent));
    say(posts === 1 && await cash() === had, 'and it is not sent again by itself', posts);
    await p.unroute('**/loanshark.php*');
    await p.focus('.lost button'); await p.keyboard.press('Enter');
    said = await card();
    say(/\$100/.test(said) && await cash() === had - 100, 'one button sends it, once, when the player says so', said);
    had -= 100;

    // nothing gets through at all, and then the signal comes back; another press meanwhile is not sent
    await p.goto(base + '/loanshark.php');
    let dead = true, asked = 0; posts = 0;
    await p.route(/loanshark\.php|sent\.php/, (route) => { const r = route.request(); if (!isPost(r)) { return route.continue(); } if (/sent/.test(r.url())) { asked++; } else { posts++; } return dead ? route.abort('internetdisconnected') : route.continue(); });
    await press();
    say(await box('No signal') && await box('not sent again by itself'), 'with no signal at all the player is told that nobody knows yet');
    await p.click('.loan-form button.big');
    await p.waitForTimeout(300);
    say(posts === 1, 'and until they know, a second press goes nowhere', posts);
    dead = false;
    await p.evaluate(() => window.dispatchEvent(new Event('online')));
    say(await box('It never arrived') && await cash() === had, 'when the signal is back they are told', asked);
    await p.unroute(/loanshark\.php|sent\.php/);

    // the page is loaded again before anybody answered
    await p.goto(base + '/loanshark.php');
    await p.route('**/loanshark.php*', async (route) => { if (!isPost(route.request())) { return route.continue(); } await route.fetch(); });
    await press();
    await p.waitForTimeout(1200);
    const held = !(await p.$('.page .outcome'));                 // nobody has answered yet
    await p.goto(base + '/index.php');
    said = held ? await card() : 'answered too soon';
    say(/\$100/.test(said) && await cash() === had - 100, 'after loading a page afresh the last press is still accounted for', said);
    await p.reload();
    await p.waitForTimeout(500);
    say(!(await p.$('.lost')) && !(await p.$('.page .outcome')), 'and only once');
    await p.unroute('**/loanshark.php*');

    // the bars
    const reach = await p.$$eval('.meters .meter', (all) => all.map((a) => { const r = a.getBoundingClientRect(); return [a.tagName, Math.round(r.height), a.querySelector('em').getBoundingClientRect().width > 0, a.scrollWidth <= a.clientWidth + 1]; }));
    say(reach.length === 5 && reach.every((r) => r[0] === 'A' && r[1] >= 44 && r[2] && r[3]), 'on a phone each bar shows its figure, fits, and is large enough to press', reach);
    const here = p.url();
    await p.click('.m-brave'); await p.waitForSelector('dialog[open] #refills li');
    say(p.url() === here && /^Brave/.test(await p.textContent('dialog #refills li')), 'the brave bar opens a box to fill it, over the page there was');
    const fill = p.locator('dialog #refills form button:not([disabled])');
    if (await fill.count()) { await fill.first().click(); await p.waitForSelector('dialog [data-outcome=win]'); }
    say(p.url() === here, 'and filling one stays there');
    await p.click('dialog .rf-more'); await p.waitForURL(/bars\.php\?b=/); await p.waitForSelector('.dials');
    say(await p.locator('dialog[open]').count() === 0, 'and from there to what each is for');
    await p.click('.m-exp'); await p.waitForURL(/bars\.php\?b=exp/); await p.waitForFunction(() => /^EXP/.test(document.querySelector('.dials li:first-child h4').textContent));
    say(true, 'a bar that cannot be filled leads there at once');
    say(errors.length === 0, 'no script broke', errors);
    await b.close();
})().catch((e) => { say(false, 'the browser part ran to the end', String(e)); process.exit(1); });
