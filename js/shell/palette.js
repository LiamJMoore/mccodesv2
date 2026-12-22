/* "Go to": press / or Ctrl+K (Cmd+K on a Mac), type a few letters, press Enter. It finds every link in the menu, every
   place in the city (mainmenu.php puts the list in the page), and players by name through the ordinary search.
   Also here: the phone menu sheet works from the keyboard, and is closed when the player comes back to a page. */
(function () {
    'use strict';
    if (!window.HTMLDialogElement || !HTMLDialogElement.prototype.showModal) { return; }
    var dialog, input, list, rows = [], at = 0, all = null;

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
            var group = a.closest('.nav-group'), title = group && group.querySelector('b'), badge = a.querySelector('.nav-badge'), text = a.querySelector('span') || a;
            if (a.closest('.nav-online')) { return; }
            if (!title) { for (title = a.previousElementSibling; title && title.tagName !== 'B'; title = title.previousElementSibling) { /* the staff menu has plain headings */ } }
            add(a.getAttribute('href'), text.textContent.trim(), title ? title.textContent : '', badge ? badge.textContent : '', a.classList.contains('hot'));
        });
        var more = document.getElementById('mcc-places');
        if (more) { JSON.parse(more.textContent).forEach(function (p) { add(p[0], p[1], p[2], '', false); }); }
        return out;
    }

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
        if (!typed) { return all.filter(function (x) { return x.hot; }).concat(all.filter(function (x) { return !x.hot; })); }
        var asked = /^(?:find\s+player|player|find|@)\s*(.*)$/.exec(typed), who = asked ? asked[1].trim() : typed, id = /^#?(\d{1,9})$/.exec(who);
        all.forEach(function (x) {
            var f = fit(x.name, typed);
            if (!f && x.where) { var g = fit(x.where, typed); if (g && g.score > 45) { f = { score: g.score - 45, hits: [] }; } }
            if (f) { out.push(Object.assign({ hits: f.hits, score: f.score + (x.hot ? 2 : 0) }, x)); }
        });
        out.sort(function (a, b) { return b.score - a.score; });
        var people = [];
        if (id) { people.push({ href: 'viewuser.php?u=' + id[1], name: 'Player #' + id[1], where: 'Profile' }); }
        if (/^[a-z0-9_]+( ?[a-z0-9_]+)*$/.test(who) && who.length >= 3 && who.length <= 32) { people.push({ href: 'searchname.php', name: 'Find player ' + who, where: 'Search', who: who }); }
        else if (asked && !id) { people.push({ href: 'search.php', name: 'Find player\u2026', where: 'Type at least three letters of the name' }); }
        return asked || id ? people.concat(out) : out.concat(people);
    }

    function draw() {
        var found = find(input.value);
        list.replaceChildren();
        rows = found.map(function (x, i) {
            var li = el('li'), a = el('a'), name = el('span');
            li.id = 'goto-' + i; li.setAttribute('role', 'option');
            Array.from(x.name).forEach(function (ch, k) { name.append(x.hits && x.hits.indexOf(k) >= 0 ? el('mark', '', ch) : ch); });
            a.href = x.href; a.tabIndex = -1;
            a.append(name);
            if (x.badge) { a.append(el('em', '', x.badge)); }
            a.append(el('small', '', x.where || ''));
            if (x.who) { a.addEventListener('click', function (e) { e.preventDefault(); search(x.who); }); }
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
        Object.entries({ type: 'text', placeholder: 'A place, a page or a player', autocomplete: 'off', autocapitalize: 'off', spellcheck: 'false', enterkeyhint: 'go', role: 'combobox', 'aria-expanded': 'true', 'aria-controls': 'goto-list', 'aria-autocomplete': 'list', 'aria-label': 'Go to' })
            .forEach(function (p) { input.setAttribute(p[0], p[1]); });
        list = el('ul'); list.id = 'goto-list'; list.setAttribute('role', 'listbox'); list.setAttribute('aria-label', 'Places'); list.tabIndex = -1;
        close.type = 'button';
        close.addEventListener('click', function () { dialog.close(); });
        top.append(input, close);
        dialog.append(top, list, el('p', 'goto-foot', 'Arrow keys to choose, Enter to go. \u201cplayer bob\u201d finds a player.'));
        document.body.append(dialog);
        input.addEventListener('input', draw);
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

    function typing(n) { return n && n.closest && (n.isContentEditable || n.closest('input:not([type=button]):not([type=submit]):not([type=checkbox]):not([type=radio]),textarea,select')); }
    document.addEventListener('keydown', function (e) {
        var slash = e.key === '/' && !e.ctrlKey && !e.metaKey && !e.altKey, k = (e.ctrlKey || e.metaKey) && !e.altKey && !e.shiftKey && e.key.toLowerCase() === 'k';
        if (e.defaultPrevented || !(slash || k) || typing(e.target)) { return; }
        e.preventDefault();
        open();
    });
    document.addEventListener('click', function (e) { if (e.target.closest('[data-palette]')) { open(); } });
    document.querySelectorAll('[data-palette]').forEach(function (b) { b.hidden = false; b.setAttribute('aria-haspopup', 'dialog'); });

    // ---- the menu sheet on phones
    var sheet = document.getElementById('navt'), tab = document.querySelector('.tabbar label');
    if (!sheet || !tab) { return; }
    function tell() { tab.setAttribute('aria-expanded', sheet.checked ? 'true' : 'false'); }
    function shut() { if (sheet.checked) { sheet.checked = false; tell(); } }
    tab.tabIndex = 0; tab.setAttribute('role', 'button');
    tab.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); sheet.checked = !sheet.checked; tell(); } });
    sheet.addEventListener('change', tell);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !document.querySelector('dialog[open]')) { shut(); } });
    window.addEventListener('pageshow', shut);
    tell();
})();
