/* The slot machines: the result is on the page already; keep its sound and its counting back until the last reel has stopped. */
(function () {
    'use strict';
    document.addEventListener('mcc:swap', function (e) {
        var bar = window.innerWidth <= 900 ? 90 : 20, cab = e.detail.root.querySelector('.sl-cab.spun'), reels = cab ? cab.querySelectorAll('.reel i') : [];
        if (!cab || !reels.length || !window.MCC || MCC.calm) { return; }
        var end = function () { cab.classList.remove('playing'); };
        cab.classList.add('playing');
        if (cab.getBoundingClientRect().top < bar - 60) { window.scrollTo({ top: cab.getBoundingClientRect().top + window.scrollY - bar, behavior: 'smooth' }); }      // the reels, not only what they came to
        reels[reels.length - 1].addEventListener('animationend', end);
        setTimeout(end, 3200);                                   // a tab in the background may never see the end of it
    });
})();
