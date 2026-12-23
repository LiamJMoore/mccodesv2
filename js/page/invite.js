/* LMCodes: hands the player's own link to the device's own share sheet, or copies it. Nothing leaves by any other way. */
(function () {
    'use strict';
    var copy = !!(navigator.clipboard && window.isSecureContext) || !!document.execCommand;
    function show() {
        document.querySelectorAll('[data-share]').forEach(function (b) { b.hidden = !navigator.share; });
        document.querySelectorAll('.iv [data-copy]').forEach(function (b) { b.hidden = !copy; });
    }
    document.addEventListener('click', function (e) {
        var b = e.target.closest('.iv [data-copy],.iv [data-share]');
        var i = b && document.getElementById(b.dataset.copy || b.dataset.share);
        if (!i) { return; }
        if (b.dataset.share) {
            navigator.share({title: b.dataset.title, text: b.dataset.text, url: i.value}).catch(function () { /* they thought better of it */ });
            return;
        }
        var done = function () { b.textContent = 'Copied'; };
        i.focus();
        i.select();
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(i.value).then(done, function () { document.execCommand('copy') && done(); });
        } else if (document.execCommand('copy')) { done(); }
    });
    document.addEventListener('mcc:swap', show);
    show();
}());
