/* Home: the clocks on the list fetch the page again when they run out. Not while something is being written in the notepad, which would be lost. */
document.addEventListener('input', function (e) {
    if (e.target.id === 'pn') { document.querySelectorAll('[data-reload]').forEach(function (c) { c.removeAttribute('data-reload'); }); }
});
