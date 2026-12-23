/* LMCodes: what the Drafting Room's scripts (js/page/vaults.js, vaults-play.js) ask of the game around them, for dare.php, where there is no game around
   them: a visitor has no figures, no sound and no menu. */
(function () {
    'use strict';
    var less = window.matchMedia('(prefers-reduced-motion:reduce)'), gone;
    window.MCC = {
        place: 0,
        get calm() { return less.matches; },
        enc: encodeURIComponent,
        play: function () { /* quiet */ },
        note: function (text) {
            var n = document.querySelector('.d-note');
            if (!n) { n = document.createElement('p'); n.className = 'd-note'; n.setAttribute('role', 'alert'); document.body.append(n); }
            n.textContent = text; n.hidden = false;
            clearTimeout(gone);
            gone = setTimeout(function () { n.hidden = true; }, 6000);
        },
        refresh: function (url) { location.replace(url); }
    };
})();
