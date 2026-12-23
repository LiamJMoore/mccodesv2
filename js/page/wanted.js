/* Harrow Cross v4: the health bar and the board move as the rest of the city hits. The rest of the page is left alone
   (its form token too) unless the target has fallen, gone, or been replaced: then the page is drawn afresh. */
(function () {
    'use strict';
    function check() {
        var root = document.querySelector('.mw[data-state]');
        if (!root || document.hidden || !window.fetch || document.querySelector('form.sending')) { return; }
        fetch('wanted.php?live=1', { credentials: 'same-origin' }).then(function (r) { return r.ok && !r.redirected ? r.json() : null; }).then(function (d) {
            if (!d || document.querySelector('.mw[data-state]') !== root) { return; }
            if (d.state !== root.getAttribute('data-state')) { window.MCC.refresh(); return; }
            var bar = root.querySelector('.mw-health i'), part = function (k) { return root.querySelector('[data-mw="' + k + '"]'); };
            if (bar) {
                bar.style.setProperty('--v', d.bar);
                bar.parentNode.setAttribute('aria-valuenow', parseInt(d.share, 10));
                part('left').textContent = d.left; part('share').textContent = d.share;
            }
            var board = part('board');
            if (board && !board.contains(document.activeElement)) { board.innerHTML = d.board; }        // our own server's HTML, escaped there
        }).catch(function () { /* offline: try again next time */ });
    }
    setInterval(check, 12000);
    document.addEventListener('visibilitychange', check);
})();
