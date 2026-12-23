/* LMCodes: at the school, after a press what matters is what came of it: read it from its heading, and bring it into view if it is off the page. */
(function () {
    'use strict';
    document.addEventListener('mcc:swap', function () {
        var said = document.querySelector('.sch > .outcome h4');
        if (!said) { return; }
        said.setAttribute('tabindex', '-1');
        said.focus({ preventScroll: true });
        if (said.getBoundingClientRect().top < 60) { said.scrollIntoView({ block: 'center' }); }
    });
})();
