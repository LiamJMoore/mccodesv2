/* Harrow Cross v4: the phone opens at the last thing said. */
(function () {
    'use strict';
    function down() { var t = document.querySelector('.talk'); if (t && t.scrollHeight > t.clientHeight) { t.scrollTop = t.scrollHeight; } }
    down();
    document.addEventListener('mcc:swap', down);
})();
