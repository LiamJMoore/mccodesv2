/* The row of parts, where it is wider than a phone, opens at the one being looked at. */
(function () {
    'use strict';
    var on = document.querySelector('.hub-tabs .on');
    if (on) { on.parentNode.scrollLeft = on.offsetLeft - 120; }
})();
