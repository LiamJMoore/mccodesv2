/* The auction house: another lot without leaving the page, the calls as the clock runs down, and the room as others bid.
   It asks only whether anything changed. The page is drawn afresh when it has, unless the player is typing: then it says so. */
(function () {
    'use strict';
    var told = '';
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[data-lot]');
        if (!a || !window.MCC || e.ctrlKey || e.metaKey || e.shiftKey || e.button) { return; }
        e.preventDefault();
        MCC.refresh(a.href).then(function (ok) {
            if (ok === false) { location.href = a.href; return; }
            var b = document.querySelector('.block');
            if (b) { b.scrollIntoView({ block: 'center', behavior: MCC.calm ? 'auto' : 'smooth' }); }
        });
    });
    document.addEventListener('mcc:swap', function (e) { if (/auction\.php/.test(e.detail.url || '')) { history.replaceState(null, '', e.detail.url); } });
    // the starting price is what a shop pays for what is chosen, until the player types one. It is set as the field's own value, so it does not count as typing
    function price() {
        var f = document.querySelector('.sell-form'), g = f && f.querySelector('[name=inv]:checked');
        if (!g) { return; }
        var sum = Math.min(2000000000, Number(g.getAttribute('data-shop') || 0) * Number(f.elements.qty.value.replace(/[^\d]/g, '') || 1));
        f.elements.start.defaultValue = sum > 0 ? sum : '';
    }
    document.addEventListener('input', function (e) { if (e.target.closest && e.target.closest('.sell-form') && e.target.name !== 'start') { price(); } });
    document.addEventListener('mcc:swap', price);
    price();
    function typing() {
        return Array.from(document.querySelectorAll('.page input[type=text]')).some(function (i) { return i === document.activeElement || i.value !== i.defaultValue; });
    }
    function check() {
        var root = document.querySelector('[data-auction]');
        if (!root || document.hidden || document.querySelector('form.sending')) { return; }
        fetch('auction.php?live=1', { credentials: 'same-origin' }).then(function (r) { return r.ok && !r.redirected ? r.json() : null; }).then(function (d) {
            if (!d || document.querySelector('[data-auction]') !== root || d.state === root.getAttribute('data-auction')) { return; }
            if (!typing()) { MCC.refresh(); } else if (told !== d.state) { told = d.state; MCC.note('Somebody has bid. The figures here have moved.'); }
        }).catch(function () { /* offline: try again next time */ });
    }
    setInterval(check, 9000);
    document.addEventListener('visibilitychange', check);
    setInterval(function () {
        var t = document.querySelector('.clock [data-left]'), c = document.querySelector('[data-call]');
        if (!t || !c) { return; }
        var n = Number(t.getAttribute('data-left')), say = n <= 20 ? 'Going twice' : n <= 60 ? 'Going once' : n <= 120 ? 'Last bids, please' : 'Closes in';
        if (c.textContent !== say) { c.textContent = say; }
        document.querySelector('.block').classList.toggle('hot', n <= 120);
    }, 1000);
})();
