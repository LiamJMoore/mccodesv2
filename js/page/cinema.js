/* LMCodes: turns the strip of film at the Picture House into a screen: a picture, then its card, by tap, key or on its own. */
(function () {
    var still = window.matchMedia('(prefers-reduced-motion: reduce)').matches, timer = 0;
    function steps(box) { return box.mccSteps; }
    function show(box, n) {
        var all = steps(box), i = Math.max(0, Math.min(all.length - 1, n)), at = all[i];
        box.mccAt = i;
        [].forEach.call(box.querySelectorAll('.c-frame'), function (f) {
            var on = f === at[0];
            f.classList.toggle('now', on);
            f.classList.toggle('read', on && at[1]);
        });
        // the pictures say nothing to somebody who listens; the card is read out as it comes
        if (at[1]) { box.querySelector('.c-said').textContent = at[0].querySelector('.c-card').textContent; }
        box.querySelector('[data-c=back]').disabled = i === 0;
        box.querySelector('[data-c=next]').textContent = i === all.length - 1 ? 'Again' : 'Next';
        box.querySelector('.c-n').textContent = (i + 1) + ' of ' + all.length;
        clearTimeout(timer);
        if (i === all.length - 1) { play(box, false); }
        if (box.mccPlay) { timer = setTimeout(function () { if (document.contains(box)) { show(box, i + 1); } }, at[1] ? Math.min(7000, 1700 + at[0].querySelector('.c-card').textContent.length * 48) : 1900); }
    }
    function play(box, on) {
        box.mccPlay = on;
        var b = box.querySelector('[data-c=play]');
        b.textContent = on ? 'Pause' : 'Play';
        clearTimeout(timer);
    }
    function go(box, by) {
        play(box, false);
        show(box, by > 0 && box.mccAt === steps(box).length - 1 ? 0 : box.mccAt + by);
    }
    function start() {
        var box = document.querySelector('[data-show]');
        if (!box || box.mccSteps) { return; }
        box.mccSteps = [];
        [].forEach.call(box.querySelectorAll('.c-frame'), function (f) {
            if (!f.classList.contains('c-open')) { box.mccSteps.push([f, false]); }
            box.mccSteps.push([f, true]);
        });
        box.classList.add('on');
        box.querySelector('.c-strip').setAttribute('aria-hidden', 'true');
        box.insertAdjacentHTML('beforeend', "<div class='c-bar'><button type='button' class='ghost' data-c='back'>Back</button><button type='button' data-c='next'>Next</button><button type='button' class='ghost' data-c='play'>Play</button><span class='c-n'></span></div><p class='c-said sr' role='status' style='position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%);margin:0'></p>");
        play(box, !still);
        show(box, 0);
    }
    document.addEventListener('click', function (e) {
        var box = e.target.closest('[data-show].on'), b = e.target.closest('[data-c]');
        if (!box) { return; }
        if (!b) { if (e.target.closest('.c-strip')) { go(box, 1); } return; }
        if (b.getAttribute('data-c') === 'play') {
            var on = !box.mccPlay;
            play(box, on);
            if (on) { show(box, box.mccAt === steps(box).length - 1 ? 0 : box.mccAt + 1); }
        } else { go(box, b.getAttribute('data-c') === 'back' ? -1 : 1); }
    });
    document.addEventListener('keydown', function (e) {
        var box = document.querySelector('[data-show].on');
        if (!box || e.altKey || e.ctrlKey || e.metaKey || (e.target !== document.body && !box.contains(e.target))) { return; }
        if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { e.preventDefault(); go(box, e.key === 'ArrowRight' ? 1 : -1); }
        if (e.key === ' ' && e.target.tagName !== 'BUTTON') { e.preventDefault(); go(box, 1); }
    });
    document.addEventListener('mcc:swap', start);
    start();
}());
