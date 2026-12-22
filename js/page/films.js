/* LMCodes: copies a film's link. */
if (!window.mccFilmsCopy) {
    window.mccFilmsCopy = true;
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-copy]'), i = b && document.getElementById(b.getAttribute('data-copy'));
        if (!i) { return; }
        i.focus(); i.select();
        var done = function () { b.textContent = 'Copied'; };
        if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(i.value).then(done, function () { document.execCommand('copy') && done(); }); } else if (document.execCommand('copy')) { done(); }
    });
}
