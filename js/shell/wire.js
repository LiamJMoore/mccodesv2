/* Harrow Cross v4: any feed marked data-wire (the Wire itself, the short one on the dashboard) picks up new lines by
   itself, when js/shell/channel.js hears that there are some. If the reader has scrolled down, the lines wait behind a button instead of moving what they are reading. */
(function () {
    'use strict';
    var waiting = '';

    function feed() { return document.querySelector('ol[data-wire]'); }
    function place(list, html) {
        var box = document.createElement('ol');
        box.innerHTML = html;                       // our own server's list items, already escaped there
        var fresh = Array.from(box.children).filter(function (li) { return !list.querySelector('[data-id="' + li.getAttribute('data-id') + '"]'); });
        fresh.reverse().forEach(function (li) { li.classList.add('fresh'); list.insertBefore(li, list.firstChild); });
        var keep = parseInt(list.getAttribute('data-keep'), 10) || 100;
        while (list.children.length > keep) { list.removeChild(list.lastChild); }
        var empty = document.querySelector('[data-wire-empty]');
        if (empty && fresh.length) { empty.remove(); }
    }
    function button(list) {
        var b = document.getElementById('wire-new'), n = (waiting.match(/data-id=/g) || []).length;
        if (!n) { if (b) { b.remove(); } return; }
        if (!b) {
            b = document.createElement('button');
            b.id = 'wire-new'; b.type = 'button'; b.setAttribute('aria-live', 'polite');
            b.addEventListener('click', function () { place(feed(), waiting); waiting = ''; b.remove(); feed().scrollIntoView({ block: 'center', behavior: window.MCC && MCC.calm ? 'auto' : 'smooth' }); });
            list.parentNode.insertBefore(b, list);
        }
        b.textContent = n + ' new';
    }
    function check() {
        var list = feed();
        if (!list || document.hidden || !window.fetch) { return; }
        var after = list.getAttribute('data-after');
        fetch('wire.php?after=' + after + '&kind=' + encodeURIComponent(list.getAttribute('data-wire')) + (list.hasAttribute('data-days') ? '&days=1' : ''), { credentials: 'same-origin' })
            .then(function (r) { return r.ok && !r.redirected ? r.arrayBuffer() : null; })
            .then(function (b) {
                var html = b ? new TextDecoder('windows-1252').decode(b) : '';
                var top = html.match(/^<li[^>]*data-id='(\d+)'/);
                if (!top || feed() !== list || list.getAttribute('data-after') !== after) { return; }
                list.setAttribute('data-after', top[1]);
                if (list.hasAttribute('data-days') && list.getBoundingClientRect().top < 0) { waiting = html + waiting; button(list); } else { place(list, html); }
            }).catch(function () { /* offline: try again next time */ });
    }
    function ages() {
        var now = Date.now() / 1000;
        document.querySelectorAll('.wire [data-at]').forEach(function (el) {
            var s = Math.max(0, now - el.getAttribute('data-at'));
            el.textContent = s < 60 ? 'just now' : s < 3600 ? Math.floor(s / 60) + 'm' : s < 86400 ? Math.floor(s / 3600) + 'h' : Math.floor(s / 86400) + 'd';
        });
    }
    document.addEventListener('mcc:wire', check);
    setInterval(ages, 60000);
    document.addEventListener('visibilitychange', check);
    document.addEventListener('mcc:swap', function () { waiting = ''; });
})();
