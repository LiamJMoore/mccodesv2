/* LMCodes: a round, told a line at a time. The page comes with the whole round written out; this holds the lines back, and lets them go
   one by one with the two of them moving, the bars falling and the hall on its feet. Without it, or with motion turned down, it reads as text. */
(function () {
    'use strict';
    var run = 0;                              // goes up when a new page is put in place, so an old telling stops by itself
    var POSE = { box: 'jab', press: 'body', body: 'body', counter: 'bomb', bomb: 'bomb', eye: 'jab', trade: 'jab', stagger: 'bomb', cut: 'jab', cutworse: 'jab', clinch: 'hold', hold: 'hold', foul: 'hold', point: 'hold', down: 'bomb', stop: 'bomb', miss: 'bomb' };
    var LAND = { box: 1, press: 1, body: 1, counter: 1, bomb: 1, eye: 1, trade: 1, stagger: 1, cut: 1, cutworse: 1, down: 1, stop: 1 };

    function marks(h) { return h < 22 ? 0 : h < 48 ? 1 : h < 78 ? 2 : 3; }
    function side(root, x, v) {               // v: legs, how hurt, cut
        var s = root.querySelector('.sd-' + x), bars = s.querySelectorAll('.bar'), face = s.querySelector('.cn-face');
        bars[0].style.setProperty('--v', Math.min(100, v[0]) + '%');
        bars[1].style.setProperty('--v', Math.min(100, v[1]) + '%');
        face.setAttribute('class', 'cn-face m' + marks(v[1]) + ' c' + Math.min(3, v[2]));
    }
    function nums(t) { return t.split(',').map(Number); }
    function pose(root, x, p) { root.querySelector('.at-' + x + ' .cn-fig').setAttribute('class', 'cn-fig p-' + p); }
    function where(root, x, at) { root.querySelector('.at-' + x).setAttribute('transform', 'translate(' + at + ' 392)' + (x === 'b' ? ' scale(-1 1)' : '')); }

    function tell(root) {
        var me = ++run, list = root.querySelector('.cn-tell.live'), stage = root.querySelector('.cn-stage'), now = root.querySelector('.cn-now'), skip = root.querySelector('.cn-skip');
        if (!list) { return; }
        var lines = Array.from(list.children), i = 0, timer = 0, down = '', end = { a: '', b: '' }, mid = 500;
        var strong = root.querySelector('.cn-mid strong'), over = strong.textContent, lastPip = root.querySelector('.cn-pips li:last-child');
        ['a', 'b'].forEach(function (x) {
            var cls = root.querySelector('.at-' + x + ' .cn-fig').getAttribute('class');
            end[x] = cls.replace(/^.*p-/, '');
            side(root, x, nums(root.querySelector('.sd-' + x).getAttribute('data-was')));
            pose(root, x, 'guard');
        });
        root.classList.add('telling');
        if (over === 'Over') { strong.textContent = root.querySelector('.cn-story h4').textContent; }
        if (lastPip) { lastPip.style.visibility = 'hidden'; }
        lines.forEach(function (l) { l.classList.add('wait'); });
        skip.hidden = false;
        if (stage.getBoundingClientRect().top < 60 || stage.getBoundingClientRect().top > 200) { window.scrollTo({ top: stage.getBoundingClientRect().top + window.scrollY - (window.innerWidth <= 900 ? 66 : 16), behavior: 'smooth' }); }

        function finish() {
            clearTimeout(timer);
            if (me !== run) { return; }
            run++;
            root.classList.remove('telling');
            stage.className = 'cn-stage';
            lines.forEach(function (l) { l.classList.remove('wait', 'now'); });
            ['a', 'b'].forEach(function (x) {
                var s = root.querySelector('.sd-' + x);
                side(root, x, [s, s, s].map(function (el, n) { return Number(el.getAttribute(['data-legs', 'data-head', 'data-cut'][n])); }));
                pose(root, x, end[x]); where(root, x, x === 'a' ? 418 : 582);
            });
            strong.textContent = over;
            if (lastPip) { lastPip.style.visibility = ''; }
            now.textContent = ''; now.className = 'cn-now'; skip.hidden = true;
            var card = root.querySelector('[data-late]');
            if (card) {
                card.classList.add('fresh');
                if (window.MCC) { MCC.play(card.getAttribute('data-late')); }
            }
            var next = root.querySelector('.cn-end');
            if (next) {
                var box = next.getBoundingClientRect();
                if (box.top > window.innerHeight - 160) { window.scrollTo({ top: box.top + window.scrollY - window.innerHeight / 2, behavior: 'smooth' }); }
                var first = next.querySelector('.cn-word, a.btn');
                if (first) { first.focus({ preventScroll: true }); }
            }
        }
        function count(n) {                   // the referee has a word to say
            if (me !== run) { return; }
            now.className = 'cn-now loud'; now.textContent = String(n);
        }
        function step() {
            if (me !== run || !document.contains(root)) { return; }
            if (i >= lines.length) { timer = setTimeout(finish, 900); return; }
            var l = lines[i++], t = l.getAttribute('data-t'), by = l.getAttribute('data-by') || '', to = by === 'a' ? 'b' : 'a', n = Number(l.getAttribute('data-n') || 0);
            var wait = Math.max(1050, Math.min(2500, 500 + l.textContent.length * 17));
            lines.forEach(function (x) { x.classList.remove('now'); });
            l.classList.remove('wait'); l.classList.add('now');
            now.className = 'cn-now' + (/^(down|out|stop|dive)$/.test(t) ? ' loud' : '');
            now.textContent = l.textContent;
            stage.className = 'cn-stage'; void stage.offsetWidth;
            if (l.hasAttribute('data-a')) {
                var p = POSE[t] || 'guard';
                if (t !== 'up' && t !== 'out') { mid = Math.max(400, Math.min(600, mid + (by === 'a' ? 1 : -1) * (LAND[t] ? 16 : 5))); }
                var gap = p === 'hold' ? 48 : t === 'miss' ? 78 : 66;
                where(root, 'a', mid - gap); where(root, 'b', mid + gap);
                pose(root, by, t === 'dive' ? 'down' : p);
                pose(root, to, p === 'hold' ? 'hold' : t === 'trade' ? 'jab' : 'guard');
                if (t === 'up') { pose(root, by, 'guard'); pose(root, to, 'guard'); down = ''; }
                if (LAND[t]) { stage.classList.add('go-' + by, 'hit-' + to); if (n > 9 || t === 'down' || t === 'stagger') { stage.classList.add('pow', 'big'); } }
                if (/^(stagger|down|out|stop|cut|cutworse|dive)$/.test(t)) { stage.classList.add('roar'); if (window.MCC) { MCC.play(t === 'cut' || t === 'cutworse' ? '' : 'hit'); } }
                side(root, 'a', nums(l.getAttribute('data-a'))); side(root, 'b', nums(l.getAttribute('data-b')));
                if (t === 'down') {
                    down = to;
                    setTimeout(function () { if (me === run) { pose(root, to, 'down'); pose(root, by, 'guard'); } }, 260);
                    var next = lines[i] ? lines[i].getAttribute('data-t') : '', last = next === 'out' ? 9 : 5;
                    if (next === 'up' || next === 'out') {
                        for (var c = 1; c <= last; c++) { setTimeout(count, 1500 + c * 480, c); }
                        wait = 1700 + last * 480 + 350;
                    }
                }
                if (down !== '' && t !== 'down') { pose(root, down, 'down'); }
                if (down === '' && LAND[t]) { setTimeout(function () { if (me === run && down === '') { pose(root, by, 'guard'); pose(root, to, 'guard'); } }, 820); }
            } else if (t === 'crowd') { stage.classList.add('roar'); }
            timer = setTimeout(step, wait);
        }
        skip.addEventListener('click', finish);
        timer = setTimeout(step, 350);
    }

    function look() {
        run++;
        var root = document.querySelector('.cn-bout[data-told]');
        if (!root) { return; }
        root.removeAttribute('data-told');
        if (window.matchMedia && matchMedia('(prefers-reduced-motion:reduce)').matches) { return; }
        tell(root);
    }
    document.addEventListener('mcc:swap', look);
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', look); } else { look(); }
})();
