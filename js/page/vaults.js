/* LMCodes: the Drafting Room, the part every face of it shares: squares, tokens, asking the server, and fetching the rest. A night and a night
   watched again are js/page/vaults-play.js, the drafting table is js/page/vaults-table.js; the element that needs one names it in data-part, and
   it is fetched the first time it is on the screen, since a form can lead from one to the other without the page being opened again.
   Each runs once for every time the page is opened, so js/shell/go.js takes its listeners down with the rest. */
(function () {
    'use strict';
    if (!window.MCC || !window.fetch) { return; }
    var W = 12, H = 14, SIDES = ['north', 'east', 'south', 'west'], SVG = 'http://www.w3.org/2000/svg';
    var $ = function (sel, root) { return (root || document).querySelector(sel); };
    var data = function (el, name) { return JSON.parse(el.getAttribute('data-' + name)); };

    function next(at, dir) {
        var x = at % W, to = at + [-W, 1, W, -1][dir];
        return (dir === 1 && x === W - 1) || (dir === 3 && x === 0) || to < 0 || to >= W * H ? -1 : to;
    }
    function way(from, to) { return [0, 1, 2, 3].findIndex(function (d) { return next(from, d) === to; }); }
    function square(at) { return String.fromCharCode(65 + at % W) + (Math.floor(at / W) + 1); }
    function px(at) { return at % W * 20 + 10; }
    function py(at) { return Math.floor(at / W) * 20 + 10; }
    function cells(list) { return Array.from(new Set(list)).map(function (c) { return 'M' + c % W * 20 + ' ' + Math.floor(c / W) * 20 + 'h20v20h-20z'; }).join(''); }
    function layer(svg, name) { return $('[data-l="' + name + '"]', svg); }
    function make(tag, attrs) { var n = document.createElementNS(SVG, tag); Object.keys(attrs).forEach(function (k) { n.setAttribute(k, attrs[k]); }); return n; }
    function use(mark, at, dir) { return make('use', { href: '#vp-' + mark, transform: 'translate(' + px(at) + ' ' + py(at) + ')' + (dir ? ' rotate(' + dir * 90 + ')' : '') }); }
    function fill(el, list) { el.replaceChildren.apply(el, list); }
    /** The square under a finger or a mouse, or -1. */
    function under(svg, e) {
        var m = svg.getScreenCTM(), x = Math.floor((e.clientX - m.e) / m.a / 20), y = Math.floor((e.clientY - m.f) / m.d / 20);
        return x < 0 || y < 0 || x >= W || y >= H ? -1 : y * W + x;
    }
    /** Ask the server: vaults.php, or whatever door the night on the screen names (dare.php). */
    function post(fields) {
        var at = window.MCC.place, night = $('[data-door]');
        return fetch(night ? night.getAttribute('data-door') : 'vaults.php', { method: 'POST', credentials: 'same-origin', keepalive: true, headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Accept': 'application/json' },
            body: Object.keys(fields).concat('js').map(function (k) { return k + '=' + (k === 'js' ? 1 : window.MCC.enc(fields[k])); }).join('&') })
            .then(function (r) { if (!r.ok || !/json/.test(r.headers.get('Content-Type') || '')) { throw new Error('answer'); } return r.json(); })
            .then(function (d) { if (at !== window.MCC.place) { throw new Error('gone'); } return d; });
    }

    /** Put somebody on a square, looking some way; they slide and turn the short way round. */
    function stand(tok, at, dir) {
        var turn = tok.firstElementChild, was = tok.turned === undefined ? +(/rotate\((-?\d+)/.exec(turn.getAttribute('style') || '') || [0, dir * 90])[1] : tok.turned;
        tok.turned = was + ((dir * 90 - was) % 360 + 540) % 360 - 180;
        tok.style.transform = 'translate(' + px(at) + 'px,' + py(at) + 'px)';
        turn.style.transform = 'rotate(' + tok.turned + 'deg)';
    }
    function token(mark, at, dir) {
        var g = make('g', {}), t = make('g', {});
        t.append(make('use', { href: '#vp-' + mark })); g.append(t); stand(g, at, dir);
        return g;
    }
    function trailOf(list) { return list.map(function (c, i) { return (i && way(list[i - 1], c) >= 0 ? 'L' : 'M') + px(c) + ' ' + py(c); }).join(''); }

    var asked = {}, had = {};
    window.MCC.drafts = {
        W: W, H: H, SIDES: SIDES, $: $, data: data, next: next, way: way, square: square, px: px, py: py, cells: cells, layer: layer, make: make, use: use, fill: fill,
        under: under, post: post, stand: stand, token: token, trailOf: trailOf, place: window.MCC.place,
        /** Whether a part may start: once each, and not when it arrives after the player has gone. */
        start: function (name) { var ok = !had[name] && this.place === window.MCC.place; had[name] = 1; return ok; }
    };
    function parts() {
        document.querySelectorAll('main [data-part]').forEach(function (n) {
            var src = n.getAttribute('data-part'), s;
            if (asked[src]) { return; }
            asked[src] = 1;
            s = document.createElement('script');
            s.src = src; s.setAttribute('data-page', '');
            s.onerror = function () { delete asked[src]; };
            document.body.appendChild(s);
        });
    }
    document.addEventListener('click', function (e) {
        var b = e.target.closest ? e.target.closest('[data-sure]') : null;
        if (b && !window.confirm(b.getAttribute('data-sure'))) { e.preventDefault(); }
        b = e.target.closest ? e.target.closest('[data-give]') : null;
        if (b) { give(b); }
    });
    // the link of a dare: to the device's own share sheet, or copied. It goes nowhere else
    var canCopy = !!(navigator.clipboard && window.isSecureContext) || !!document.execCommand;
    function give(b) {
        var i = $('#v-link'), said = function () { b.textContent = 'Copied'; };
        if (b.getAttribute('data-give') === 'share') { navigator.share({ text: b.getAttribute('data-text'), url: i.value }).catch(function () { /* they thought better of it */ }); return; }
        i.focus(); i.select();
        if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(i.value).then(said, function () { if (document.execCommand('copy')) { said(); } }); } else if (document.execCommand('copy')) { said(); }
    }
    function gives() { document.querySelectorAll('[data-give]').forEach(function (b) { b.hidden = b.getAttribute('data-give') === 'share' ? !navigator.share : !canCopy; }); }
    document.addEventListener('mcc:swap', function (e) {
        if (!e.detail.nav && /vaults\.php/.test(e.detail.url || '')) { history.replaceState(null, '', e.detail.url); }
        parts(); gives();
    });
    parts(); gives();
})();
