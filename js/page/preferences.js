/* Preferences: on a phone the row of tabs is wider than the screen, so the one you are on is brought into view. */
(function () {
    'use strict';
    var on = document.querySelector('nav.prefs .on'), row = on && on.parentNode;
    if (row) { row.scrollLeft = on.offsetLeft - row.offsetLeft - (row.clientWidth - on.offsetWidth) / 2; }
}());
