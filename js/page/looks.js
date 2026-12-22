/* LMCodes: the mirror. A person is a short code of letters (person_encode() in engine/Person.php); every radio button knows its
   place in it (data-at on the fieldset) and its letters (data-c), so trying something on is only a new picture address. */
(function () {
    'use strict';
    document.documentElement.classList.add('js');
    var soon = 0;
    function mirror() { return document.getElementById('mirror'); }
    function put(code, at, c) { return code.slice(0, at) + c + code.slice(at + c.length); }
    function address(img, code) {
        var u = new URL(img.getAttribute('src'), location.href);
        u.searchParams.set('c', code);
        return 'art.php' + u.search;
    }
    function thumbs(details, code) {                // the small pictures of an open drawer are of you as you are now
        details.querySelectorAll('fieldset[data-at]').forEach(function (f) {
            f.querySelectorAll('label').forEach(function (l) {
                var img = l.querySelector('img'), i = l.querySelector('input');
                if (img) { img.src = address(img, put(code, +f.dataset.at, i.dataset.c)); }
            });
        });
    }
    function bill() {
        var el = document.getElementById('bill'), m = mirror();
        if (!el) { return; }
        var prices = JSON.parse(el.dataset.prices), need = {}, sum = 0, words = [];
        document.querySelectorAll('fieldset[data-trade]').forEach(function (f) {
            if (f.dataset.trade && m.dataset.code.charAt(+f.dataset.at) !== m.dataset.was.charAt(+f.dataset.at)) { need[f.dataset.trade] = 1; }
        });
        Object.keys(need).forEach(function (t) { sum += prices[t][1]; words.push(prices[t][0].split(',')[0] + ' $' + prices[t][1].toLocaleString('en-US')); });
        el.textContent = words.length === 0 ? 'You pay for what you change.' : words.join(', ') + (words.length > 1 ? '. Together $' + sum.toLocaleString('en-US') : '') + '.';
    }
    function points() {
        var dl = document.getElementById('points'), sum = {}, most = 0, leads = 0;
        if (!dl) { return; }
        document.querySelectorAll('fieldset[data-slot] input:checked').forEach(function (i) { if (i.dataset.air) { sum[i.dataset.air] = (sum[i.dataset.air] || 0) + (+i.dataset.n); } });
        Object.keys(sum).forEach(function (a) { most = Math.max(most, sum[a]); });
        Object.keys(sum).forEach(function (a) { leads += sum[a] === most ? 1 : 0; });
        dl.querySelectorAll('div').forEach(function (d) {
            var n = sum[d.dataset.air] || 0;
            d.querySelector('dd').textContent = n;
            d.classList.toggle('lead', n > 0 && n === most && leads === 1 && n >= +dl.dataset.enough);
        });
    }
    function show(code) {
        var m = mirror(), small = document.querySelector('.sizes .small');
        m.dataset.code = code;
        m.src = address(m, code);
        if (small) { small.src = m.src; }
        bill();
        points();
    }
    document.addEventListener('change', function (e) {
        var m = mirror(), i = e.target, f = i.closest && i.closest('fieldset');
        if (!m || !f || i.type !== 'radio' || !i.closest('.studio')) { return; }
        if (f.dataset.at) {
            show(put(m.dataset.code, +f.dataset.at, i.dataset.c));
            clearTimeout(soon);
            soon = setTimeout(function () { var d = f.closest('details'); if (d && f.parentNode.querySelectorAll('fieldset').length > 1) { thumbs(d, m.dataset.code); } }, 500);
        } else if (f.dataset.pose || f.dataset.place) {
            var u = new URL(m.getAttribute('src'), location.href);
            u.searchParams.set(i.name, i.value);
            m.src = 'art.php' + u.search;
        }
    });
    document.addEventListener('toggle', function (e) {
        var m = mirror(), d = e.target;
        if (m && d.open && d.closest && d.closest('.studio')) { thumbs(d, m.dataset.code); }
    }, true);
    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('#somebody'), m = mirror();
        if (!b || !m) { return; }
        e.preventDefault();
        var code = m.dataset.code;
        document.querySelectorAll('fieldset[data-trait]').forEach(function (f) {
            var all = f.querySelectorAll('input'), k = f.dataset.trait, pick = all[Math.floor(Math.random() * all.length)];
            if ((k === 'scar' || k === 'mark' || k === 'specs' || k === 'beard' || k === 'paint') && Math.random() < 0.6) { pick = all[0]; }
            pick.checked = true;
            code = put(code, +f.dataset.at, pick.dataset.c);
        });
        show(code);
        document.querySelectorAll('.studio details[open]').forEach(function (d) { thumbs(d, code); });
    });
    document.addEventListener('mcc:swap', function () {        // the new face in the player's card as well
        var me = document.getElementById('my-face'), a = document.querySelector('.player .avatar img');
        if (me && a) { a.src = me.dataset.src; }
        points();
    });
    points();
})();
