/* Getting off: the countdown brings the page up to date by itself (js/play.js), but the skyline above and the menu
   belong to the place the player left. When the journey is over, load the whole page once.
   On a phone the chart is wider than the screen: start it with the chosen place in the middle. */
(function () {
    'use strict';
    var next = '';
    function look() {
        [].forEach.call(document.querySelectorAll('.talk button[hidden]'), function (b) { b.hidden = false; });
        var ride = document.querySelector('.journey'), chart = document.getElementById('chart');
        if (!ride && next) { location.replace(next); return; }
        next = ride ? ride.getAttribute('data-next') || 'monorail.php' : '';
        if (chart && chart.scrollWidth > chart.clientWidth) {
            var pins = [].slice.call(chart.querySelectorAll('.pin.here, .pin.to')), x = pins.map(function (p) { return p.offsetLeft; });
            if (x.length) { chart.scrollLeft = (Math.min.apply(0, x) + Math.max.apply(0, x)) / 2 - chart.clientWidth / 2; }
        }
    }
    /* the talk on the way: the page holds a few lines, and a button to hear the next one */
    document.addEventListener('click', function (ev) {
        var b = ev.target.closest && ev.target.closest('.talk button'), box = b && b.parentNode, lines;
        if (!box) { return; }
        ev.preventDefault();
        lines = JSON.parse(box.getAttribute('data-talk'));
        box.at = ((box.at || 0) + 1) % lines.length;
        box.querySelector('p').textContent = lines[box.at];
    });
    document.addEventListener('mcc:swap', look);
    look();
})();
