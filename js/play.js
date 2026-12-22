/* MCCodes engine v4: forms marked data-play act without leaving the page.
   The form is sent in the background; the server answers with the page as usual; its content and the player card are
   put in place and the outcome is played. If anything goes wrong the form is simply sent the ordinary way. */
(function () {
    'use strict';
    // calm: the device asks for less motion, or the player does (app.php)
    var calm = document.documentElement.classList.contains('calm') || !!window.matchMedia && matchMedia('(prefers-reduced-motion:reduce)').matches;
    var busy = false;

    // The pages are ISO-8859-1. A browser's own form posting uses that; do the same here, or accents arrive broken.
    var CP1252 = '\u20ac\u0081\u201a\u0192\u201e\u2026\u2020\u2021\u02c6\u2030\u0160\u2039\u0152\u008d\u017d\u008f\u0090\u2018\u2019\u201c\u201d\u2022\u2013\u2014\u02dc\u2122\u0161\u203a\u0153\u009d\u017e\u0178';
    function enc(text) {
        var out = '';
        Array.from(String(text).replace(/\r?\n/g, '\r\n')).forEach(function (ch) {
            var n = ch.codePointAt(0), i = CP1252.indexOf(ch);
            if (i >= 0) { n = 128 + i; }
            if (n > 255) { out += encodeURIComponent('&#' + n + ';'); }
            else if (/[A-Za-z0-9_.~-]/.test(ch)) { out += ch; }
            else { out += '%' + (n < 16 ? '0' : '') + n.toString(16).toUpperCase(); }
        });
        return out;
    }
    function body(form, button) {
        var pairs = [];
        new FormData(form).forEach(function (v, k) { if (typeof v === 'string') { pairs.push(enc(k) + '=' + enc(v)); } });
        if (button && button.name) { pairs.push(enc(button.name) + '=' + enc(button.value)); }
        return pairs.join('&');
    }

    // ---- sound: a few short tones made on the spot, off until the player turns it on
    var audio = null;
    function soundOn() { try { return localStorage.getItem('mcc-sound') === '1'; } catch (e) { return false; } }
    function tone(freq, at, len, type, vol) {
        var o = audio.createOscillator(), g = audio.createGain(), t = audio.currentTime + at;
        o.type = type; o.frequency.value = freq;
        g.gain.setValueAtTime(vol, t); g.gain.exponentialRampToValueAtTime(0.0001, t + len);
        o.connect(g); g.connect(audio.destination); o.start(t); o.stop(t + len);
    }
    function play(kind) {
        if (navigator.vibrate && !calm) { try { navigator.vibrate(kind === 'lose' ? [40, 40, 60] : kind === 'jackpot' ? [20, 30, 20, 30, 60] : 14); } catch (e) { /* not allowed yet */ } }
        if (!soundOn()) { return; }
        try {
            audio = audio || new (window.AudioContext || window.webkitAudioContext)();
            if (kind === 'win') { tone(523, 0, .12, 'triangle', .12); tone(784, .08, .2, 'triangle', .12); }
            else if (kind === 'jackpot') { [523, 659, 784, 1047].forEach(function (f, i) { tone(f, i * .08, .26, 'triangle', .13); }); }
            else if (kind === 'lose') { tone(196, 0, .18, 'sawtooth', .06); tone(131, .12, .3, 'sawtooth', .06); }
            else if (kind === 'hit') { tone(90, 0, .12, 'square', .1); }
            else { tone(440, 0, .08, 'sine', .08); }
        } catch (e) { /* no sound here */ }
    }

    // ---- the outcome
    function celebrate(root) {
        var card = root.querySelector('[data-outcome]');
        if (!card) { return; }
        card.classList.add('fresh');
        play(card.getAttribute('data-outcome'));
        var box = card.getBoundingClientRect(), top = window.innerWidth <= 900 ? 110 : 20;
        if (box.top < top || box.top > window.innerHeight - 140) { window.scrollTo({ top: box.top + window.scrollY - top - 10, behavior: calm ? 'auto' : 'smooth' }); }
    }

    function swap(html, url) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var now = document.querySelector('.page'), next = doc.querySelector('.page');
        if (!now || !next) { return false; }
        // keep the player's place: what had the focus, and which <details> were open
        var focus = document.activeElement && now.contains(document.activeElement) ? document.activeElement.id : '';
        var open = Array.from(now.querySelectorAll('details[id][open]')).map(function (d) { return d.id; });
        var card = next.querySelector('[data-outcome]');
        if (card) { card.removeAttribute('role'); }            // js/shell/go.js reads the outcome out, once
        now.replaceChildren.apply(now, Array.from(document.importNode(next, true).childNodes));
        open.forEach(function (id) { var d = document.getElementById(id); if (d) { d.open = true; } });
        if (focus && document.getElementById(focus)) { document.getElementById(focus).focus({ preventScroll: true }); }
        figures(doc);
        now.classList.add('swapped');
        celebrate(now);
        document.dispatchEvent(new CustomEvent('mcc:swap', { detail: { root: now, url: url } }));
        return true;
    }

    /** The player card and the notices, from a page the server has just made. */
    function figures(doc) {
        ['.player .wallet', '.player .meters', '.notices', '.player .who'].forEach(function (sel) {
            var a = document.querySelector(sel), b = doc.querySelector(sel);
            if (!a || !b) { return; }
            if (sel === '.player .meters') {                    // move the bars rather than replace them, so they slide
                b.querySelectorAll('[data-live-bar]').forEach(function (n) {
                    var m = a.querySelector('[data-live-bar="' + n.getAttribute('data-live-bar') + '"]');
                    if (m) { m.querySelector('em').textContent = n.querySelector('em').textContent; m.querySelector('i').setAttribute('style', n.querySelector('i').getAttribute('style')); }
                });
                return;
            }
            var before = a.textContent;
            a.replaceChildren.apply(a, Array.from(document.importNode(b, true).childNodes));
            if (sel === '.player .wallet' && before !== a.textContent) { a.classList.remove('live-changed'); void a.offsetWidth; a.classList.add('live-changed'); }
        });
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (e.defaultPrevented || !form.matches || !form.matches('form[data-play]') || !window.fetch) { return; }
        e.preventDefault();
        if (busy) { return; }
        busy = true;
        var at = MCC.place, button = e.submitter, url = form.getAttribute('action') || location.href, sent = false;
        form.classList.add('sending');
        fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-MCC-Play': '1' }, body: body(form, button) })
            .then(function (r) {
                sent = true;
                if (r.redirected && !/text\/html/.test(r.headers.get('Content-Type') || '')) { throw new Error('moved'); }
                return r.arrayBuffer().then(function (b) { return { html: new TextDecoder('windows-1252').decode(b), url: r.url }; });
            })
            .then(function (r) {
                if (at !== MCC.place) { away(r.html); return; }
                if (!swap(r.html, r.url)) { throw new Error('no page'); }
            })
            .catch(function () {
                if (at !== MCC.place) { return; }
                // It may already have happened, so never send it twice: show the page afresh instead.
                if (sent) { location.reload(); } else { form.classList.remove('sending'); note('No connection. Nothing was sent.'); }
            })
            .finally(function () { busy = false; form.classList.remove('sending'); });
    });

    /** The answer came after the player had gone to another page: say what happened, and leave that page alone. */
    function away(html) {
        var doc = new DOMParser().parseFromString(html, 'text/html'), said = doc.querySelector('[data-outcome] h4');
        figures(doc);
        if (said) { note(said.textContent); }
    }

    function note(text) {
        var t = document.createElement('div');
        t.className = 'toast'; t.setAttribute('role', 'status'); t.textContent = text;
        document.body.appendChild(t);
        setTimeout(function () { t.remove(); }, 3500);
    }

    /** Load a page's content in place of this one's: for live pages that refresh themselves. */
    function refresh(url) {
        if (busy) { return Promise.resolve(false); }
        var at = MCC.place;
        return fetch(url || location.href, { credentials: 'same-origin' }).then(function (r) { return r.ok ? r.arrayBuffer() : null; })
            .then(function (b) { return b && !busy && at === MCC.place ? swap(new TextDecoder('windows-1252').decode(b), url || location.href) : false; }).catch(function () { return false; });
    }

    // the sound switch in the menu
    function label() { document.querySelectorAll('[data-sound]').forEach(function (b) { b.setAttribute('aria-pressed', soundOn() ? 'true' : 'false'); var s = b.querySelector('span'); if (s) { s.textContent = soundOn() ? 'Sound on' : 'Sound off'; } }); }
    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('[data-sound]');
        if (!b) { return; }
        try { localStorage.setItem('mcc-sound', soundOn() ? '0' : '1'); } catch (x) { /* private window */ }
        label(); play('win');
    });
    label();

    // clocks: <time data-left="90"> counts down, and the page refreshes itself at zero if it has data-reload
    setInterval(function () {
        document.querySelectorAll('[data-left]').forEach(function (el) {
            var n = parseInt(el.getAttribute('data-left'), 10);
            if (!(n > 0)) { return; }
            n -= 1; el.setAttribute('data-left', String(n));
            var h = Math.floor(n / 3600), m = Math.floor(n % 3600 / 60), s = n % 60;
            el.textContent = (h ? h + ':' + (m < 10 ? '0' : '') : '') + m + ':' + (s < 10 ? '0' : '') + s;
            if (n === 0 && el.hasAttribute('data-reload')) { refresh(); }
        });
    }, 1000);

    // `place` goes up each time js/shell/go.js puts another page in place of this one: an answer meant for the old page is then dropped
    window.MCC = { play: play, refresh: refresh, note: note, swap: swap, enc: enc, calm: calm, place: 0, figures: figures, busy: function () { return busy; } };
})();
