/* LMCodes: the sound switch, and everything around the sound that is not the sound itself (that is js/sound/engine.js).

   Off until the player turns it on, and while it is off nothing is loaded and no audio is opened. What they chose is kept in this
   browser. It is quiet whenever the page is not being looked at, and after ten minutes without a touch. A page put in
   place by js/shell/go.js leaves the sound playing. A whole page load fades it out, and the new page comes in at the same bar.

   MCC.sound.on()              whether the player has the sound on
   MCC.play('card')            an effect with its tap: win lose jackpot level message hit info card coin stamp (js/play.js) */
(function () {
    'use strict';
    var main = document.querySelector('.sound-btn');
    if (!window.MCC) { return; }
    var Ctx = window.AudioContext || window.webkitAudioContext;
    if (!main || !Ctx || !Ctx.prototype.createPeriodicWave) { 
        var none = function () { document.querySelectorAll('[data-sound]').forEach(function (b) { b.hidden = true; }); };
        none(); document.addEventListener('mcc:swap', none); return;
    }

    var IDLE = 600000, AHEAD = 3, EVERY = 1000;
    var ctx = null, desk = null, timer = 0, sleep = 0, loading = null, touched = Date.now(), away = false, elsewhere = false, panel = null, leaving = 0;
    var facts = read(main);

    // ---- what the player chose
    var set = { volume: .7, city: true, music: true, fx: true };
    try { Object.assign(set, JSON.parse(localStorage.getItem('mcc-sound-set') || '{}')); } catch (e) { /* the usual, then */ }
    set.volume = Math.min(1, Math.max(0, Number(set.volume) || 0));
    var on = false;
    try { on = localStorage.getItem('mcc-sound') === '1'; } catch (e) { /* private window: off */ }
    function save() { try { localStorage.setItem('mcc-sound', on ? '1' : '0'); localStorage.setItem('mcc-sound-set', JSON.stringify(set)); } catch (e) { /* private window */ } }

    // ---- where the player is. The server sends the place; the heat and the chase are read from the page, where they are kept fresh
    function read(button) {
        var f = {};
        try { f = JSON.parse(button.getAttribute('data-facts')) || {}; } catch (e) { /* a plain street, then */ }
        f.clock = f.secs === undefined ? 0 : f.secs - Date.now() / 1000;
        try {                                                         // off the map: still in the part of town they were last in
            if (f.area) { sessionStorage.setItem('mcc-area', f.area); } else { f.area = sessionStorage.getItem('mcc-area') || 'downtown'; }
        } catch (e) { f.area = f.area || 'downtown'; }
        return f;
    }
    function look() {
        var lamp = document.querySelector('.player .heat'), m = lamp && /\bh([0-5])\b/.exec(lamp.className);
        facts.heat = m ? Number(m[1]) : 0;
        facts.chase = !!document.querySelector('.chase-call, .chase .gap');
        facts.fight = !!document.querySelector('#ring[data-state="on"]');
        return facts;
    }

    // ---- opening the audio
    function now() { return Date.now() / 1000; }
    function wanted() { return on && !document.hidden && !away && !elsewhere; }
    function wantsDeck() { return wanted() && (set.city || set.music); }
    function load() {
        return loading = loading || new Promise(function (yes, no) {
            var s = document.createElement('script');
            s.src = main.getAttribute('data-engine'); s.onload = yes; s.onerror = function () { loading = null; no(new Error('no engine')); };
            document.head.appendChild(s);
        });
    }
    function open() {
        return load().then(function () {
            if (ctx) { return; }
            try { if (navigator.audioSession) { navigator.audioSession.type = 'ambient'; } } catch (e) { /* only some have it: the player's own music goes on playing */ }
            // nothing here is above 14 kHz, so a lower rate saves a third of the work; and longer buffers let the machine sleep
            try { ctx = new Ctx({ latencyHint: 'balanced', sampleRate: 32000 }); } catch (e) { ctx = new Ctx(); }
            var kept = {};
            try { kept = JSON.parse(sessionStorage.getItem('mcc-score') || '{}') || {}; } catch (e) { /* a new tune */ }
            desk = window.MCCAudio.mixer(ctx, { seed: kept.seed, anchor: kept.anchor || null });
            desk.levels(set);
            ctx.onstatechange = function () { if (ctx.state === 'running') { begin(); } state(); };
        });
    }
    function begin() {
        if (!desk || ctx.state !== 'running' || !wantsDeck() || desk.playing()) { return; }
        clearTimeout(sleep);
        desk.start(now(), look());
        desk.pump(now(), AHEAD);
        clearInterval(timer);
        timer = setInterval(turn, EVERY);
        keepPlace();
    }
    function turn() {
        if (Date.now() - touched > IDLE) { away = true; hush(2.5); return; }
        if (!desk || !desk.playing()) { return; }
        desk.pump(now(), AHEAD);
        keepPlace();
        if (panel && panel.open) { hear(); }
    }
    function keepPlace() { try { sessionStorage.setItem('mcc-score', JSON.stringify(desk.state())); } catch (e) { /* it starts over on the next page */ } }
    /** Fade out, throw the nodes away and let the audio go to sleep, so a hidden tab costs nothing. */
    function hush(secs) {
        clearInterval(timer); timer = 0;
        if (!desk) { return; }
        desk.fade(0, secs);
        clearTimeout(sleep);
        sleep = setTimeout(function () { desk.stop(); if (ctx.state === 'running') { ctx.suspend(); } }, secs * 1000 + 60);
    }
    /** Make what is heard agree with what is wanted. Safe to call at any time. */
    function settle() {
        if (!wanted()) { hush(.25); state(); return; }
        open().then(function () {
            if (!wanted()) { return; }
            desk.levels(set);
            if (!wantsDeck()) { hush(.25); }
            else if (ctx.state === 'running') {
                if (sleep) { clearTimeout(sleep); sleep = 0; if (desk.playing() && !timer) { desk.stop(); } }
                begin();
            } else { ctx.resume().catch(function () { /* the browser wants a touch first: see below */ }); }
            state();
        }).catch(function () { state(); });
    }

    // ---- browsers let a page make a sound only after it has been touched, so the first touch is also the cue. A press on a
    // link is not used: that page is about to go.
    function touch(e) {
        touched = Date.now();
        if (away) { away = false; settle(); }
        if (elsewhere) { claim(); }
        if (!on || !ctx || ctx.state === 'running' || !wantsDeck() || (e.target.closest && e.target.closest('a[href]'))) { return; }
        ctx.resume().catch(function () { /* next time */ });
    }
    ['pointerup', 'keydown', 'click'].forEach(function (t) { document.addEventListener(t, touch, { capture: true, passive: true }); });

    document.addEventListener('visibilitychange', function () { if (!document.hidden) { touched = Date.now(); } if (on) { settle(); } });
    window.addEventListener('pagehide', function () { if (desk) { hush(.01); } });
    window.addEventListener('pageshow', function (e) { if (e.persisted) { settle(); } });
    /** Leaving: fade while the next page is on its way. If it never comes (a download, or they stayed), come back. */
    function leave() {
        if (!desk || !desk.playing()) { return; }
        keepPlace();
        desk.fade(0, .09);
        clearTimeout(leaving);
        leaving = setTimeout(function () { if (desk && desk.playing() && !document.hidden) { desk.fade(1, .8); } }, 5000);
    }
    var hooked = false;
    function hook() { if (on && !hooked) { hooked = true; window.addEventListener('beforeunload', leave); } }

    // two windows side by side: only the one touched last plays
    var air = window.BroadcastChannel ? new BroadcastChannel('mcc-sound') : null, me = String(Math.random());
    if (air) { air.onmessage = function (e) { if (e.data !== me && !elsewhere) { elsewhere = true; if (on) { settle(); } } }; }
    function claim() { elsewhere = false; if (air) { air.postMessage(me); } settle(); }
    window.addEventListener('focus', function () { if (on && elsewhere) { claim(); } });

    // ---- the page changes in place
    document.addEventListener('mcc:swap', function (e) {
        var b = e.detail.doc && e.detail.doc.querySelector('.sound-btn');
        if (b) { facts = read(b); }
        if (e.detail.nav) { document.querySelectorAll('.sound-btn').forEach(function (n) { n.hidden = false; }); state(); }      // a new page brings a new button and a new menu; the sound goes on
        look();
        if (desk && desk.playing()) { desk.facts(facts); desk.pump(now(), AHEAD); }
    });
    document.addEventListener('mcc:live', function () { if (desk && desk.playing()) { look(); desk.facts(facts); } });

    /** An effect. The audio is opened for it if only the effects are on, and put to sleep again after. */
    function effect(kind) {
        if (!wanted() || !set.fx) { return; }
        var asked = Date.now();
        open().then(function () {
            if (ctx.state === 'running') { desk.effect(kind); if (!wantsDeck()) { rest(); } return; }
            return ctx.resume().then(function () { if (Date.now() - asked < 900) { desk.effect(kind); } if (!wantsDeck()) { rest(); } });
        }).catch(function () { /* no sound here; the page has said it already */ });
    }
    function rest() { clearTimeout(sleep); sleep = setTimeout(function () { if (!desk.playing()) { ctx.suspend(); } }, 3000); }

    // ---- the button and the panel
    function el(tag, attrs, inside) {
        var n = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function (k) { n.setAttribute(k, attrs[k]); });
        [].concat(inside === undefined ? [] : inside).forEach(function (c) { n.append(c); });
        return n;
    }
    function state() {
        document.querySelectorAll('[data-sound]').forEach(function (b) {
            b.setAttribute('aria-haspopup', 'dialog'); b.removeAttribute('aria-pressed');
            b.classList.toggle('is-on', on);
            var s = b.querySelector('span'), t = on ? 'Sound on' : 'Sound off';
            if (s && s.textContent !== t) { s.textContent = t; }
        });
        if (panel) { show(); }
    }
    function row(key, name, says) {
        var box = el('input', { type: 'checkbox', role: 'switch', id: 'snd-' + key, 'aria-describedby': 'snd-' + key + '-says' });
        box.addEventListener('change', function () {
            if (key === 'tap') { MCC.taps(box.checked); if (box.checked) { MCC.tap('win'); } return; }
            set[key] = box.checked; save(); settle();
            if (key === 'fx' && box.checked) { effect('win'); }
        });
        return el('div', { 'class': 'snd-row' }, [el('label', { 'for': 'snd-' + key }, name), el('small', { id: 'snd-' + key + '-says' }, says), box]);
    }
    function build() {
        panel = el('dialog', { 'class': 'snd', 'aria-labelledby': 'snd-h' });
        var power = el('button', { type: 'button', 'class': 'snd-power', id: 'snd-power' }), close = el('button', { type: 'button', 'class': 'ghost snd-close' }, 'Close');
        var vol = el('input', { type: 'range', id: 'snd-vol', min: '0', max: '100', step: '5', 'aria-label': 'Volume' }), said = el('output', { 'for': 'snd-vol', id: 'snd-vol-n' });
        power.addEventListener('click', function () { on = !on; save(); hook(); away = false; if (on) { claim(); } else { settle(); } });
        close.addEventListener('click', function () { panel.close(); });
        vol.addEventListener('input', function () { set.volume = vol.value / 100; if (desk) { desk.levels(set); } show(); });
        vol.addEventListener('change', function () { save(); if (!set.music && !set.city) { effect('info'); } });
        panel.append(
            el('div', { 'class': 'snd-top' }, [el('h2', { id: 'snd-h' }, 'Sound'), close]), power,
            el('div', { 'class': 'snd-dial' }, [el('label', { 'for': 'snd-vol' }, 'Volume'), said, vol, el('div', { 'class': 'snd-scale', 'aria-hidden': 'true' })]),
            row('city', 'The city', 'Traffic, weather, what the wall lets through'), row('music', 'Music', 'Slow, until somebody is after you'), row('fx', 'Effects', 'Wins, losses, messages'));
        if (MCC.canTap) { panel.append(row('tap', 'Taps', 'A short buzz when something happens')); }
        panel.append(el('p', { 'class': 'snd-hear', id: 'snd-hear' }), el('p', { 'class': 'snd-foot' }, 'It stops when you look away. Nothing is told by sound alone.'));
        document.body.append(panel);
        panel.addEventListener('click', function (e) { if (e.target === panel) { panel.close(); } });
    }
    function show() {
        var power = panel.querySelector('#snd-power');
        power.textContent = on ? 'Turn it off' : 'Turn it on'; power.classList.toggle('ghost', on);
        panel.classList.toggle('off', !on);
        var pc = Math.round(set.volume * 100), vol = panel.querySelector('#snd-vol');
        vol.value = pc; vol.style.setProperty('--v', pc + '%'); panel.querySelector('#snd-vol-n').textContent = pc;
        ['city', 'music', 'fx'].forEach(function (k) { panel.querySelector('#snd-' + k).checked = !!set[k]; });
        if (MCC.canTap) { panel.querySelector('#snd-tap').checked = MCC.taps(); }
        hear();
    }
    /** What there is to hear, in words, for anybody who would rather read it. */
    function hear() {
        var p = panel.querySelector('#snd-hear'), words = desk && desk.playing() ? desk.words(now()) : [], text = '';
        if (on && ctx && ctx.state !== 'running' && wantsDeck()) { text = 'Your browser is holding the sound back until you touch the page.'; }
        else if (on && set.city && words.length) { text = 'You can hear ' + (words.length > 1 ? words.slice(0, -1).join(', ') + ' and ' + words[words.length - 1] : words[0]) + '.'; }
        else if (on && set.city && desk && desk.playing()) { text = 'It is quiet here.'; }
        if (p.textContent !== text) { p.textContent = text; }
    }
    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('[data-sound]');
        if (!b || document.querySelector('dialog[open]')) { return; }
        if (!panel) { build(); }
        show();
        panel.showModal();
        panel.querySelector('#snd-power').focus();
    });

    main.hidden = false;
    MCC.sound = { on: function () { return on; }, effect: effect, words: function () { return desk ? desk.words(now()) : []; }, state: function () { return { on: on, set: set, facts: facts, context: ctx ? ctx.state : 'none', playing: !!(desk && desk.playing()), score: desk ? desk.state() : null, voices: desk ? desk.voices() : 0, context_time: ctx ? ctx.currentTime : 0 }; } };
    state();
    if (on) { hook(); if (air) { air.postMessage(me); } settle(); }
})();
