/* Your purchases: a receipt that is still waiting looks again by itself for a few minutes, and once it has been paid takes
   the player back to what they were doing. */
(function () {
    'use strict';
    var tries = 0, was = false;
    function look() {
        if (document.querySelector('[data-waiting]')) {
            was = true;
            if (tries < 60) { tries += 1; setTimeout(function () { window.MCC.refresh().then(look); }, tries < 20 ? 2500 : 8000); }
            return;
        }
        var back = document.querySelector('[data-back]');
        if (was && back) { setTimeout(function () { location.href = back.href; }, 2500); }
    }
    look();
})();
