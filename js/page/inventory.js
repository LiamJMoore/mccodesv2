/* LMCodes: inventory.php. Finding, sorting and picking in the bag without asking the server again. Without this the same
   box, links and boxes to tick work with a page load each (engine/mods/Kit.php). The page brings the first stacks; the rest
   are fetched once, when something needs them. */
(function () {
    'use strict';
    var bag, list, all, form, box, sort, count, view, asked, collator = window.Intl ? new Intl.Collator() : null;

    function tiles() { return Array.from(list.children); }
    function num(li, k) { return parseInt(li.getAttribute('data-' + k), 10) || 0; }
    function name(li) { return li.querySelector('b').textContent; }
    function money(n) { return '$' + String(n).replace(/\B(?=(\d{3})+$)/g, ','); }

    /** Everything in the bag, on the page. Called as often as you like; it is fetched once. */
    function whole() {
        if (all) { return Promise.resolve(); }
        if (!asked) {
            bag.classList.add('waiting');
            var mine = list;
            asked = fetch('inventory.php?tiles=1', { credentials: 'same-origin' }).then(function (r) {
                if (!r.ok || !/text\/html/.test(r.headers.get('Content-Type') || '')) { throw new Error('no'); }
                return r.arrayBuffer();
            }).then(function (b) {
                if (mine !== list) { return; }                       // the page has moved on
                var had = {}, got = new DOMParser().parseFromString('<ul>' + new TextDecoder('windows-1252').decode(b) + '</ul>', 'text/html').querySelector('ul');
                if (!got.children.length) { throw new Error('nothing'); }
                list.querySelectorAll(':checked').forEach(function (c) { had[c.value] = 1; });
                list.replaceChildren.apply(list, Array.from(document.importNode(got, true).childNodes));
                list.querySelectorAll('input').forEach(function (c) { c.checked = !!had[c.value]; });
                all = true;
                bag.querySelectorAll('.more,.names').forEach(function (n) { n.remove(); });
            }).finally(function () { bag.classList.remove('waiting'); asked = null; });
        }
        return asked;
    }

    function address(extra) {
        var q = new URLSearchParams();
        if (view.q) { q.set('q', view.q); }
        if (view.kind) { q.set('kind', view.kind); }
        if (view.sort !== 'name') { q.set('sort', view.sort); }
        if (extra) { q.set('do', extra); }
        return 'inventory.php' + (q.toString() ? '?' + q : '');
    }

    /** Show what is asked for, in the order it is asked for. If the rest cannot be had, let the server do it. */
    function look() {
        view.q = box.value.trim();
        view.sort = sort.value;
        var now = view;
        return whole().then(function () {
            if (now !== view) { return; }
            var q = view.q.toLowerCase(), key = { worth: 'w', number: 'n', 'new': 'i' }[view.sort], n = 0, order = tiles();
            order.sort(function (a, b) {
                var d = key ? num(b, key) - num(a, key) : 0;
                return d || (collator ? collator.compare(name(a), name(b)) : name(a) < name(b) ? -1 : 1);
            });
            order.forEach(function (li) {
                var yes = (!view.kind || (view.kind < 0 ? li.hasAttribute('data-s') : num(li, 'k') === view.kind)) && name(li).toLowerCase().indexOf(q) >= 0;
                li.hidden = !yes;
                n += yes ? 1 : 0;
            });
            list.append.apply(list, order);
            count.textContent = !n ? (view.q ? 'Nothing here is called that.' : 'Nothing here.') : view.q || view.kind ? n + (n === 1 ? ' kind' : ' kinds') : '';
            bag.querySelectorAll('.kinds a').forEach(function (a) {
                var on = parseInt(a.getAttribute('data-kind'), 10) === view.kind;
                a.classList.toggle('on', on);
                if (on) { a.setAttribute('aria-current', 'true'); } else { a.removeAttribute('aria-current'); }
            });
            history.replaceState(history.state, '', address());
            form.setAttribute('action', address('bag'));
            total();
        }).catch(function () { location.href = address(); });
    }

    /** What the ticks come to. */
    function total() {
        var much = form.elements.much.value, kinds = 0, things = 0, worth = 0, most = parseInt(bag.getAttribute('data-most'), 10), said = bag.querySelector('.picked');
        list.querySelectorAll(':checked').forEach(function (c) {
            var li = c.closest('li'), n = num(li, 'n'), some = much === 'one' ? 1 : much === 'spare' ? n - 1 : n;
            if (some > 0) { kinds++; things += some; worth += num(li, 'w') / n * some; }
        });
        said.textContent = !kinds ? 'Tick what you mean' : kinds > most ? kinds + ' kinds: ' + most + ' is the most' : things + (things === 1 ? ' thing, ' : ' things, ') + money(Math.round(worth));
        bag.querySelectorAll('.several button').forEach(function (b) { b.disabled = !kinds || kinds > most; });
    }

    function start() {
        bag = document.getElementById('bag');
        if (!bag) { return; }
        list = bag.querySelector('.tiles'); form = bag.querySelector('.bagform'); box = document.getElementById('bag-q'); sort = document.getElementById('bag-sort'); count = bag.querySelector('.count');
        var on = bag.querySelector('.kinds .on');
        all = parseInt(bag.getAttribute('data-all'), 10) === list.children.length;
        asked = null;
        view = { q: box.value, kind: on ? parseInt(on.getAttribute('data-kind'), 10) : 0, sort: sort.value };
        bag.classList.add('live');
        total();
    }
    start();
    document.addEventListener('mcc:swap', function () {
        start();
        var ask = document.getElementById('sure');                  // the question is at the top, the button was far down
        if (ask) { ask.scrollIntoView({ block: 'center' }); ask.querySelector('button').focus({ preventScroll: true }); }
    });

    function at(e, what) { return bag && bag.isConnected && e.target.closest ? e.target.closest(what) : null; }
    document.addEventListener('input', function (e) { if (at(e, '#bag-q')) { look(); } });
    document.addEventListener('change', function (e) {
        if (at(e, '#bag-sort')) { look(); } else if (at(e, '.tiles input,.several select')) { total(); }
    });
    document.addEventListener('submit', function (e) { if (at(e, '.bagfind')) { e.preventDefault(); look(); } });
    // before js/shell/go.js follows them
    document.addEventListener('click', function (e) {
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.button) { return; }
        var a = at(e, '.kinds a,.next,.pick');
        if (!a || !bag.contains(a)) { return; }
        e.preventDefault(); e.stopPropagation();
        if (a.classList.contains('pick')) {
            var on = bag.classList.toggle('picking');
            a.textContent = on ? 'Done picking' : 'Pick several';
            if (!on) { list.querySelectorAll(':checked').forEach(function (c) { c.checked = false; }); }
            total();
        } else {
            if (a.hasAttribute('data-kind')) { view.kind = parseInt(a.getAttribute('data-kind'), 10); }
            look();
        }
    }, true);
}());
