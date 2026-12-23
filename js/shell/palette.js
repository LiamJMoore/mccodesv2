/* "Go to": press / or Ctrl+K (Cmd+K on a Mac), type a few letters, press Enter. It finds every link in the menu, every
   place in the city (mainmenu.php puts the list in the page), players, items and the guide (goto.php), and things to do: "deposit
   all", "train strength 10". It puts the places a player goes most at the top, by a count kept in this browser only.

   A thing to do is done by the page it belongs to: the page is opened, its own form is filled in and sent, and the player
   sees the usual answer. So nothing can be done here that could not be done there. Another script may add its own:
       MCC.doings.push({ say: 'Claim the daily reward', page: 'daily.php', form: 'form.play' });
   say: what it is called. page, form: where the form is. fit(typed): gives the thing to do for what was typed, or null.
   fill(form): sets the form up, and returns the button to press or a sentence saying why not. */
(function () {
    'use strict';
    if (!window.HTMLDialogElement || !HTMLDialogElement.prototype.showModal) { return; }
    var dialog, input, list, rows = [], at = 0, all = null, more = { q: '', list: [] }, timer = 0, MCC = window.MCC || {};
    var TODO = 'mcc-todo', FAV = 'mcc-goes';

    function el(tag, cls, text) { var n = document.createElement(tag); if (cls) { n.className = cls; } if (text) { n.textContent = text; } return n; }

    /** Everything that can be found: the menu as it stands, then the places it leaves out. */
    function entries() {
        var out = [], seen = {};
        function add(href, name, where, badge, hot) {
            var key = href.replace(/[?&]tresde=\d+/, '');
            if (!name || seen[key]) { return; }
            seen[key] = true;
            out.push({ href: href, name: name, where: where, badge: badge, hot: hot });
        }
        document.querySelectorAll('.side-nav a[href]').forEach(function (a) {
            var group = a.closest('.nav-group'), title = group && group.querySelector('b'), badge = a.querySelector('.nav-badge'), text = a.querySelector('span') || a, named = a.title.trim();       // "Your Gang: Red Hand", found by either
            if (a.closest('.nav-online')) { return; }
            if (!title) { for (title = a.previousElementSibling; title && title.tagName !== 'B'; title = title.previousElementSibling) { /* the staff menu has plain headings */ } }
            add(a.getAttribute('href'), named || text.textContent.trim(), title ? title.textContent : '', badge ? badge.textContent : '', a.classList.contains('hot'));
        });
        var more = document.getElementById('mcc-places');
        if (more) { JSON.parse(more.textContent).forEach(function (p) { add(p[0], p[1], p[2], '', false); }); }
        add('app.php', 'This phone: tab bar, text size, notifications', 'Account', '', false);
        var often = goes(), now = Date.now();
        out.forEach(function (x) { x.often = often[x.href.split('?')[0]] ? worth(often[x.href.split('?')[0]], now) : 0; });
        return out;
    }

    // ---- where this player goes, halved every week, so it follows what they do now
    function goes() { try { return JSON.parse(localStorage.getItem(FAV) || '{}') || {}; } catch (e) { return {}; } }
    function worth(g, now) { return g[0] * Math.pow(0.5, (now - g[1]) / 6048e5); }
    function been() {
        var page = location.pathname.split('/').pop(), all = goes(), now = Date.now(), old = all[page];
        if (!page || page === 'index.php' || page === 'loggedin.php') { return; }
        all[page] = [Math.round(((old ? worth(old, now) : 0) + 1) * 100) / 100, now];
        Object.keys(all).sort(function (a, b) { return worth(all[b], now) - worth(all[a], now); }).slice(40).forEach(function (k) { delete all[k]; });
        try { localStorage.setItem(FAV, JSON.stringify(all)); } catch (e) { /* private window */ }
    }

    // ---- things to do
    function sum(text) { var m = /^\$?([\d,]+(?:\.\d+)?)\s*(k|m)?$/.exec(text || ''); return m ? Math.floor(parseFloat(m[1].replace(/,/g, '')) * (m[2] === 'k' ? 1e3 : m[2] === 'm' ? 1e6 : 1)) : 0; }
    function press(form) { return form.querySelector('button:not([type=button]):not([data-fill]),input[type=submit]'); }
    function money(verb, page, action, nothing) {
        return function (typed) {
            var m = new RegExp('^' + verb + '(?:\\s+(.*))?$').exec(typed), n = m && sum(m[1]), all = m && (!m[1] || 'all everything'.indexOf(m[1]) === 0);
            if (!m || !n && !all) { return null; }
            var name = verb.charAt(0).toUpperCase() + verb.slice(1);
            return { say: name + (n ? ' $' + n.toLocaleString('en-US') : ' everything'), page: page, form: 'form[action="' + page + '?action=' + action + '"]', none: 'You have no account here yet.', fill: function (f) {
                var box = f.querySelector('[data-amount]'), b = press(f);
                if (!box || !b || b.disabled) { return nothing; }
                if (n) { box.value = String(n); } else { var fills = f.querySelectorAll('[data-fill]'); box.value = fills.length ? fills[fills.length - 1].getAttribute('data-fill') : box.value; }
                box.dispatchEvent(new Event('input', { bubbles: true }));
                return b;
            } };
        };
    }
    var STATS = ['strength', 'agility', 'guard', 'labour'];
    MCC.doings = (MCC.doings || []).concat([
        { fit: money('deposit', 'bank.php', 'deposit', 'There is nothing on you to put in.'), ex: 'deposit all' },
        { fit: money('withdraw', 'bank.php', 'withdraw', 'There is nothing in the vault to take out.'), ex: 'withdraw 5000' },
        { fit: function (typed) {
            var m = /^train(?:\s+([a-z]+))?(?:\s+(all|half|[\d,]+))?$/.exec(typed), stat = m && STATS.filter(function (s) { return s.indexOf(m[1] || 's') === 0; })[0];
            if (!stat) { return null; }
            var much = m[2] || 'all', name = stat.charAt(0).toUpperCase() + stat.slice(1);
            return { say: 'Train ' + stat + (much === 'all' ? ' with all your energy' : much === 'half' ? ' with half your energy' : ', ' + much + ' times'), page: 'gym.php', form: 'form.gym', fill: function (f) {
                var kind = f.querySelector('[name=stat][value="' + name + '"]'), b = f.querySelector(/^\d/.test(much) ? '#amnt-1' : '#amnt-' + much);
                if (!kind || !b || b.disabled) { return 'You have no energy to train with.'; }
                kind.checked = true;
                if (/^\d/.test(much)) { b.value = String(sum(much)); }
                return b;
            } };
        }, ex: 'train strength 10' },
        { say: 'Claim the daily reward', page: 'daily.php', form: '.page form.play', none: 'You have had today\u2019s already.' }
    ]);
    function doings(typed) {
        var out = [];
        MCC.doings.forEach(function (d) {
            var one = d.fit ? d.fit(typed) : (typed.length > 1 && fit(d.say, typed) ? d : null);
            if (one) { out.push({ name: one.say, where: 'Does it now', act: one, href: one.page }); }
            // half a word of it is enough to be told how it goes
            else if (d.ex && typed.length > 1 && d.ex.indexOf(typed) === 0) { out.push({ name: d.ex, where: 'Try this', type: d.ex, href: '#' }); }
        });
        return out;
    }
    /** Open the page, then use its form. What to do is remembered only for the few seconds that takes, in case the page has to load in full. */
    function act(d) {
        var here = location.pathname.split('/').pop() === d.page;
        if (here && perform(d)) { return; }
        try { sessionStorage.setItem(TODO, JSON.stringify({ typed: d.typed, at: Date.now() })); } catch (e) { /* it opens the page, at least */ }
        if (MCC.go) { MCC.go(d.page); } else { location.href = d.page; }
    }
    function perform(d) {
        var f = document.querySelector(d.form), b = f && (d.fill ? d.fill(f) : press(f));
        if (!f && !document.querySelector('.page')) { return false; }
        if (!b || typeof b === 'string') { if (MCC.note) { MCC.note(b || d.none || 'That cannot be done here now.'); } return true; }
        if (b.disabled) { if (MCC.note) { MCC.note(d.none || 'That cannot be done now.'); } return true; }
        f.requestSubmit(b);
        return true;
    }
    function arrive() {
        var t = null;
        try { t = JSON.parse(sessionStorage.getItem(TODO) || 'null'); sessionStorage.removeItem(TODO); } catch (e) { /* nothing waiting */ }
        if (!t || Date.now() - t.at > 15000) { return; }
        var d = doings(t.typed).filter(function (x) { return x.act; })[0];
        if (d && location.pathname.split('/').pop() === d.act.page) { perform(d.act); }
    }

    // ---- players and items: asked of the server once the player stops typing
    function ask(typed) {
        clearTimeout(timer);
        var q = typed.replace(/^(?:find\s+player|player|find|@)\s*/, '');
        if (q.length < 2 || q === more.q || /^#?\d+$/.test(q)) { return; }
        timer = setTimeout(function () {
            fetch('goto.php?q=' + encodeURIComponent(q), { credentials: 'same-origin' }).then(function (r) { return r.ok ? r.json() : null; }).then(function (d) {
                if (!d || !dialog.open) { return; }
                more = { q: q, list: (d.guide || []).map(function (g) { return { href: 'helptutorial.php?t=' + g.key, name: g.name, where: g.say, how: true }; }).concat(d.players.map(function (p) { return { href: 'viewuser.php?u=' + p.id, name: p.name, where: 'Player, level ' + p.level }; })
                    .concat(d.items.map(function (i) { return { href: 'iteminfo.php?ID=' + i.id, name: i.name, where: i.have ? 'Item, you have ' + i.have : 'Item' }; }))) };
                if (clean().indexOf(q) >= 0) { var keep = at; draw(true); if (keep) { pick(keep); } }
            }).catch(function () { /* the places are still there */ });
        }, 160);
    }
    function clean() { return input.value.trim().replace(/\s+/g, ' ').toLowerCase(); }

    /** How well a name fits what was typed, and which letters matched: null when it does not. */
    function fit(name, typed) {
        var n = name.toLowerCase(), i = n.indexOf(typed), hits = [], k, score;
        if (i >= 0) {
            for (k = 0; k < typed.length; k++) { hits.push(i + k); }
            return { score: (i === 0 ? 100 : /[^a-z0-9]/.test(n[i - 1]) ? 80 : 50) - n.length / 10, hits: hits };
        }
        var from = 0;
        score = 30 - n.length / 10;
        for (k = 0; k < typed.length; k++) {
            if (typed[k] === ' ') { continue; }
            // the first letter of a word is the better match: "sm" is Stock Market
            var next = n.slice(from).search(new RegExp('\\b' + typed[k].replace(/[^a-z0-9]/g, '\\$&')));
            var j = n.indexOf(typed[k], from);
            if (next >= 0) { j = from + next; }
            if (j < 0) { return null; }
            if (j > 0 && j !== from && !/[^a-z0-9]/.test(n[j - 1])) { score -= 6; }
            hits.push(j); from = j + 1;
        }
        return score > 8 ? { score: score, hits: hits } : null;
    }

    function find(text) {
        var typed = text.trim().replace(/\s+/g, ' ').toLowerCase(), out = [];
        if (!typed) {
            var top = all.filter(function (x) { return x.often >= 1.5; }).sort(function (a, b) { return b.often - a.often; }).slice(0, 6);
            var rest = all.filter(function (x) { return top.indexOf(x) < 0; });
            return top.concat(rest.filter(function (x) { return x.hot; }), rest.filter(function (x) { return !x.hot; }));
        }
        var asked = /^(?:find\s+player|player|find|@)\s*(.*)$/.exec(typed), who = asked ? asked[1].trim() : typed, id = /^#?(\d{1,9})$/.exec(who);
        all.forEach(function (x) {
            var f = fit(x.name, typed);
            if (!f && x.where) { var g = fit(x.where, typed); if (g && g.score > 45) { f = { score: g.score - 45, hits: [] }; } }
            if (f) { out.push(Object.assign({ hits: f.hits, score: f.score + (x.hot ? 2 : 0) + Math.min(12, x.often * 2) }, x)); }
        });
        out.sort(function (a, b) { return b.score - a.score; });
        var people = more.q && who.indexOf(more.q) === 0 ? more.list.filter(function (p) { return p.name.toLowerCase().indexOf(who) >= 0; }) : [], known = people.filter(function (p) { return !p.how; }).length;
        var todo = asked ? [] : doings(typed);
        if (id) { people.push({ href: 'viewuser.php?u=' + id[1], name: 'Player #' + id[1], where: 'Profile' }); }
        if (/^[a-z0-9_]+( ?[a-z0-9_]+)*$/.test(who) && who.length >= 3 && who.length <= 32 && !known) { people.push({ href: 'searchname.php', name: 'Find player ' + who, where: 'Search', who: who }); }
        else if (asked && !id) { people.push({ href: 'search.php', name: 'Find player\u2026', where: 'Type at least three letters of the name' }); }
        if (asked || id) { return people.concat(out); }
        // a place that starts with what was typed comes before a player; a guess at a place comes after one
        var sure = out.filter(function (x) { return x.score >= 60; });
        return todo.concat(sure, people, out.filter(function (x) { return x.score < 60; }));
    }

    function draw(quiet) {
        if (!quiet) { ask(clean()); }
        var found = find(input.value);
        list.replaceChildren();
        rows = found.map(function (x, i) {
            var li = el('li'), a = el('a'), name = el('span');
            li.id = 'goto-' + i; li.setAttribute('role', 'option');
            Array.from(x.name).forEach(function (ch, k) { name.append(x.hits && x.hits.indexOf(k) >= 0 ? el('mark', '', ch) : ch); });
            a.href = x.href; a.tabIndex = -1;
            if (x.how) { a.setAttribute('data-guide', ''); }
            a.append(name);
            if (x.badge) { a.append(el('em', '', x.badge)); }
            a.append(el('small', '', x.where || ''));
            if (x.who) { a.addEventListener('click', function (e) { e.preventDefault(); search(x.who); }); }
            if (x.type) { a.addEventListener('click', function (e) { e.preventDefault(); input.value = x.type; input.focus(); draw(); }); }
            if (x.act) { a.addEventListener('click', function (e) { e.preventDefault(); x.act.typed = clean(); dialog.close(); act(x.act); }); }
            else if (!x.type) { a.addEventListener('click', function () { setTimeout(function () { dialog.close(); }); }); }
            li.append(a); list.append(li);
            return li;
        });
        if (!rows.length) { var none = el('li', 'quiet', 'No such place.'); none.style.padding = '12px'; none.setAttribute('role', 'presentation'); list.append(none); }
        pick(0);
        list.scrollTop = 0;
    }

    function pick(i) {
        if (rows[at]) { rows[at].setAttribute('aria-selected', 'false'); }
        at = rows.length ? (i + rows.length) % rows.length : 0;
        if (rows[at]) {
            rows[at].setAttribute('aria-selected', 'true');
            rows[at].scrollIntoView({ block: 'nearest' });
            input.setAttribute('aria-activedescendant', rows[at].id);
        } else { input.removeAttribute('aria-activedescendant'); }
    }

    /** The game's own player search is a form that posts a name; send it one. */
    function search(name) {
        var form = el('form'), field = el('input');
        form.method = 'post'; form.action = 'searchname.php'; form.hidden = true;
        field.name = 'name'; field.value = name;
        form.append(field); document.body.append(form);
        form.submit();
    }

    function build() {
        dialog = el('dialog', 'goto');
        dialog.setAttribute('aria-label', 'Go to');
        var top = el('div', 'goto-top'), close = el('button', '', 'Close');
        input = el('input');
        Object.entries({ type: 'text', placeholder: 'A place, a player, a thing to do', autocomplete: 'off', autocapitalize: 'off', spellcheck: 'false', enterkeyhint: 'go', role: 'combobox', 'aria-expanded': 'true', 'aria-controls': 'goto-list', 'aria-autocomplete': 'list', 'aria-label': 'Go to' })
            .forEach(function (p) { input.setAttribute(p[0], p[1]); });
        list = el('ul'); list.id = 'goto-list'; list.setAttribute('role', 'listbox'); list.setAttribute('aria-label', 'Places'); list.tabIndex = -1;
        close.type = 'button';
        close.addEventListener('click', function () { dialog.close(); });
        top.append(input, close);
        dialog.append(top, list, el('p', 'goto-foot', 'Arrow keys to choose, Enter to go. Try \u201cdeposit all\u201d or \u201ctrain strength 10\u201d.'));
        document.body.append(dialog);
        input.addEventListener('input', function () { draw(); });
        input.addEventListener('keydown', function (e) {
            if (e.isComposing) { return; }
            if (e.key === 'ArrowDown') { pick(at + 1); }
            else if (e.key === 'ArrowUp') { pick(at - 1); }
            else if (e.key === 'Enter') { if (rows[at]) { rows[at].firstChild.click(); } }
            else { return; }
            e.preventDefault();
        });
        dialog.addEventListener('click', function (e) { if (e.target === dialog) { dialog.close(); } });       // outside the box
        // Tab goes round the two things in the box that take the focus, never out to the page or the browser
        dialog.addEventListener('keydown', function (e) {
            if (e.key === 'Tab') { e.preventDefault(); (document.activeElement === input ? close : input).focus(); }
        });
    }

    function open() {
        if (document.querySelector('dialog[open]')) { return; }
        if (!dialog) { build(); }
        all = entries();
        input.value = '';
        dialog.showModal();                    // the browser gives the focus back to where it was when this closes
        input.focus();
        draw();
    }

    // ---- "How this works" and the guide's answers: the topic opens over the page. Without this they are links to it
    var how;
    document.addEventListener('click', function (e) {
        var a = e.target.closest('[data-guide]'), place = MCC.place;
        if (!a || e.ctrlKey || e.metaKey || e.shiftKey) { return; }
        e.preventDefault();
        fetch(a.href + '&pop=1', { credentials: 'same-origin' }).then(function (r) { if (!r.ok) { throw r; } return r.text(); }).then(function (t) {
            if (place !== MCC.place) { return; }
            if (!how) {
                how = document.body.appendChild(el('dialog', 'goto'));
                how.setAttribute('aria-labelledby', 'how-h');
                how.addEventListener('click', function (e) { if (e.target === how || e.target.closest('button')) { how.close(); } });
            }
            how.innerHTML = t;
            if (!how.open) { how.showModal(); }
        }).catch(function () { location.href = a.href; });
    }, true);

    function typing(n) { return n && n.closest && (n.isContentEditable || n.closest('input:not([type=button]):not([type=submit]):not([type=checkbox]):not([type=radio]),textarea,select')); }
    document.addEventListener('keydown', function (e) {
        var slash = e.key === '/' && !e.ctrlKey && !e.metaKey && !e.altKey, k = (e.ctrlKey || e.metaKey) && !e.altKey && !e.shiftKey && e.key.toLowerCase() === 'k';
        if (e.defaultPrevented || !(slash || k) || typing(e.target)) { return; }
        e.preventDefault();
        open();
    });
    document.addEventListener('click', function (e) { if (e.target.closest('[data-palette]')) { open(); } });
    function ready() { document.querySelectorAll('[data-palette]').forEach(function (b) { b.hidden = false; b.setAttribute('aria-haspopup', 'dialog'); }); }
    document.addEventListener('mcc:swap', function (e) { if (e.detail.nav) { ready(); been(); arrive(); } });
    ready(); been(); arrive();

})();
