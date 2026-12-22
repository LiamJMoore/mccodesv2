/* MCCodes engine v4: the chat room. Asks for new messages every few seconds while the page is in front, less often when it is not,
   and sends without leaving the page. A message shows at once, greyed, and is only drawn as sent when the server says so. */
(function () {
    'use strict';
    var FAST = 2500, HIDDEN = 30000, HERE = 25000;      // ms between polls in front, in a background tab, and between looks at who is here
    var room = null;

    function mix(form) { return Object.keys(form).map(function (k) { return MCC.enc(k) + '=' + MCC.enc(form[k]); }).join('&'); }
    function ask(url, form) {
        var o = { credentials: 'same-origin', headers: { 'Accept': 'application/json' } };
        if (form) { o.method = 'POST'; o.headers['Content-Type'] = 'application/x-www-form-urlencoded'; o.body = mix(form); }
        return fetch(url, o).then(function (r) { return r.json(); });
    }
    function nonce() {
        var a = new Uint8Array(10); crypto.getRandomValues(a);
        return Array.from(a, function (n) { return ('0' + n.toString(16)).slice(-2); }).join('');
    }
    function node(html) { var t = document.createElement('template'); t.innerHTML = html; return t.content.firstElementChild; }      // html comes from chat_line() only, which escapes it

    function start(box) {
        var log = box.querySelector('.chat-log'), form = box.querySelector('.chat-say'), text = form.querySelector('textarea');
        var left = form.querySelector('.chat-left'), jump = box.querySelector('.chat-jump'), state = box.querySelector('.chat-state'), quiet = box.querySelector('.chat-quiet');
        var which = box.dataset.room, max = +box.dataset.max, group = +box.dataset.group;
        var me = { box: box, timer: 0, last: +box.dataset.last, looked: Date.now(), misses: 0, busy: false, dead: false };
        var url = 'chat.php?room=' + which;

        function low() { return log.scrollHeight - log.scrollTop - log.clientHeight < 60; }
        function toEnd() { log.scrollTop = log.scrollHeight; jump.hidden = true; }
        function clocks(root) {
            root.querySelectorAll('.chat-head time').forEach(function (t) {          // the reader's own clock, not the server's
                var d = new Date(t.dateTime);
                if (!isNaN(d)) { t.textContent = d.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }); t.title = d.toLocaleString(); }
            });
            root.querySelectorAll('[data-reply]').forEach(function (b) { b.hidden = false; });
        }
        function regroup() {
            var prev = null;
            log.querySelectorAll('li').forEach(function (li) {
                li.classList.toggle('same', !!prev && prev.dataset.by === li.dataset.by && li.dataset.at - prev.dataset.at < group);
                prev = li;
            });
            quiet.hidden = !!log.children.length;
        }
        function put(li, instead) {
            if (!li || (li.id && document.getElementById(li.id))) { if (instead) { instead.remove(); } return; }
            clocks(li);
            if (instead) { instead.replaceWith(li); return; }
            var after = Array.from(log.children).filter(function (x) { return x.classList.contains('wait'); })[0];      // what is still being sent stays last
            log.insertBefore(li, after || null);
        }
        function say(words) { state.hidden = !words; state.textContent = words || ''; }

        function poll() {
            clearTimeout(me.timer);
            if (me.dead) { return; }
            if (me.busy) { me.timer = setTimeout(poll, 400); return; }
            var look = document.hidden ? false : Date.now() - me.looked > HERE;
            me.busy = true;
            ask(url + '&key=' + box.dataset.key + '&after=' + me.last + (document.hidden ? '&quiet=1' : '') + (look ? '&here=1' : ''))
                .then(function (d) {
                    if (d.moved) { me.dead = true; log.replaceChildren(); form.hidden = true; say(d.why); setTimeout(function () { location.href = which === 'gang' ? 'chat.php' : url; }, 1800); return; }
                    if (!d.ok) { me.dead = true; form.hidden = true; say(d.why); return; }
                    if (me.misses) { me.misses = 0; say(''); }
                    var end = low(), mine = false;
                    d.messages.forEach(function (m) {
                        var li = node(m.html), waiting = li.dataset.n && log.querySelector('li.wait[data-n="' + li.dataset.n + '"]');
                        mine = mine || !!waiting;
                        put(li, waiting);
                    });
                    d.gone.forEach(function (id) { var li = document.getElementById('chat-' + id); if (li) { li.remove(); } });
                    me.last = Math.max(me.last, d.last);
                    if (d.messages.length || d.gone.length) {
                        regroup();
                        if (end || mine) { toEnd(); } else if (d.messages.length) { jump.hidden = false; }
                    }
                    if (d.here) {
                        me.looked = Date.now();
                        box.querySelector('.chat-count').textContent = d.here.count;
                        var list = box.querySelector('.chat-here');
                        if (list.dataset.was !== d.here.html) { list.innerHTML = d.here.html; list.dataset.was = d.here.html; }
                        if (d.barred && !form.hidden) { form.hidden = true; var t = document.createElement('template'); t.innerHTML = d.barred; say(t.content.textContent); }
                    }
                })
                .catch(function () { if (++me.misses > 1) { say('No connection. Trying again.'); } })
                .finally(function () {
                    me.busy = false;
                    if (!me.dead) { me.timer = setTimeout(poll, document.hidden ? HIDDEN : Math.min(FAST * Math.max(1, me.misses), 20000)); }
                });
        }

        function waiting(words, n) {
            var li = document.createElement('li'), p = document.createElement('p'), s = document.createElement('p');
            li.className = 'wait mine'; li.dataset.n = n; li.dataset.words = words;
            p.className = 'chat-text'; p.textContent = words;
            s.className = 'chat-fate'; s.textContent = 'Sending';
            li.append(p, s);
            return li;
        }
        function failed(li, why, again) {
            li.classList.add('failed');
            var s = li.querySelector('.chat-fate');
            s.textContent = 'Not sent. ' + why + ' ';
            [[again, 'Try again', function () { li.classList.remove('failed'); s.textContent = 'Sending'; send(li); }],
             [true, 'Edit', function () { text.value = li.dataset.words + (text.value ? ' ' + text.value : ''); li.remove(); size(); text.focus(); }]].forEach(function (b) {
                if (!b[0]) { return; }
                var x = document.createElement('button');
                x.type = 'button'; x.className = 'ghost'; x.textContent = b[1]; x.addEventListener('click', b[2]);
                s.appendChild(x);
            });
            toEnd();
        }
        function send(li) {
            ask(url + '&json=1', { tk: box.dataset.tk, key: box.dataset.key, nonce: li.dataset.n, text: li.dataset.words })
                .then(function (d) {
                    if (!d.ok) { var t = document.createElement('template'); t.innerHTML = d.why; failed(li, t.content.textContent, true); return; }
                    var end = low();
                    if (li.isConnected) { put(node(d.html), li); }
                    regroup();
                    if (end) { toEnd(); }
                })
                .catch(function () { failed(li, 'No answer from the server.', true); });      // the nonce makes a second try safe
        }

        function size() {
            text.style.height = 'auto'; text.style.height = Math.min(text.scrollHeight + 2, 140) + 'px';
            var n = max - Array.from(text.value.trim()).length;
            left.hidden = n > 60; left.textContent = n; left.classList.toggle('over', n < 0);
            form.querySelector('button').disabled = n < 0;
        }
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var words = text.value.trim();
            if (!words || Array.from(words).length > max) { text.focus(); return; }
            var li = waiting(words, nonce());
            log.appendChild(li); quiet.hidden = true;
            text.value = ''; size(); toEnd(); text.focus();
            send(li);
        });
        text.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); form.requestSubmit(); }
        });
        text.addEventListener('input', size);
        jump.addEventListener('click', toEnd);
        log.addEventListener('scroll', function () { if (low()) { jump.hidden = true; } });
        log.addEventListener('click', function (e) {
            var b = e.target.closest('[data-reply]');
            if (!b) { return; }
            text.value = '@' + b.dataset.reply + ' ' + text.value; size(); text.focus();
            b.closest('details').open = false;
        });
        // the menu on a message: done here, in place, so the page and the draft stay as they are
        box.addEventListener('submit', function (e) {
            var f = e.target;
            if (!f.matches('[data-chat-act]')) { return; }
            e.preventDefault();
            var act = { tk: box.dataset.tk, 'do': e.submitter ? e.submitter.value : '' };
            new FormData(f).forEach(function (v, k) { if (k !== 'tk') { act[k] = v; } });
            ask(url + '&json=1', act).then(function (d) {
                var t = document.createElement('template'); t.innerHTML = d.title ? d.title + '. ' + d.text : d.why || 'That did not go through.';
                MCC.note(t.content.textContent);
                (d.hide || []).forEach(function (id) { var li = document.getElementById('chat-' + id); if (li) { li.remove(); } });
                if (d.by) { log.querySelectorAll('li[data-by="' + d.by + '"]').forEach(function (li) { li.remove(); }); regroup(); if (!text.value) { MCC.refresh(url); } return; }
                f.closest('details') && (f.closest('details').open = false);
                regroup();
            }).catch(function () { MCC.note('No connection. Nothing was sent.'); });
        });

        clocks(box); regroup(); toEnd(); size();
        me.wake = poll;
        me.timer = setTimeout(poll, FAST);
        return me;
    }
    function stop() { if (room) { clearTimeout(room.timer); room.dead = true; room = null; } }
    function boot() { var box = document.querySelector('[data-chat]'); stop(); if (box && window.fetch && window.MCC) { room = start(box); } }
    document.addEventListener('visibilitychange', function () { if (room && !document.hidden) { room.wake(); } });
    window.addEventListener('online', function () { if (room) { room.wake(); } });
    document.addEventListener('mcc:swap', boot);
    document.addEventListener('mcc:leave', stop);          // the page is about to be replaced by another
    // one menu open at a time, and a click elsewhere closes it
    document.addEventListener('click', function (e) { document.querySelectorAll('.chat-more[open]').forEach(function (d) { if (!d.contains(e.target)) { d.open = false; } }); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { document.querySelectorAll('.chat-more[open]').forEach(function (d) { d.open = false; d.querySelector('summary').focus(); }); } });
    boot();
})();
