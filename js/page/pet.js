/* The race: brings the track into view, and plays the result when they are home rather than before. Click the track to
   skip to the finish. The race itself is drawn by css/page/pet.css; the result was settled by the server. */
(function () {
    'use strict';
    var timer = 0;
    function finish(track) {
        if (!timer) { return; }
        clearTimeout(timer); timer = 0;
        track.classList.add('done');
        var photo = track.nextElementSibling;
        if (photo && window.MCC) { MCC.play(photo.getAttribute('data-kind')); }
    }
    document.addEventListener('mcc:swap', function () {
        clearTimeout(timer); timer = 0;
        var track = document.querySelector('[data-track]');
        if (!track) { return; }
        var box = track.getBoundingClientRect(), top = window.innerWidth <= 900 ? 110 : 20;
        if (box.top < top || box.bottom > window.innerHeight) { window.scrollTo({ top: box.top + window.scrollY - top - 10, behavior: 'auto' }); }
        timer = setTimeout(function () { finish(track); }, window.MCC && MCC.calm ? 0 : 5000);
    });
    document.addEventListener('click', function (e) {
        var t = e.target.closest && e.target.closest('[data-track]');
        if (t) { finish(t); }
    });
})();
