/* Skills: tapping a station shows its card without a page load. Without this script the same links load the page. */
document.addEventListener('click', function (e) {
    'use strict';
    var link = e.target.closest && e.target.closest('[data-skill], .sk-tabs [data-line]');
    if (!link || e.ctrlKey || e.metaKey || e.shiftKey) { return; }
    var sk = document.querySelector('.sk');
    if (!sk) { return; }
    e.preventDefault();
    var key = link.getAttribute('data-skill'), line = link.getAttribute('data-line');
    if (!key) {                                          // a line's tab: show its map and its first station that can be bought
        var stop = sk.querySelector('.l-' + line + ' .is-ready') || sk.querySelector('.l-' + line + ' [data-skill]');
        key = stop.getAttribute('data-skill');
    }
    sk.querySelectorAll('[data-card]').forEach(function (c) {
        c.hidden = c.getAttribute('data-card') !== key;
        if (!c.hidden) { line = (/l-(\w+)/.exec(c.className) || [])[1]; }
    });
    sk.setAttribute('data-line', line);
    document.querySelectorAll('.sk [data-skill], .sk-tabs a').forEach(function (a) {
        if (a.getAttribute('data-skill') === key || a.getAttribute('data-line') === line) { a.setAttribute('aria-current', 'true'); } else { a.removeAttribute('aria-current'); }
    });
    history.replaceState(null, '', 'skills.php?s=' + key);
});
