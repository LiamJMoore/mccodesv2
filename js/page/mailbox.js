/* MCCodes engine v4: the mailbox. Opens a conversation at its last message, suggests names while you type one, and fetches a new
   message when the bell's own request says there is one. The page works without any of it. */
(function () {
    'use strict';
    var waiting = 0;
    function open() {
        var box = document.querySelector('[data-mail]');
        if (box && location.search.indexOf('action=') < 0 || box && /compose/.test(location.search)) { history.replaceState(null, '', box.getAttribute('data-mail')); }      // after sending, the address is the conversation now on the page
        var l = document.querySelector('[data-mail-lines]');
        if (l) { l.scrollTop = l.scrollHeight; }
        document.querySelectorAll('[data-mail-find]').forEach(finder);
    }
    document.addEventListener('mcc:live', function (e) {
        var n = e.detail && e.detail.notifications ? e.detail.notifications.mail : 0, text = document.getElementById('mail-text');
        if (n > waiting && (!text || !text.value) && !document.querySelector('.mail-more[open]') && !/before=/.test(location.search) && window.MCC) { MCC.refresh(); }
        waiting = n;
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && (e.ctrlKey || e.metaKey) && e.target.id === 'mail-text') { e.preventDefault(); e.target.form.querySelector('button[value=send]').click(); }
    });

    function finder(input) {
        if (input.dataset.on) { return; }
        input.dataset.on = '1';
        var list = document.createElement('ul'), timer = 0, asked = 0, at = -1;
        list.id = 'mail-found'; list.className = 'mail-found'; list.hidden = true; list.setAttribute('role', 'listbox'); list.setAttribute('aria-label', 'Players');
        input.parentNode.appendChild(list);
        input.setAttribute('role', 'combobox'); input.setAttribute('aria-controls', list.id); input.setAttribute('aria-expanded', 'false'); input.setAttribute('aria-autocomplete', 'list');
        function close() { list.hidden = true; at = -1; input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant'); }
        function pick(name) { input.value = name; close(); var t = document.getElementById('mail-text'); if (t) { t.focus(); } }
        function mark(n) {
            var o = list.children;
            if (!o.length) { return; }
            at = (n + o.length) % o.length;
            Array.from(o).forEach(function (x, i) { x.setAttribute('aria-selected', i === at ? 'true' : 'false'); });
            input.setAttribute('aria-activedescendant', o[at].id);
        }
        input.addEventListener('input', function () {
            clearTimeout(timer);
            var q = input.value.trim();
            if (q.length < 2) { close(); return; }
            timer = setTimeout(function () {
                var mine = ++asked;
                fetch('mailbox.php?find=' + encodeURIComponent(q), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (found) {
                    if (mine !== asked) { return; }
                    list.replaceChildren.apply(list, found.map(function (p, i) {
                        var li = document.createElement('li'), img = document.createElement('img'), b = document.createElement('b'), s = document.createElement('small');
                        li.id = 'mail-found-' + i; li.setAttribute('role', 'option');
                        img.src = 'art.php?k=face&id=' + p.id + '&v=' + Math.floor(Date.now() / 3600000); img.alt = ''; img.width = 32; img.height = 32;
                        b.textContent = p.name; s.textContent = 'Level ' + p.level;
                        li.append(img, b, s);
                        li.addEventListener('mousedown', function (e) { e.preventDefault(); pick(p.name); });
                        return li;
                    }));
                    at = -1; list.hidden = !found.length; input.setAttribute('aria-expanded', found.length ? 'true' : 'false');
                }).catch(close);
            }, 180);
        });
        input.addEventListener('keydown', function (e) {
            if (list.hidden) { return; }
            if (e.key === 'ArrowDown') { e.preventDefault(); mark(at + 1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); mark(at - 1); }
            else if (e.key === 'Enter' && at >= 0) { e.preventDefault(); pick(list.children[at].querySelector('b').textContent); }
            else if (e.key === 'Escape') { close(); }
        });
        input.addEventListener('blur', close);
    }
    document.addEventListener('mcc:swap', open);
    open();
})();
