/* LMCodes: links put the next page in place of this one instead of loading everything again.
   What a page needs to know:
     mcc:leave  is sent on the document just before the page goes; stop whatever you started from a callback
     mcc:swap   is sent when the new one is in place, with detail.nav true (after an action, on the same page, it is not set)
   A script in js/page/ starts afresh every time its page is opened, exactly as with a full load. The listeners it put on
   document and window and the intervals it set as it started are taken down here when the player leaves, so it need not
   do that itself. Keep it inside a function: it runs more than once.
   Whenever anything is unusual (a file, an error page, a staff page, a new version of the game) the link is followed the
   ordinary way. With no JavaScript every link is an ordinary link. */
(function () {
    'use strict';
    var MCC = window.MCC, body = document.body, html = document.documentElement;
    if (!MCC || !window.fetch || !history.pushState || !window.AbortController || !document.querySelector('.main .page')) { return; }
    var AHEAD = (body.getAttribute('data-ahead') || '').split(' '), WHOLE = (body.getAttribute('data-whole') || '').split(' ');
    var FRESH = 8000, KEEP = 8;                 // ms a page fetched ahead may be used for; pages kept for the back button
    var base = location.pathname.replace(/[^/]*$/, ''), kept = [], ahead = {}, asked = null, old = false, said = document.getElementById('mcc-say');

    // ---- a page's own script: what it starts is taken down when the page goes
    var own = new AbortController(), ticks = [];
    function byPage() { var s = document.currentScript; return !!s && /js\/page\//.test(s.getAttribute('src') || ''); }
    [document, window].forEach(function (t) {
        var add = t.addEventListener;
        t.addEventListener = function (type, fn, opt) {
            if (byPage()) {
                if ((type === 'load' || type === 'DOMContentLoaded') && document.readyState === 'complete') { setTimeout(function () { fn.call(t, new Event(type)); }); return; }
                opt = Object.assign({}, typeof opt === 'object' ? opt : { capture: !!opt });
                opt.signal = opt.signal || own.signal;
            }
            add.call(t, type, fn, opt);
        };
    });
    var every = window.setInterval;
    window.setInterval = function () { var id = every.apply(window, arguments); if (byPage()) { ticks.push(id); } return id; };
    // a page that tidies its address must not lose its place in the history
    var write = history.replaceState;
    history.replaceState = function (state, title, url) { write.call(history, state || history.state, title, url === undefined ? null : url); };

    function pack(doc) { return Array.from(doc.querySelectorAll('[data-pack]')).map(function (n) { return n.getAttribute('src') || n.getAttribute('href'); }).join(); }
    var version = pack(document);
    function key() { return Date.now().toString(36) + Math.random().toString(36).slice(2, 6); }
    function stamp(y) { history.replaceState({ k: (history.state || {}).k || key(), y: y === undefined ? Math.round(scrollY) : y }, ''); }
    function name(url) { return url.pathname.slice(base.length).replace(/\.php$/, ''); }

    /** The address a link leads to, if it is one that can be put in place; otherwise null. */
    function inside(a) {
        var url;
        if (!a || !a.href || a.target && a.target !== '_self' || a.hasAttribute('download') || a.hasAttribute('data-whole')) { return null; }
        try { url = new URL(a.href); } catch (e) { return null; }
        if (url.origin !== location.origin || url.pathname.indexOf(base) !== 0 || !/^[a-z_0-9]+\.php$/.test(url.pathname.slice(base.length))) { return null; }
        // a link with a token in it does something: follow it once, the plain way. The same goes for staff pages.
        if (/[?&](tk|verf|code)=/.test(url.search) || /^staff/.test(name(url)) || WHOLE.indexOf(name(url)) >= 0) { return null; }
        return url;
    }

    function read(url, early, signal) {
        return fetch(url, { credentials: 'same-origin', signal: signal, headers: early ? { 'X-MCC-Ahead': '1' } : {} }).then(function (r) {
            if (r.status === 204 || !/text\/html/.test(r.headers.get('Content-Type') || '')) { throw new Error('not a page'); }
            var at = Date.now();
            return r.arrayBuffer().then(function (b) {
                return { doc: new DOMParser().parseFromString(new TextDecoder('windows-1252').decode(b), 'text/html'), url: r.url, at: at };
            });
        });
    }

    /** Whether this page can stand in place of the one on the screen. */
    function fits(doc) {
        var main = doc.querySelector('.main'), here = document.querySelector('.main');
        return main && main.querySelector('.page') && doc.querySelector('.side-nav') && !main.classList.contains('staff') && !here.classList.contains('staff') && pack(doc) === version
            && Array.from(doc.scripts).every(function (s) { return /json/.test(s.type) || s.hasAttribute('data-pack') || /^js\/page\//.test(s.getAttribute('src') || ''); });
    }

    // ---- styles: a page's own stylesheet is loaded first, and then changes over in the same moment as the page
    function styles(doc) {
        var want = Array.from(doc.querySelectorAll('link[rel=stylesheet]:not([data-pack])')).map(function (l) { return l.getAttribute('href'); });
        var wait = want.map(function (href) {
            if (sheet(href)) { return null; }
            return new Promise(function (ok) {
                var l = document.createElement('link');
                l.rel = 'stylesheet'; l.media = 'not all'; l.onload = l.onerror = ok; l.setAttribute('href', href);
                document.head.appendChild(l);
                setTimeout(ok, 4000);
            });
        });
        return Promise.all(wait).then(function () { return want; });
    }
    function sheet(href) { return Array.from(document.querySelectorAll('link[rel=stylesheet]')).filter(function (l) { return l.getAttribute('href') === href; })[0]; }
    function wear(want) {
        document.querySelectorAll('link[rel=stylesheet]:not([data-pack])').forEach(function (l) { l.media = want.indexOf(l.getAttribute('href')) >= 0 ? 'all' : 'not all'; });
    }
    function worn() { return Array.from(document.querySelectorAll('link[rel=stylesheet]:not([data-pack])')).filter(function (l) { return l.media !== 'not all'; }).map(function (l) { return l.getAttribute('href'); }); }

    // ---- changing over
    var slow = 0;
    function going(on) {
        clearTimeout(slow);
        if (on) { slow = setTimeout(function () { html.classList.add('going'); }, 140); } else { html.classList.remove('going'); }
    }
    function leave() {
        document.dispatchEvent(new CustomEvent('mcc:leave'));
        own.abort(); own = new AbortController();
        ticks.splice(0).forEach(clearInterval);
        document.querySelectorAll('dialog[open]').forEach(function (d) { d.close(); });
        MCC.place += 1;
    }
    /** Put the page away as it stands, for the back button. What just happened on it is not kept: it is not news twice. */
    function putAway(k) {
        var main = document.querySelector('.main'), y = Math.round(scrollY), box = document.createDocumentFragment();
        main.querySelectorAll('[data-outcome],.toast').forEach(function (n) { n.remove(); });
        kept = kept.filter(function (p) { return p.k !== k; });
        kept.push({ k: k, css: worn(), nodes: box, y: y, at: Date.now(), title: document.title });
        while (kept.length > KEEP) { kept.shift(); }
        box.append.apply(box, Array.from(main.childNodes));
        return y;
    }
    function run(doc) {
        document.querySelectorAll('script[data-page]').forEach(function (s) { s.remove(); });
        Array.from(doc.scripts).forEach(function (s) {
            if (!/^js\/page\//.test(s.getAttribute('src') || '')) { return; }
            var n = document.createElement('script');
            n.src = s.getAttribute('src'); n.async = false; n.setAttribute('data-page', '');
            document.body.appendChild(n);
        });
    }
    function title() {
        var h = document.querySelector('.page h3,.page h2,.page h1'), game = document.querySelector('.brand-name');
        document.title = (h && h.textContent.trim() ? h.textContent.trim().replace(/\s+/g, ' ').slice(0, 60) + ' \u00b7 ' : '') + (game ? game.textContent : '');
        document.dispatchEvent(new CustomEvent('mcc:title'));
        return h;
    }
    function menu(doc) {
        var a = document.querySelector('.side-nav'), b = doc.querySelector('.side-nav'), y = document.querySelector('.side').scrollTop;
        a.replaceChildren.apply(a, Array.from(document.importNode(b, true).childNodes));
        document.querySelector('.side').scrollTop = y;
        var bell = document.querySelector('#mcc-bell'), next = doc.querySelector('#mcc-bell');
        if (bell && next && !bell.open) { bell.replaceChildren.apply(bell, Array.from(document.importNode(next, true).childNodes)); }
        document.querySelectorAll('.tabbar a').forEach(function (t) {
            var on = !!Array.from(doc.querySelectorAll('.tabbar a.on')).filter(function (x) { return x.getAttribute('href') === t.getAttribute('href'); }).length;
            t.classList.remove('pressed');
            t.classList.toggle('on', on);
            if (on) { t.setAttribute('aria-current', 'page'); } else { t.removeAttribute('aria-current'); }
        });
        var sheetBox = document.getElementById('navt');
        if (sheetBox && sheetBox.checked) { sheetBox.checked = false; sheetBox.dispatchEvent(new Event('change')); }
    }
    function put(got, want, y, quiet) {
        var main = document.querySelector('.main'), next = got.doc.querySelector('.main');
        main.className = next.className + (quiet ? '' : ' came');
        main.replaceChildren.apply(main, Array.from(document.importNode(next, true).childNodes));
        wear(want);
        MCC.figures(got.doc);
        menu(got.doc);
        old = false;
        main.removeAttribute('aria-busy');
        var h = title();
        if (y !== null) { scrollTo(0, y); }
        if (h && !quiet) { h.tabIndex = -1; h.focus({ preventScroll: true }); }
        if (!quiet) { tell(h ? h.textContent : document.title); }
        document.dispatchEvent(new CustomEvent('mcc:swap', { detail: { root: main.querySelector('.page'), url: got.url, doc: got.doc, nav: true, at: got.at } }));
        run(got.doc);
    }
    function tell(text) {
        if (!said) { return; }
        said.textContent = '';
        setTimeout(function () { said.textContent = text; }, 60);
    }

    /** Go to a page. Gives true when it was put in place, false when the browser was sent there the ordinary way. */
    function go(href) {
        var url = new URL(href, location.href), k = url.href, got = ahead[k];
        if (asked) { asked.abort(); }
        var mine = asked = new AbortController(), place = MCC.place;
        delete ahead[k];
        going(true);
        var page = got && Date.now() - got.at < FRESH ? got.page.catch(function () { return read(url, false, mine.signal); }) : read(url, false, mine.signal);
        return page.then(function (got) {
            if (!fits(got.doc)) { throw new Error('another kind of page'); }
            return styles(got.doc).then(function (want) {
                if (mine.signal.aborted || place !== MCC.place) { return true; }
                stamp();
                leave();
                putAway(history.state.k);
                // the page the player is already on is fetched afresh, not added to the history twice
                history[got.url === location.href ? 'replaceState' : 'pushState']({ k: key(), y: 0 }, '', got.url + (url.hash || ''));
                put(got, want, 0, false);
                var to = url.hash && document.getElementById(decodeURIComponent(url.hash.slice(1)));
                if (to) { to.scrollIntoView(); }
                going(false);
                return true;
            });
        }).catch(function () {
            if (mine.signal.aborted || place !== MCC.place) { return true; }
            going(false);
            if (navigator.onLine === false) { MCC.note('No connection. You are still where you were.'); unpress(); return true; }
            stamp();
            location.href = url.href;
            return false;
        });
    }
    function unpress() { document.querySelectorAll('.tabbar .pressed').forEach(function (t) { t.classList.remove('pressed'); }); }

    // ---- back and forward: the page as it was left, at once, and then the page as it is now
    var here = null;
    window.addEventListener('popstate', function (e) {
        var k = e.state && e.state.k;
        if (!k) { if (location.hash) { stamp(); here = history.state.k; } return; }
        if (k === here) { return; }
        if (asked) { asked.abort(); }
        var was = kept.filter(function (p) { return p.k === k; })[0], mine = asked = new AbortController(), y = was ? was.y : e.state.y || 0;
        leave();
        putAway(here);
        here = k;
        var main = document.querySelector('.main'), place = MCC.place;
        main.classList.remove('came');
        if (was) {
            kept = kept.filter(function (p) { return p !== was; });
            wear(was.css);
            main.append(was.nodes);
            document.title = was.title;
            old = true;                         // until the server has answered nothing on it can be sent: its figures and tokens are from before
            scrollTo(0, y);
        }
        main.setAttribute('aria-busy', 'true');
        going(true);
        read(location.href, false, mine.signal).then(function (got) {
            if (!fits(got.doc)) { throw new Error('another kind of page'); }
            return styles(got.doc).then(function (want) {
                if (mine.signal.aborted || place !== MCC.place) { return; }
                going(false);
                put(got, want, was && Math.abs(scrollY - y) > 4 ? null : y, !!was);
            });
        }).catch(function () {
            if (mine.signal.aborted || place !== MCC.place) { return; }
            going(false);
            if (was && navigator.onLine === false) {
                var n = document.createElement('p');
                n.className = 'notice'; n.textContent = 'No connection. This is how the page stood at ' + new Date(was.at).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }) + '.';
                (main.querySelector('.notices') || main).prepend(n);
                window.addEventListener('online', function () { if (old && place === MCC.place) { location.reload(); } }, { once: true });
                return;
            }
            location.reload();
        });
    });
    window.addEventListener('submit', function (e) {
        if (!old) { return; }
        e.preventDefault(); e.stopImmediatePropagation();
        MCC.note('This page is from a moment ago. One second, then press it again.');
    }, true);

    // ---- pages fetched a moment early
    function early(a) {
        var url = inside(a);
        if (!url || url.search || url.hash || AHEAD.indexOf(name(url)) < 0 || url.pathname === location.pathname) { return; }
        var k = url.href, now = Date.now();
        if (ahead[k] && now - ahead[k].at < FRESH || MCC.busy() || old || Object.keys(ahead).some(function (o) { return !ahead[o].done; })) { return; }        // one at a time: a cheap server has few hands
        var one = ahead[k] = { at: now, done: false, page: read(url, true) };
        one.page.then(function (got) { one.done = true; if (fits(got.doc)) { styles(got.doc); } }, function () { delete ahead[k]; });
    }
    var over = 0, thrift = (navigator.connection || {}).saveData === true;
    document.addEventListener('pointerover', function (e) {
        clearTimeout(over);
        var a = e.pointerType === 'mouse' && !thrift && e.target.closest && e.target.closest('a[href]');
        if (a) { over = setTimeout(function () { early(a); }, 65); }
    }, { passive: true });
    document.addEventListener('pointerdown', function (e) {
        var a = e.target.closest && e.target.closest('a[href]');
        // a finger on a list may be the start of a scroll; on the tab bar or a button it means it
        if (a && (e.pointerType === 'mouse' || a.closest('.tabbar') || a.classList.contains('btn'))) { early(a); }
    }, { passive: true });
    // anything the player does may change what those pages say, and uses up the tokens in them
    document.addEventListener('mcc:swap', function (e) {
        if (!e.detail.nav) { ahead = {}; }
        var card = !e.detail.nav && e.detail.root.querySelector('[data-outcome]');
        if (card) { tell(Array.from(card.querySelectorAll('h4,p,.gain')).map(function (n) { return n.textContent.trim(); }).join('. ')); }
        if (e.detail.nav) { here = (history.state || {}).k; }
    });
    var purse = '';
    document.addEventListener('mcc:live', function (e) {
        var now = e.detail && e.detail.bars ? [e.detail.money, e.detail.crystals].join() : purse;
        if (purse && now !== purse) { ahead = {}; }
        purse = now;
    });

    // on window, so a page's own handler has had its say first
    window.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
        var a = e.target.closest && e.target.closest('a[href]'), url = inside(a);
        if (!url || url.hash && url.pathname === location.pathname && url.search === location.search) { return; }
        e.preventDefault();
        unpress();
        if (a.closest('.tabbar')) { a.classList.add('pressed'); }
        go(url.href);
    });

    // ---- the page this began with
    var entry = (performance.getEntriesByType && performance.getEntriesByType('navigation')[0]) || {}, was = history.state;
    history.scrollRestoration = 'manual';
    if (was && was.y && /back_forward|reload/.test(entry.type || '')) { scrollTo(0, was.y); } else if (location.hash.length > 1) { var to = document.getElementById(location.hash.slice(1)); if (to) { to.scrollIntoView(); } }
    stamp(was && was.y || 0);
    here = history.state.k;
    window.addEventListener('pagehide', function () { stamp(); });
    document.querySelectorAll('link[rel=stylesheet]:not([data-pack])').forEach(function (l) { l.media = 'all'; });
    title();

    MCC.go = go;
    MCC.tell = tell;
})();
