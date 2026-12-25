/* LMCodes: This phone (app.php). The three buttons that need the browser: on, off, and send one now (js/shell/push.js). */
(function () {
    'use strict';
    var P = window.MCC && MCC.push, box = document.querySelector('[data-push]');
    if (!P || !box) { return; }
    var words = box.querySelector('[data-push-now]'), on = box.querySelector('[data-push-on]'), off = box.querySelector('[data-push-off]'), test = box.querySelector('[data-push-test]');
    var zone = document.querySelector('[name=zone]');
    try {
        var here = Intl.DateTimeFormat().resolvedOptions().timeZone;
        if (here && zone) { zone.value = here; document.querySelector('[data-zone]').textContent = here.replace(/_/g, ' '); }
    } catch (e) { /* what the server knows stands */ }
    function show(is) {
        on.hidden = is; off.hidden = test.hidden = !is;
        words.textContent = is ? 'On, for this device.' : 'Off, for this device.';
    }
    if (!P.can) {
        var apple = /iPhone|iPad/.test(navigator.userAgent) && !navigator.standalone;
        words.textContent = apple ? 'On an iPhone or iPad, first add the game to your home screen: Share, then Add to Home Screen. Then open it from there.' : window.isSecureContext ? 'This browser cannot show notifications.' : 'Notifications need the game to be on a secure (https) address.';
        return;
    }
    if (Notification.permission === 'denied') { words.textContent = 'Your browser is set to refuse notifications from this game. Its settings for this site can change that.'; return; }
    words.textContent = 'Looking\u2026';
    P.now().then(function (sub) { show(!!sub && box.dataset.push !== 'none'); }, function (e) { words.textContent = e.message; });
    function press(b, what, after) {
        b.addEventListener('click', function () {
            b.disabled = true;
            what().then(after, function (e) { words.textContent = e.message; }).then(function () { b.disabled = false; });
        });
    }
    press(on, P.on, function () { MCC.go('app.php?said=kept'); });
    press(off, P.off, function () { MCC.go('app.php?said=gone'); });
    press(test, P.test, function () { words.textContent = 'Sent. Put the game away and it should be there in a moment.'; });
})();
