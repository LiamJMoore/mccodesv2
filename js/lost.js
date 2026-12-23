/* LMCodes: a press of a button that nobody answered. js/play.js loads this and hands it what was pressed; sent.php knows what
   became of it. Nothing is ever sent again unless the player says so, and then it is a new press with a number of its own. */
(function () {
    'use strict';
    var WAIT = [1, 2, 4, 8, 15], box = null, timer = 0, held = null;

    function el(tag, text, cls) { var n = document.createElement(tag); if (text) { n.textContent = text; } if (cls) { n.className = cls; } return n; }
    /** Say how things stand, with at most two things to do about it. */
    function say(title, text, does, busy) {
        if (!box) {
            box = el('aside', '', 'lost'); box.setAttribute('role', 'status'); box.setAttribute('aria-label', 'Your last press');
            document.body.appendChild(box);
        }
        box.classList.toggle('asking', !!busy);
        var words = el('div'), acts = el('p', '', 'lost-do');
        words.append(el('b', title), el('p', text));
        (does || []).forEach(function (d, i) {
            var b = el('button', d[0], i ? 'ghost' : ''); b.type = 'button';
            b.addEventListener('click', d[1]); acts.append(b);
        });
        box.replaceChildren(mast(), words);
        if (does) { box.append(acts); }
    }
    function mast() {
        var d = el('i'); d.setAttribute('aria-hidden', 'true');
        d.innerHTML = "<svg viewBox='0 0 40 40' width='40' height='40' fill='none' stroke='currentColor' stroke-width='2.5' stroke-linecap='round'><path d='M20 17v19M13 36h14'/><circle cx='20' cy='14' r='3'/><path class='w1' d='M13 21a10 10 0 0 1 0-14M27 7a10 10 0 0 1 0 14'/><path class='w2' d='M8 26A17 17 0 0 1 8 2M32 2a17 17 0 0 1 0 24'/></svg>";
        return d;
    }
    function close() { clearTimeout(timer); if (box) { box.remove(); box = null; } held = null; }
    function settle(press) { MCC.settled(press); close(); }

    /** The page as it is now, with the card of what happened on top. Where that cannot be had, the card's words will do. */
    function show(press, card) {
        var here = press.place === MCC.place && !press.old, doc = card ? new DOMParser().parseFromString(card, 'text/html') : null, said = doc && doc.querySelector('h4');
        fetch(here ? press.page : location.href, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) { throw new Error(); } return r.arrayBuffer(); }).then(function (b) {
            var page = new DOMParser().parseFromString(new TextDecoder('windows-1252').decode(b), 'text/html'), top = page.querySelector('.page center') || page.querySelector('.page');
            if (!top) { throw new Error(); }
            if (doc) { top.prepend(page.importNode(doc.querySelector('.outcome'), true)); }
            settle(press);
            if (!MCC.swap(page.documentElement.outerHTML, location.href)) { throw new Error(); }
            if (!doc) { MCC.note('It did arrive, and it counted once.'); }
        }).catch(function () {
            settle(press);
            say('It did arrive', said ? said.textContent + '. It counted once.' : 'It counted once. Open the page again to see how things stand.', [['All right', close]]);
        });
    }

    function told(press, d) {
        if (d.is === 'done') { show(press, d.card); return; }
        if (d.is === 'working') { say('It arrived', 'It is still being dealt with.', null, true); timer = setTimeout(function () { ask(press, 1); }, 2500); return; }
        if (d.is === 'unsure') {
            settle(press);
            say('It arrived, and then something broke', 'Part of it may have been done. Look at how things stand before you do it again.', [['Look now', function () { location.reload(); }], ['Leave it', close]]);
            return;
        }
        settle(press);
        var again = press.again && press.place === MCC.place;
        say('It never arrived', 'Nothing happened, and nothing was taken.', again ? [['Send it now', function () { close(); press.again(); }], ['Leave it', close]] : [['All right', close]]);
    }
    function ask(press, turn) {
        clearTimeout(timer); held = [press, turn];
        var stop = window.AbortController ? new AbortController() : null, late = setTimeout(function () { if (stop) { stop.abort(); } }, 20000);
        fetch('sent.php', { method: 'POST', credentials: 'same-origin', signal: stop ? stop.signal : undefined, headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'n=' + press.n }).then(function (r) {
            if (r.status === 401) { settle(press); say('You are signed out', 'Sign in again to see whether it was done.', [['Sign in', function () { location.href = 'login.php'; }]]); return null; }
            if (!r.ok) { throw new Error(); }
            return r.json();
        }).then(function (d) { if (d) { held = null; told(press, d); } }).catch(function () {
            say('No signal', 'Your last press got no answer. As soon as there is a signal you will be told whether it counted. It is not sent again by itself.', null, true);
            timer = setTimeout(function () { ask(press, turn + 1); }, 1000 * WAIT[Math.min(turn, WAIT.length - 1)]);
        }).finally(function () { clearTimeout(late); });
    }
    window.addEventListener('online', function () { if (held && box) { ask(held[0], 0); } });

    /** press: n, place, page and again() for one that was just made; `old` for one from before this page was loaded. */
    MCC.lost = function (press) {
        if (!press) { if (box) { box.classList.remove('look'); void box.offsetWidth; box.classList.add('look'); } return; }
        close();
        say(press.old ? 'Your last press' : 'No answer came back', 'Finding out whether it counted.', null, true);
        ask(press, 0);
    };
})();
