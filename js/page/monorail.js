/* Getting off the train: the countdown brings the page up to date by itself (js/play.js), but the skyline above and the
   menu belong to the city the player left. When the journey is over, load the whole page once. */
document.addEventListener('mcc:swap', function () {
    'use strict';
    var riding = !!document.querySelector('.journey');
    if (!riding && window.mccRiding) { location.replace('monorail.php'); }
    window.mccRiding = riding;
});
window.mccRiding = !!document.querySelector('.journey');
