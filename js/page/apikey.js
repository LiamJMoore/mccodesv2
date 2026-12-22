/* The API key: a Copy button beside the new key. Without this script the key can still be selected and copied by hand. */
(function () {
    'use strict';
    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('[data-copy]'), box = b && document.getElementById(b.getAttribute('data-copy'));
        if (!box) { return; }
        box.focus(); box.select();
        var done = function () { b.textContent = 'Copied'; };
        if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(box.value).then(done, function () { /* it is selected: copy by hand */ }); }
        else { try { if (document.execCommand('copy')) { done(); } } catch (x) { /* it is selected: copy by hand */ } }
    });
})();
