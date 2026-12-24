/* The city map: tapping a place says what it is before you go. Without this script each place is a plain link. */
(function () {
    'use strict';
    var card = null, from = null;

    function close(refocus) {
        if (!card) { return; }
        card.remove(); card = null;
        from.classList.remove('on');
        if (refocus) { from.focus({ preventScroll: true }); }
        from = null;
    }
    function el(tag, text, cls) { var n = document.createElement(tag); if (text) { n.textContent = text; } if (cls) { n.className = cls; } return n; }

    function open(place) {
        close(false);
        from = place;
        place.classList.add('on');
        var city = place.closest('.city'), pan = place.closest('.city-pan'), name = place.querySelector('span').textContent, mark = place.querySelector('em');
        card = el('div', '', 'place-card');
        card.setAttribute('role', 'dialog');
        card.setAttribute('aria-label', name);
        var line = el('p', place.getAttribute('data-line')), go = el('a', 'Go', 'btn'), x = el('button', '\u00d7');
        line.id = 'place-line';
        go.href = place.getAttribute('href');
        go.setAttribute('aria-describedby', 'place-line');
        go.setAttribute('aria-label', 'Go to ' + name);
        x.type = 'button';
        x.setAttribute('aria-label', 'Close');
        x.addEventListener('click', function () { close(true); });
        card.append(el('h5', name), line);
        if (mark && place.classList.contains('waiting')) { card.append(el('p', 'Waiting for you: ' + mark.textContent, 'waits')); }
        card.append(go, x);
        place.parentNode.after(card);
        // beside the place, inside what can be seen of the map
        var c = city.getBoundingClientRect(), p = place.getBoundingClientRect(), v = pan.getBoundingClientRect(), w = card.offsetWidth, h = card.offsetHeight;
        var left = p.right + 8 + w < v.right ? p.right + 8 : p.left - 8 - w;
        var top = p.top + p.height / 2 - h / 2;
        if (left < v.left + 8) {                       // no room at either side: above or below
            left = Math.max(v.left + 8, Math.min(p.left + p.width / 2 - w / 2, v.right - w - 8));
            top = p.bottom + h + 8 < c.bottom ? p.bottom + 4 : p.top - h - 4;
        }
        card.style.left = left - c.left + 'px';
        card.style.top = Math.max(6, Math.min(top - c.top, c.height - h - 6)) + 'px';
        go.focus({ preventScroll: true });
    }

    document.addEventListener('click', function (e) {
        var place = e.target.closest('.place'), chip = e.target.closest('[data-district]');
        if (e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
        if (place) {
            if (place === from) { return; }            // a second tap goes there
            e.preventDefault();
            open(place);
        } else if (chip) {
            e.preventDefault();
            show(chip.getAttribute('data-district'), true);
        } else if (card && !card.contains(e.target)) { close(false); }
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && card) { close(true); } });

    // on a phone: the row of districts moves the map, and shows which one is in view
    function middle(id) {
        var li = Array.from(document.querySelectorAll('#d-' + id + ' li')), pan = document.querySelector('.city-pan');
        var xs = li.map(function (n) { var b = n.getBoundingClientRect(); return b.left + b.width / 2; });
        return (Math.min.apply(null, xs) + Math.max.apply(null, xs)) / 2 - pan.getBoundingClientRect().left + pan.scrollLeft;
    }
    var picked = '';
    function show(id, smooth) {
        var pan = document.querySelector('.city-pan');
        picked = id;
        pan.scrollTo({ left: middle(id) - pan.clientWidth / 2, behavior: smooth && !(window.MCC && MCC.calm) ? 'smooth' : 'auto' });
        light(id);
        var head = document.querySelector('#d-' + id + ' h4').getBoundingClientRect();
        if (head.top < 90 || head.bottom > innerHeight - 220) { scrollTo({ top: head.top + scrollY - 150, behavior: smooth && !(window.MCC && MCC.calm) ? 'smooth' : 'auto' }); }
    }
    function light(id) {
        document.querySelectorAll('[data-district]').forEach(function (a) {
            var on = a.getAttribute('data-district') === id;
            a.classList.toggle('on', on);
            if (on) {
                a.setAttribute('aria-current', 'true');
                var row = a.parentNode;
                row.scrollLeft = a.offsetLeft - row.offsetLeft - (row.clientWidth - a.offsetWidth) / 2;
            } else { a.removeAttribute('aria-current'); }
        });
    }
    var here = document.querySelector('.hub-tabs .on');             // the page of one district: its name is in view in the row of them
    if (here) { here.parentNode.scrollLeft = here.offsetLeft - 120; }
    var pan = document.querySelector('.city-pan'), wait = 0;
    if (pan && document.querySelector('.districts').offsetWidth) {
        light(document.querySelector('[data-district]').getAttribute('data-district'));
        pan.addEventListener('scroll', function () {
            clearTimeout(wait);
            wait = setTimeout(function () {
                var now = pan.scrollLeft + pan.clientWidth / 2, best = '', gap = 1e9;
                document.querySelectorAll('[data-district]').forEach(function (a) {
                    var id = a.getAttribute('data-district'), d = Math.abs(middle(id) - now);
                    if (d < gap - 1 || (Math.abs(d - gap) <= 1 && id === picked)) { gap = d; best = id; }
                });
                light(best);
            }, 90);
        }, { passive: true });
    }
})();
