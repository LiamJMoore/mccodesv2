/* LMCodes: a table at the card rooms keeps itself up to date (cardroom_live.php). It asks again when the server says something is
   due, not while the tab is hidden, and gets an empty answer when nothing has happened. Moves go the same way. */
(function () {
    'use strict';
    var timer = 0, busy = false, folds = '', calm = window.matchMedia && matchMedia('(prefers-reduced-motion:reduce)').matches;
    function table() { return document.getElementById('tb'); }
    function num(el, k) { return parseInt(el.getAttribute('data-' + k), 10) || 0; }

    function dress(root) {
        // what needs a script is hidden until there is one
        root.querySelectorAll('.tb-sets,.tb-slide,.tb-pre').forEach(function (el) { el.hidden = false; });
        size(root.querySelector('#tb-to'));
        var pre = root.querySelector('#tb-pre');
        if (pre) { pre.checked = folds === pre.value; }
    }
    function size(input) {
        if (!input || input.type !== 'number') { return; }
        var form = input.form, slide = form.querySelector('.tb-slide'), go = form.querySelector('[data-raise]');
        var n = Math.max(+input.min, Math.min(+input.max, parseInt(input.value, 10) || 0));
        if (slide) { slide.value = n; }
        if (go) { go.innerHTML = ''; go.append(go.getAttribute('data-raise') + ' ', Object.assign(document.createElement('span'), { textContent: (go.getAttribute('data-in') || '') + n.toLocaleString('en-US') })); }
        form.querySelectorAll('[data-to]').forEach(function (b) { b.setAttribute('aria-pressed', +b.getAttribute('data-to') === n ? 'true' : 'false'); });
    }

    function put(html) {
        var old = table(), box = document.createElement('div');
        box.innerHTML = html;
        var now = box.querySelector('#tb'), why = box.querySelector('.tb-why');
        if (!old || !now) { return; }
        var open = Array.from(old.querySelectorAll('details[open]')).map(function (d) { return d.id; });
        var to = old.querySelector('#tb-to'), was = num(old, 'tn'), id = document.activeElement && old.contains(document.activeElement) ? document.activeElement.id : '';
        open.forEach(function (i) { var d = now.querySelector('#' + i); if (d) { d.open = true; } });
        if (to && was && was === num(now, 'tn') && now.querySelector('#tb-to')) { now.querySelector('#tb-to').value = to.value; }
        var y = window.scrollY;
        old.replaceWith(now);
        dress(now);
        if (window.scrollY !== y) { window.scrollTo(0, y); }
        if (id && document.getElementById(id)) { document.getElementById(id).focus({ preventScroll: true }); }
        if (why && window.MCC) { window.MCC.note(why.textContent); }
        if (num(now, 'tn') && num(now, 'tn') !== was) {
            var hand = now.querySelector('.tb-act'), pass = hand && (hand.querySelector('[value=check]') || hand.querySelector('[value=fold]'));
            if (folds !== '' && pass) { folds = ''; pass.click(); return; }
            if (navigator.vibrate && !calm) { try { navigator.vibrate(20); } catch (e) { /* not allowed yet */ } }
            document.title = document.title.replace(/^(Your move: )?/, 'Your move: ');
        } else if (!num(now, 'tn')) { document.title = document.title.replace(/^Your move: /, ''); }
        if (now.querySelector('.tb-seat.me.out') || !now.querySelector('#tb-pre')) { if (!num(now, 'tn')) { folds = ''; } }
    }

    function ask(form, button) {
        var tb = table();
        if (!tb || busy) { return; }
        busy = true; clearTimeout(timer);
        var send = { credentials: 'same-origin' }, next = 0;
        if (form) {
            var pairs = [];
            new FormData(form).forEach(function (v, k) { pairs.push(window.MCC.enc(k) + '=' + window.MCC.enc(v)); });
            if (button && button.name) { pairs.push(button.name + '=' + window.MCC.enc(button.value)); }
            send.method = 'POST'; send.body = pairs.join('&'); send.headers = { 'Content-Type': 'application/x-www-form-urlencoded' };
            tb.classList.add('sent');
        }
        fetch('cardroom_live.php?table=' + num(tb, 'id') + '&step=' + num(tb, 'step'), send).then(function (r) {
            if (r.status === 204) { next = 1200; return null; }
            if (!r.ok) { throw new Error(String(r.status)); }
            return r.arrayBuffer();
        }).then(function (b) {
            busy = false;
            if (b) { put(new TextDecoder('windows-1252').decode(b)); }
            // out of the chair, by the clock or the house: the page has something to say about it
            if (b && table() && tb.querySelector('.tb-seat.me') && !table().querySelector('.tb-seat.me')) { window.MCC.refresh(location.pathname + '?table=' + num(table(), 'id')); return; }
            wait(next);
        }).catch(function (e) {
            busy = false; tb.classList.remove('sent');
            if (form && window.MCC) { window.MCC.note('No connection. Look at the table before you try again.'); }
            wait(/^4/.test(e.message) ? 60000 : 4000);
        });
    }
    function wait(ms) {
        clearTimeout(timer);
        var tb = table();
        if (!tb || document.hidden) { return; }
        timer = setTimeout(function () { ask(); }, ms || num(tb, 'wait') || 2000);
    }

    document.addEventListener('submit', function (e) {
        if (!e.target.matches || !e.target.matches('form[data-act]') || !window.fetch || !window.MCC) { return; }
        e.preventDefault(); e.stopPropagation();
        if (busy) {                                            // a look at the table is on its way back: send the move after it
            var f = e.target, b = e.submitter, n = 0, again = setInterval(function () { if (!busy || ++n > 30) { clearInterval(again); if (!busy && document.contains(f)) { ask(f, b); } } }, 60);
            return;
        }
        ask(e.target, e.submitter);
    }, true);
    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('#tb [data-to]');
        if (b) { var i = b.form.querySelector('#tb-to'); i.value = b.getAttribute('data-to'); size(i); }
    });
    document.addEventListener('input', function (e) {
        if (e.target.matches('.tb-slide')) {
            var i = e.target.form.querySelector('#tb-to'), v = +e.target.value;
            i.value = v + +e.target.step > +e.target.max ? e.target.max : v; size(i);
        } else if (e.target.id === 'tb-to') { size(e.target); }
    });
    document.addEventListener('change', function (e) {
        if (e.target.id === 'tb-pre') { folds = e.target.checked ? e.target.value : ''; }
        if (e.target.id === 'tb-to') { e.target.value = Math.max(+e.target.min, Math.min(+e.target.max, parseInt(e.target.value, 10) || 0)); size(e.target); }
    });
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { ask(); } else { clearTimeout(timer); } });
    // a phone has just room for the felt and the buttons: bring them together
    function frame() {
        var felt = document.querySelector('#tb .tb-felt'), seen = document.querySelector('.outcome,.cr-marker');
        if (felt && !seen && window.innerWidth < 761) { felt.scrollIntoView({ block: 'start', behavior: calm ? 'auto' : 'smooth' }); }
    }
    // the hour of a called game by the reader's own clock, where that is not the city's
    function hours() {
        document.querySelectorAll('.cg [data-when]').forEach(function (b) {
            var d = new Date(num(b, 'when') * 1000), here = ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2);
            if (here !== b.textContent && !b.parentNode.querySelector('em')) { b.after(Object.assign(document.createElement('em'), { textContent: here + ' where you are' })); }
        });
    }
    document.addEventListener('mcc:swap', function () { hours(); if (table()) { dress(table()); setTimeout(frame, 60); } wait(); });
    hours();
    if (table()) { dress(table()); frame(); }
    wait();
})();
