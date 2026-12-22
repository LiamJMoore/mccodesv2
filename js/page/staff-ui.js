/* The staff area: the search box, saved replies, and the live preview beside a form. Everything works without it. */
(function () {
    'use strict';
    function later(fn, ms) { var t; return function () { var a = arguments; clearTimeout(t); t = setTimeout(function () { fn.apply(null, a); }, ms); }; }

    /* results under the search box as you type; arrows move, Enter opens, Escape closes */
    document.addEventListener('input', function (e) {
        var box = e.target.closest && e.target.closest('.desk-find');
        if (box) { find(box); }
    });
    var asked = 0;
    var find = later(function (box) {
        var q = box.elements.q.value.trim(), out = box.querySelector('.desk-found'), n = ++asked;
        if (!q) { out.hidden = true; return; }
        fetch('staff_find.php?part=1&q=' + encodeURIComponent(q), { credentials: 'same-origin' }).then(function (r) { return r.ok ? r.arrayBuffer() : Promise.reject(); }).then(function (b) {
            if (n !== asked) { return; }
            out.innerHTML = new TextDecoder('windows-1252').decode(b);
            out.hidden = false;
        }).catch(function () { out.hidden = true; });
    }, 160);
    document.addEventListener('keydown', function (e) {
        var typing = /^(INPUT|TEXTAREA|SELECT)$/.test((document.activeElement || {}).tagName || '');
        if (e.key === '/' && !typing && !e.ctrlKey && !e.metaKey) {
            var first = document.querySelector('.desk-find input');
            if (first) { e.preventDefault(); first.focus(); }
            return;
        }
        var box = document.activeElement && document.activeElement.closest && document.activeElement.closest('.desk-find');
        if (!box) { return; }
        var out = box.querySelector('.desk-found'), links = [].slice.call(out.querySelectorAll('a')), at = links.findIndex(function (a) { return a.classList.contains('at'); });
        if (e.key === 'Escape') { out.hidden = true; box.elements.q.focus(); }
        if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && links.length && !out.hidden) {
            e.preventDefault();
            links.forEach(function (a) { a.classList.remove('at'); });
            at = (at + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
            links[at].classList.add('at');
            links[at].scrollIntoView({ block: 'nearest' });
        }
        if (e.key === 'Enter' && !out.hidden && at > -1 && document.activeElement === box.elements.q) { e.preventDefault(); location.href = links[at].href; }
    });
    document.addEventListener('click', function (e) {
        document.querySelectorAll('.desk-find').forEach(function (b) { if (!b.contains(e.target)) { b.querySelector('.desk-found').hidden = true; } });
    });

    /* a saved reply goes into the box it belongs to, where it can still be changed */
    function setup() {
        document.querySelectorAll('select[data-reply-to]').forEach(function (s) { s.hidden = false; });
        document.querySelectorAll('.set-find').forEach(function (s) { s.hidden = false; });
        document.querySelectorAll('form').forEach(function (f) { if (f.querySelector('[data-preview]') && !f.dataset.pv) { f.dataset.pv = '1'; preview(f); } });
    }
    document.addEventListener('change', function (e) {
        var to = e.target.dataset && e.target.dataset.replyTo && document.getElementById(e.target.dataset.replyTo);
        if (to && e.target.value) { to.value = (to.value ? to.value.replace(/\s*$/, '\n') : '') + e.target.value; to.focus(); e.target.selectedIndex = 0; }
    });

    /* narrow the settings to those that hold every word typed */
    document.addEventListener('input', function (e) {
        if (e.target.id !== 'set-q') { return; }
        var words = e.target.value.toLowerCase().split(/\s+/).filter(Boolean);
        document.querySelectorAll('.set-group').forEach(function (g) {
            var any = false;
            g.querySelectorAll('.set-row').forEach(function (r) { r.hidden = !words.every(function (w) { return r.dataset.words.indexOf(w) > -1; }); any = any || !r.hidden; });
            g.hidden = !any;
        });
    });

    /* what players will see, drawn by the server from what is in the form now */
    var preview = later(function (form) {
        var into = form.querySelector('[data-preview]');
        if (!into) { return; }
        var data = new URLSearchParams();
        new FormData(form).forEach(function (v, k) { if (k !== 'verf' && typeof v === 'string') { data.append(k, v); } });
        var url = into.dataset.preview;
        fetch(url + (url.indexOf('?') > -1 ? '&' : '?') + data.toString(), { credentials: 'same-origin' }).then(function (r) { return r.ok ? r.arrayBuffer() : Promise.reject(); }).then(function (b) {
            into.innerHTML = new TextDecoder('windows-1252').decode(b);
        }).catch(function () {});
    }, 220);
    document.addEventListener('input', function (e) { if (e.target.form && e.target.form.querySelector('[data-preview]')) { preview(e.target.form); } });
    document.addEventListener('mcc:swap', setup);
    setup();
    document.querySelectorAll('.desk-tabs .on, .folder-tabs .on').forEach(function (a) { var bar = a.parentNode; bar.scrollLeft = a.offsetLeft - bar.offsetLeft - (bar.clientWidth - a.offsetWidth) / 2; });
}());
