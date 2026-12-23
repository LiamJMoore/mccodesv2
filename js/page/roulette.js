/* The roulette table: a tap puts the chosen chip on a bet, and another tap puts another on it. What is laid is written into the
   form as n17:50,red:100 and the server works out the rest. Without this the bets are ordinary ticks. */
(function () {
    'use strict';
    var bets = {}, order = [], most = 0, form = null;

    function short(n) { return n >= 1000 ? (Math.floor(n / 100) / 10) + 'k' : String(n); }
    function total() { return Object.keys(bets).reduce(function (a, k) { return a + bets[k]; }, 0); }
    function draw() {
        var n = Object.keys(bets).length, sum = form.querySelector('[data-rl="sum"]'), b = document.createElement('b');
        form.querySelectorAll('.felt input').forEach(function (i) {
            var cell = i.parentNode, on = cell.querySelector('.on'), has = bets[i.value] || 0;
            i.checked = has > 0;
            cell.classList.toggle('has', has > 0);
            if (!has) { if (on) { on.remove(); } i.removeAttribute('aria-label'); return; }
            if (!on) { on = document.createElement('span'); on.className = 'on'; on.setAttribute('aria-hidden', 'true'); cell.appendChild(on); }
            on.textContent = short(has);
            i.setAttribute('aria-label', (cell.querySelector('.sr') || cell.children[1]).textContent + ', $' + has + ' on it');
        });
        form.elements.bets.value = Object.keys(bets).map(function (k) { return k + ':' + bets[k]; }).join(',');
        b.textContent = '$' + total().toLocaleString('en-GB');
        sum.replaceChildren.apply(sum, n ? [b, ' on ' + n + (n === 1 ? ' bet' : ' bets')] : ['Tap the table to put your chip down.']);
    }
    function lay(spot, chip) {
        if (total() + chip > most) { MCC.note('That is more than you can put on the table.'); return; }
        bets[spot] = (bets[spot] || 0) + chip;
        order.push([spot, chip]);
    }
    function start() {
        var facts = document.getElementById('rl-facts'), wheel = document.querySelector('.rl-top.spun');
        form = document.querySelector('.rl-table');
        if (!facts || !form || !window.MCC) { return; }
        bets = {}; order = []; most = parseInt(facts.getAttribute('data-most'), 10) || 0;
        form.querySelector('.rl-tools').hidden = false;
        form.querySelectorAll('.felt input').forEach(function (i) {
            i.addEventListener('change', function () { var c = form.querySelector('[name=chip]:checked'); lay(i.value, parseInt(c.value, 10)); draw(); });
        });
        form.addEventListener('click', function (e) {
            var b = e.target.closest('button[data-rl]'), what = b && b.getAttribute('data-rl'), last;
            if (!b) { return; }
            if (what === 'undo' && (last = order.pop())) { bets[last[0]] -= last[1]; if (bets[last[0]] <= 0) { delete bets[last[0]]; } }
            if (what === 'clear' || what === 'same') { bets = {}; order = []; }
            if (what === 'same') { facts.getAttribute('data-last').split(',').forEach(function (x) { x = x.split(':'); lay(x[0], parseInt(x[1], 10)); }); }
            draw();
        });
        form.addEventListener('submit', function (e) { if (!order.length) { e.preventDefault(); MCC.note('Nothing is on the table yet.'); } });
        draw();
        return wheel;
    }
    /** The wheel is above the table: bring it back into view, or the spin is over before anybody sees it. */
    function see(what) {
        var top = what.getBoundingClientRect().top, bar = window.innerWidth <= 900 ? 90 : 20;
        if (top < bar || top > window.innerHeight / 3) { window.scrollTo({ top: top + window.scrollY - bar, behavior: 'smooth' }); }
    }
    document.addEventListener('mcc:swap', function (e) {
        var kept = form && (form.querySelector('[name=chip]:checked') || {}).value, wheel = start(), ball, end, chip;
        chip = form && kept && form.querySelector('[name=chip][value="' + kept + '"]');
        if (chip) { chip.checked = true; }                       // the chip you were playing with stays in your hand
        if (!wheel || !window.MCC || MCC.calm || e.detail.nav) { return; }
        see(wheel);
        ball = wheel.querySelector('.orbit');
        end = function () { wheel.classList.remove('playing'); };
        wheel.classList.add('playing');
        ball.addEventListener('animationend', function (x) { if (x.target === ball) { end(); } });
        setTimeout(end, 4000);                                   // a tab in the background may never see the end of it
    });
    start();
})();
