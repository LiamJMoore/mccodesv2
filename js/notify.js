/* The bell, the counts in the menu and on the tab bar, and the slip that drops in when something happens. It asks the
   server for nothing: js/shell/channel.js does that, and this shows what comes. */
(function () {
    'use strict';
    var seen = -1, KEY = 'mcc-told';

    function bell() { return document.getElementById('mcc-bell'); }
    function el(tag, cls, text) { var n = document.createElement(tag); if (cls) { n.className = cls; } if (text !== undefined) { n.textContent = text; } return n; }     // always as text, never as HTML
    function heading() {
        var n = Math.max(0, seen), t = document.title.replace(/^\(\d+\+?\)\s*/, '');
        document.title = (n > 0 ? '(' + (n > 99 ? '99+' : n) + ') ' : '') + t;
        if (navigator.setAppBadge) { (n ? navigator.setAppBadge(n) : navigator.clearAppBadge()).catch(function () { /* not installed */ }); }
    }
    function badge(href, n) {
        document.querySelectorAll('.side-nav a[href="' + href + '"]').forEach(function (a) {
            var b = a.querySelector('.nav-badge');
            if (n && !b) { b = el('em', 'nav-badge'); a.appendChild(b); }
            if (b) { if (n) { b.textContent = n; } else { b.remove(); } }
            a.classList.toggle('hot', n > 0);
        });
        document.querySelectorAll('.tabbar a[href="' + href + '"] .tab-n').forEach(function (b) { b.hidden = !n; b.firstChild.nodeValue = Math.min(99, n); });
    }
    function show(data) {
        var b = bell(), n = data.total || 0, count = b.querySelector('.bell-n'), list = b.querySelector('.bell-items');
        count.hidden = n === 0;
        count.textContent = n > 99 ? '99+' : String(n);
        b.querySelector('summary').setAttribute('aria-label', n ? 'Notifications: ' + n + ' new' : 'Notifications');
        if (!b.open) {
            list.replaceChildren.apply(list, data.items && data.items.length ? data.items.map(function (item) {
                var a = el('a', 'bell-item bell-' + (item.type === 'mail' ? 'mail' : 'event'));
                a.href = item.url;
                a.append(el('span', '', item.text), el('small', '', item.ago));
                return a;
            }) : [el('div', 'bell-empty', 'Nothing new.')]);
        }
        if (seen >= 0 && n > seen) { b.classList.add('bell-new'); }
        seen = n;
        badge('events.php', data.events); badge('mailbox.php', data.mail);
        heading();
    }

    // ---- the slip: what has just happened, for as long as it takes to read. A press goes there, a flick puts it away.
    var slip = null, off = 0;
    function drop() { clearTimeout(off); if (slip) { slip.remove(); slip = null; } }
    function tell(text, url, more) {
        drop();
        slip = el('a', 'slip-in');
        slip.href = url;
        slip.append(el('span', '', text));
        if (more) { slip.append(el('small', '', 'and ' + more + ' more')); }
        document.body.appendChild(slip);
        if (window.MCC && MCC.tell) { MCC.tell(text); }
        off = setTimeout(drop, 7000);
        var from = null, mine = slip;
        slip.addEventListener('pointerdown', function (e) { from = [e.clientX, e.clientY]; });
        slip.addEventListener('pointermove', function (e) {
            if (from && (Math.abs(e.clientX - from[0]) > 40 || from[1] - e.clientY > 24)) { from = null; if (slip === mine) { drop(); } }
        });
        slip.addEventListener('click', drop);
        slip.addEventListener('focus', function () { clearTimeout(off); });
        slip.addEventListener('dragstart', function (e) { e.preventDefault(); });
    }
    /** Only one tab says it, and only what is new since the last time: the others share the note of when that was. */
    function news(d) {
        if (document.hidden) { return; }
        var last = 0, at = d.now;
        try { last = +localStorage.getItem(KEY) || 0; localStorage.setItem(KEY, String(at)); } catch (e) { return; }
        if (!last) { return; }
        var here = location.pathname.split('/').pop();
        var fresh = d.notifications.items.filter(function (i) { return i.time > last && i.kind && i.url !== here && !(i.kind === 'mail' && here === 'mailbox.php'); });
        if (fresh.length) { tell(fresh[0].text, fresh[0].url, fresh.length - 1); }
    }

    // ---- what the player is waiting for: said when its moment comes, with no need to ask the server
    var clocks = [], done = {};
    setInterval(function () {
        var now = Date.now();
        clocks = clocks.filter(function (c) {
            if (c.when > now) { return true; }
            if (!document.hidden && !done[c.key + c.at] && now - c.when < 90000 && c.kind !== 'bars') { tell(c.text, c.url, 0); }
            done[c.key + c.at] = 1;
            return false;
        });
    }, 1000);

    document.addEventListener('mcc:live', function (e) {
        var d = e.detail;
        if (!d || !d.notifications || !bell()) { return; }
        show(d.notifications);
        if (!d.clocks) { return; }
        news(d);
        var shift = Date.now() - d.now * 1000;                 // the player's clock may be wrong; the server's is the one that counts
        clocks = d.clocks.map(function (c) { return { key: c.key, at: c.at, kind: c.kind, text: c.text, url: c.url, when: c.at * 1000 + shift }; });
    });
    document.addEventListener('mcc:title', heading);
    document.addEventListener('toggle', function (e) { if (e.target === bell()) { e.target.classList.remove('bell-new'); } }, true);
    document.addEventListener('click', function (e) { var b = bell(); if (b && b.open && !b.contains(e.target)) { b.open = false; } });
    document.addEventListener('keydown', function (e) { var b = bell(); if (e.key === 'Escape' && b && b.open) { b.open = false; b.querySelector('summary').focus(); } });
    if (bell()) { var c = bell().querySelector('.bell-n'); seen = c.hidden ? 0 : parseInt(c.textContent, 10) || 0; heading(); }
})();
