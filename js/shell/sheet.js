/* LMCodes: the phone's menu sheet and its gestures. Every gesture has a button that does the same.
     the menu       opens from the tab bar, works from the keyboard, closes with Escape, with the back button, or by pulling it down
     the tab bar    hold it to arrange it (app.php)
     the page       pull it down to fetch it again, in the installed game on an iPhone, which has no reload button of its own */
(function () {
    'use strict';
    var sheet = document.getElementById('navt'), tab = document.querySelector('.tabbar label'), menu = document.querySelector('.side-nav'), bar = document.querySelector('.tabbar');
    var MCC = window.MCC || {};
    if (!sheet || !tab || !menu) { return; }

    function phone() { return bar.offsetParent !== null || getComputedStyle(bar).display !== 'none'; }
    function tell() {
        var on = sheet.checked;
        tab.setAttribute('aria-expanded', on ? 'true' : 'false');
        // behind the sheet nothing can be reached, by finger, keyboard or screen reader
        var main = document.querySelector('.main');
        if (main && phone()) { main.inert = on; }
        if (on && phone()) { menu.scrollTop = 0; var first = menu.querySelector('.find:not([hidden]),a'); if (first) { first.focus({ preventScroll: true }); } }
    }
    function set(on, back) { if (sheet.checked !== on) { sheet.checked = on; tell(); if (!on && back) { tab.focus({ preventScroll: true }); } } }
    menu.id = 'menu'; menu.setAttribute('aria-label', 'Menu');
    tab.tabIndex = 0; tab.setAttribute('role', 'button'); tab.setAttribute('aria-controls', 'menu');
    tab.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); set(!sheet.checked, true); } });
    sheet.addEventListener('change', tell);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !document.querySelector('dialog[open]')) { set(false, true); }
        // Tab goes round the menu and the tab bar, not to the player card under them
        if (e.key !== 'Tab' || !sheet.checked || !phone()) { return; }
        var all = Array.from(menu.querySelectorAll('a,button:not([hidden])')).concat(Array.from(bar.querySelectorAll('a,button:not([hidden]),label'))), i = all.indexOf(document.activeElement);
        var to = e.shiftKey ? (i <= 0 ? all.length - 1 : -1) : (i === all.length - 1 || i < 0 ? 0 : -1);
        if (to >= 0) { e.preventDefault(); all[to].focus(); }
    });
    window.addEventListener('pageshow', function () { set(false); });
    tell();

    // ---- pull the sheet down, from its top
    var from = null, by = 0;
    menu.addEventListener('touchstart', function (e) { from = sheet.checked && menu.scrollTop <= 0 && e.touches.length === 1 ? e.touches[0].clientY : null; by = 0; }, { passive: true });
    menu.addEventListener('touchmove', function (e) {
        if (from === null) { return; }
        by = e.touches[0].clientY - from;
        if (by < 0 || menu.scrollTop > 0) { from = null; menu.style.transform = ''; return; }
        if (!MCC.calm) { menu.style.transform = 'translateY(' + Math.round(by * 0.7) + 'px)'; }
    }, { passive: true });
    function up() { menu.style.transform = ''; if (from !== null && by > 110) { set(false, true); } from = null; }
    menu.addEventListener('touchend', up);
    menu.addEventListener('touchcancel', function () { by = 0; up(); });

    // ---- hold the tab bar
    var hold = 0, held = false;
    bar.addEventListener('pointerdown', function (e) {
        held = false;
        if (e.pointerType === 'mouse' || !e.target.closest('a')) { return; }
        hold = setTimeout(function () { held = true; if (navigator.vibrate && !MCC.calm) { try { navigator.vibrate(12); } catch (x) { /* not allowed */ } } if (MCC.go) { MCC.go('app.php'); } }, 600);
    });
    ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (t) { bar.addEventListener(t, function () { clearTimeout(hold); }); });
    bar.addEventListener('click', function (e) { if (held) { e.preventDefault(); held = false; } });
    bar.addEventListener('contextmenu', function (e) { if (e.target.closest('a')) { e.preventDefault(); } });

    // ---- pull the page down
    var app = navigator.standalone === true || document.documentElement.hasAttribute('data-pull'), start = null, far = 0, line = null;
    if (!app) { return; }
    function over(n) {
        if (n.closest('.side-nav,.tabbar,dialog,input,textarea,select')) { return true; }
        while (n && !n.scrollTop) { n = n.parentElement; }       // the page itself is at its top, or this is not asked
        return n;
    }
    document.addEventListener('touchstart', function (e) { start = scrollY <= 0 && e.touches.length === 1 && !over(e.target) ? e.touches[0].clientY : null; far = 0; }, { passive: true });
    document.addEventListener('touchmove', function (e) {
        if (start === null) { return; }
        far = e.touches[0].clientY - start;
        if (far < 0 || scrollY > 0) { start = null; far = 0; }
        if (far > 24 && !line) { line = document.createElement('div'); line.className = 'pull'; document.body.appendChild(line); }
        if (line) { line.textContent = far > 110 ? 'Let go to look again' : 'Pull to look again'; line.style.setProperty('--far', Math.min(1, Math.max(0, far / 110))); }
    }, { passive: true });
    function done() { var go = start !== null && far > 110; start = null; if (line) { line.remove(); line = null; } if (go && MCC.go) { MCC.go(location.href); } }
    document.addEventListener('touchend', done);
    document.addEventListener('touchcancel', function () { far = 0; done(); });
})();
