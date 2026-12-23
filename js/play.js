/* LMCodes: forms marked data-play act without leaving the page.
   The form is sent in the background; the server answers with the page as usual; its content and the player card are
   put in place and the outcome is played. Every press has a number the server deals with once (engine/mods/Press.php). When
   no answer comes, js/lost.js finds out what became of it: it is never sent again without being asked. */
(function () {
    'use strict';
    // calm: the device asks for less motion, or the player does (app.php). Asked each time: it can change while the page is open
    var less = window.matchMedia ? matchMedia('(prefers-reduced-motion:reduce)') : { matches: false };
    var still = { get matches() { return less.matches || document.documentElement.classList.contains('calm'); } };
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

    // ---- feel: a tap on phones that can, and a sound for players who have turned it on (js/shell/sound.js). Both only ever
    // go with something the page also says.
    var canTap = !!navigator.vibrate && !!window.matchMedia && matchMedia('(pointer:coarse)').matches;
    var TAPS = { win: 14, lose: [30, 40, 45], jackpot: [16, 40, 16, 40, 45], level: [20, 50, 40], medal: [22, 60, 30], best: [14, 40, 22], message: 10, hit: 22, stamp: 18, info: 8, card: 6, coin: 6 };
    /** Whether taps are on; give it true or false to change that. With reduced motion they are off until asked for. */
    function taps(want) {
        try {
            if (want !== undefined) { localStorage.setItem('mcc-taps', want ? '1' : '0'); }
            var kept = localStorage.getItem('mcc-taps');
            return kept === null ? !still.matches : kept === '1';
        } catch (e) { return !still.matches; }
    }
    function tap(kind) { if (canTap && taps()) { try { navigator.vibrate(TAPS[kind] || 8); } catch (e) { /* not allowed yet */ } } }
    function play(kind) { tap(kind); if (window.MCC && MCC.sound) { MCC.sound.effect(kind); } }

    /** Figures count up to what they are, over about half a second. A screen reader is given the finished figure, once. */
    function roll(el, from, to, write, ms) {
        if (still.matches || document.hidden || from === to || !window.requestAnimationFrame) { return; }
        var end = el.textContent, last = null, began = null, said = document.createElement('span'), shown = document.createElement('span');
        el.style.minWidth = Math.ceil(el.getBoundingClientRect().width) + 'px';                  // so nothing beside it moves
        said.className = 'sr'; said.textContent = end; shown.setAttribute('aria-hidden', 'true');
        el.replaceChildren(said, shown);
        function step(t) {
            if (!el.isConnected || shown.parentNode !== el || (last !== null && shown.textContent !== last)) { return; }     // something newer has been written here
            began = began === null ? t : began;
            var x = Math.min(1, (t - began) / (ms || 560));
            last = x < 1 ? write(from + (to - from) * (1 - Math.pow(1 - x, 3))) : end;
            shown.textContent = last;
            if (x < 1) { requestAnimationFrame(step); } else { el.textContent = end; el.style.minWidth = ''; }
        }
        shown.textContent = last = write(from);
        requestAnimationFrame(step);
    }
    function commas(n, places) { var p = n.toFixed(places).split('.'); return p[0].replace(/\B(?=(\d{3})+$)/g, ',') + (p[1] ? '.' + p[1] : ''); }
    function figure(text) { var m = /\d[\d,]*(\.\d+)?/.exec(text); return m ? { n: parseFloat(m[0].replace(/,/g, '')), places: m[1] ? m[1].length - 1 : 0, before: text.slice(0, m.index), after: text.slice(m.index + m[0].length) } : null; }
    function countTo(el, from, ms) {
        var f = el && figure(el.textContent);
        if (f && Math.abs(f.n - (from || 0)) >= (f.places ? .5 : 5)) { roll(el, from || 0, f.n, function (n) { return f.before + commas(n, f.places) + f.after; }, ms); }
    }

    // ---- the outcome
    function celebrate(root) {
        var card = root.querySelector('[data-outcome]');
        if (!card) { return; }
        var box = card.getBoundingClientRect(), top = window.innerWidth <= 900 ? 110 : 20;
        if (box.top < top || box.top > window.innerHeight - 140) { window.scrollTo({ top: box.top + window.scrollY - top - 10, behavior: still.matches ? 'auto' : 'smooth' }); }
        return function () {
            card.classList.add('fresh');
            // the player's own best sounds larger than a win and takes longer to count; a medal follows the result that won it (engine/mods/Moments.php)
            var kind = card.getAttribute('data-outcome'), best = kind === 'win' && root.querySelector('.mo-best'), pin = root.querySelector('.mo-medal');
            play(best ? 'best' : kind);
            if (pin && pin !== card) { setTimeout(function () { if (pin.isConnected) { play('medal'); } }, 750); }
            card.querySelectorAll('.gain:not(.g-item) > span').forEach(function (s) { countTo(s, 0, best ? 1150 : 0); });
        };
    }
    // a card that was waiting on the page the player has just gone to
    document.addEventListener('mcc:swap', function (e) {
        var card = e.detail.nav && e.detail.root.querySelector('.moment');
        if (card) { play(card.getAttribute('data-outcome')); }
    });
    /** Where a page plays something back first (a fight, blow by blow), the result waits for the end of it. */
    function whenDone(root, then) {
        var busyPart = root.querySelector('.playing');
        if (!busyPart || !window.MutationObserver) { then(); return; }
        var eye = new MutationObserver(function () { if (!busyPart.isConnected || !busyPart.classList.contains('playing')) { eye.disconnect(); if (busyPart.isConnected) { then(); } } });
        eye.observe(busyPart, { attributes: true, attributeFilter: ['class'] });
    }

    // ---- a level, and news: noticed by comparing with what this tab last knew, so they are told once, whichever page it was on
    function kept(key, now) {
        var who = document.querySelector('.player .avatar'), id = who ? who.getAttribute('href') : '', old = null;
        try { old = JSON.parse(sessionStorage.getItem('mcc-seen-' + key) || 'null'); sessionStorage.setItem('mcc-seen-' + key, JSON.stringify([id, now])); } catch (e) { /* private window */ }
        return old && old[0] === id ? old[1] : now;
    }
    function levelled() {
        var el = document.querySelector('.player [data-live="level"]'), now = el ? parseInt(el.textContent, 10) : 0;
        if (!now) { return; }
        var up = now - kept('level', now);
        if (up <= 0 || document.querySelector('.mo-medal')) { return; }      // one card at a time: the level has its own on the next page
        setTimeout(function () { play('level'); }, document.querySelector('.outcome.fresh') ? 750 : 60);
        if (document.querySelector('.lvup')) { return; }     // the page itself says it, larger (engine/mods/LevelUp.php)
        var card = document.createElement('div'), n = document.createElement('b'), p = document.createElement('p'), old = document.querySelector('.level-up');
        if (old) { old.remove(); }
        card.className = 'level-up'; card.setAttribute('role', 'status');
        n.textContent = 'Level ' + now;
        p.textContent = 'Energy and brave +' + 2 * up + ', health +' + 50 * up + '.';       // what check_level() gives
        card.append(n, p);
        document.body.append(card);
        card.addEventListener('click', function () { card.remove(); });
        setTimeout(function () { card.remove(); }, 6000);
    }
    function news(key, n) { if (n > kept(key, n)) { play('message'); } }
    document.addEventListener('mcc:live', function (e) {
        var d = e.detail && e.detail.notifications;
        if (d && d.total !== undefined) { news('bell', d.total); }
        if (e.detail && e.detail.level) { setTimeout(levelled, 0); }                          // once js/live.js has written it
    });
    document.addEventListener('DOMContentLoaded', function () {                              // by then the sound switch is there too
        var bell = document.querySelector('#mcc-bell .bell-n'), phone = document.querySelector('.side a[href="phone.php"] .nav-badge');
        if (bell) { news('bell', bell.hidden ? 0 : parseInt(bell.textContent, 10) || 0); }
        news('phone', phone ? parseInt(phone.textContent, 10) || 0 : 0);
        levelled();
    });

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
        var tell = celebrate(now);
        document.dispatchEvent(new CustomEvent('mcc:swap', { detail: { root: now, url: url, doc: doc } }));
        if (tell) { whenDone(now, tell); }
        levelled();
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
            var before = a.textContent, was = {};
            a.querySelectorAll('[data-live]').forEach(function (n) { was[n.getAttribute('data-live')] = figure(n.textContent); });
            a.replaceChildren.apply(a, Array.from(document.importNode(b, true).childNodes));
            if (sel === '.player .wallet' && before !== a.textContent) { a.classList.remove('live-changed'); void a.offsetWidth; a.classList.add('live-changed'); }
            if (sel === '.player .wallet') { a.querySelectorAll('[data-live]').forEach(function (n) { var f = was[n.getAttribute('data-live')]; if (f) { countTo(n, f.n); } }); }
        });
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (e.defaultPrevented || !form.matches || !form.matches('form[data-play]') || !window.fetch) { return; }
        e.preventDefault();
        if (busy) { lost(null); return; }
        post(form, form.getAttribute('action') || location.href, body(form, e.submitter));
    });

    function post(form, url, data) {
        busy = true;
        var at = MCC.place, n = '', whole = false, stop = window.AbortController ? new AbortController() : null;
        while (n.length < 24) { n += Math.random().toString(36).slice(2); }
        n = n.slice(0, 24);
        keep(n);
        form.classList.add('sending');
        var late = setTimeout(function () { if (stop) { stop.abort(); } }, 25000);
        fetch(url, { method: 'POST', credentials: 'same-origin', signal: stop ? stop.signal : undefined, headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-MCC-Play': '1', 'X-MCC-Press': n }, body: data })
            .then(function (r) {
                if (r.status >= 500) { throw new Error('broke'); }
                if (r.redirected && !/text\/html/.test(r.headers.get('Content-Type') || '')) { throw new Error('moved'); }
                return r.arrayBuffer().then(function (b) { return { html: new TextDecoder('windows-1252').decode(b), url: r.url }; });
            })
            .then(function (r) {
                whole = true; settled();
                if (at !== MCC.place) { away(r.html); return; }
                if (!swap(r.html, r.url)) { throw new Error('no page'); }
            })
            .catch(function () {
                form.classList.remove('sending');
                // answered, but not with a page of the game: show things afresh. Not answered: find out, and until then nothing else is pressed
                if (whole) { if (at === MCC.place) { location.reload(); } } else { lost({ n: n, place: at, page: location.href, again: function () { post(form, url, data); } }); }
            })
            .finally(function () { clearTimeout(late); form.classList.remove('sending'); });
    }

    // ---- the press nobody has answered yet, remembered by this tab in case the page is loaded again
    function who() { var a = document.querySelector('.player .avatar'); return a ? a.getAttribute('href') : ''; }
    function keep(n) { try { if (n) { sessionStorage.setItem('mcc-press', JSON.stringify([who(), n, Date.now()])); } else { sessionStorage.removeItem('mcc-press'); } } catch (e) { /* private window */ } }
    function settled() { busy = false; keep(''); }
    function lost(press) {
        if (MCC.lost) { MCC.lost(press); return; }
        var f = (document.body.getAttribute('data-lost') || '').split(' '), s = document.createElement('script'), l = document.createElement('link');
        if (!press) { return; }
        l.rel = 'stylesheet'; l.href = f[1]; l.setAttribute('data-pack', ''); s.src = f[0];
        s.onload = function () { MCC.lost(press); };
        s.onerror = function () { s.remove(); l.remove(); note('No signal. Nobody knows yet whether that counted: wait.'); setTimeout(function () { lost(press); }, 3000); };
        document.head.append(l, s);
    }
    try {
        var left = JSON.parse(sessionStorage.getItem('mcc-press') || 'null');
        if (left && left[0] === who() && Date.now() - left[2] < 15e5) { busy = true; setTimeout(function () { lost({ n: left[1], old: true }); }); } else { keep(''); }
    } catch (e) { /* private window */ }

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
    window.MCC = { play: play, tap: tap, taps: taps, canTap: canTap, count: countTo, refresh: refresh, note: note, swap: swap, settled: settled, enc: enc, place: 0, figures: figures, busy: function () { return busy; }, get calm() { return still.matches; } };
    document.addEventListener('mcc:swap', function (e) { if (e.detail.nav) { levelled(); } });
})();
