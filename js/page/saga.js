// LMCodes: after a choice, go to the top of the new scene, and tell a screen reader where it has landed.
document.addEventListener('mcc:swap', function () {
    var head = document.querySelector('.sg-title h3');
    if (!head) { return; }
    head.tabIndex = -1;
    head.focus({ preventScroll: true });
    if (document.querySelector('.outcome')) { return; }          // js/play.js goes to the outcome
    var y = document.querySelector('.sg-tabs').getBoundingClientRect().top + window.scrollY - (window.innerWidth <= 900 ? 110 : 20);
    window.scrollTo({ top: Math.max(0, y), behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
});
