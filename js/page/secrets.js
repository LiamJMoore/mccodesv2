/* The notebook: a tune can be heard as well as read, and played on five keys instead of typed. Works on nothing but what is on the page. */
(function () {
    'use strict';
    var HZ = { C: 261.6, D: 293.7, E: 329.6, G: 392, A: 440 }, audio = null;

    function sound(n, at) {
        try {
            audio = audio || new (window.AudioContext || window.webkitAudioContext)();
            var o = audio.createOscillator(), g = audio.createGain(), t = audio.currentTime + at;
            o.type = 'triangle'; o.frequency.value = HZ[n];
            g.gain.setValueAtTime(0.14, t); g.gain.exponentialRampToValueAtTime(0.0001, t + 0.5);
            o.connect(g); g.connect(audio.destination); o.start(t); o.stop(t + 0.5);
        } catch (e) { /* no sound here: the notes are written out */ }
    }
    function ready() {
        document.querySelectorAll('[data-keys]').forEach(function (k) { k.hidden = false; });
        document.querySelectorAll('.sc-stave[data-tune]').forEach(function (s) {
            if (s.querySelector('button')) { return; }
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'ghost'; b.textContent = 'Hear it'; b.setAttribute('data-hear', s.getAttribute('data-tune'));
            s.append(b);
        });
    }
    document.addEventListener('click', function (e) {
        var note = e.target.closest('[data-note]'), hear = e.target.closest('[data-hear]');
        if (note) {
            var box = document.getElementById('answer'), n = note.getAttribute('data-note');
            box.value = n ? box.value + n : '';
            if (n) { sound(n, 0); }
        } else if (hear) {
            hear.getAttribute('data-hear').split('').forEach(function (n, i) { sound(n, i * 0.42); });
        }
    });
    document.addEventListener('mcc:swap', ready);
    ready();
})();
