/* The player card is drawn before a page acts, so after an action it is one step behind. A page that prints
   <span hidden data-live-now='{api_live() as JSON}'> has the card put right as soon as its content is in place. */
document.addEventListener('mcc:swap', function (e) {
    'use strict';
    var now = e.detail.root.querySelector('[data-live-now]');
    if (!now) { return; }
    try { document.dispatchEvent(new CustomEvent('mcc:live', { detail: JSON.parse(now.getAttribute('data-live-now')) })); } catch (x) { /* the next refresh will do it */ }
});
