/* LMCodes: a press on the energy, will or brave bar opens a box to fill it for gold, over whatever page this is. What is in the box is #refills of bars.php. Fetched by js/live.js at the first press. */
(function () {
    'use strict';
    var MCC = window.MCC, box, body, url, did, busy;
    function load(to, data) {
        busy = true;
        return fetch(to, data ? { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams(data) } : {})
            .then(function (r) { return r.arrayBuffer(); })
            .then(function (b) {
                var doc = new DOMParser().parseFromString(new TextDecoder('windows-1252').decode(b), 'text/html'), part = doc.querySelector('#refills'), said = part && part.querySelector('[data-outcome]');
                if (!part) { throw 0; }
                MCC.figures(doc);
                body.replaceChildren(document.importNode(part, true));
                if (said) { did = did || said.getAttribute('data-outcome') === 'win'; MCC.play(said.getAttribute('data-outcome')); }
            })
            .catch(function () { location.href = url; })
            .finally(function () { busy = false; });
    }
    function build() {
        box = document.createElement('dialog'); box.className = 'snd'; box.setAttribute('aria-labelledby', 'rf-h');
        box.innerHTML = '<div class="snd-top"><h2 id="rf-h">Refill</h2><button type="button" class="ghost">Close</button></div><div></div>';
        body = box.lastChild;
        document.body.append(box);
        box.addEventListener('click', function (e) { if (e.target === box || e.target.closest('.snd-top button')) { box.close(); } });
        box.addEventListener('submit', function (e) { e.preventDefault(); if (!busy) { load(e.target.action, new FormData(e.target)); } });
        box.addEventListener('close', function () {          // the page behind may have said there was not enough: show it afresh, unless something is being written on it
            var typing = Array.from(document.querySelectorAll('.page input,.page textarea')).some(function (i) { return i.type !== 'hidden' && (i.value !== i.defaultValue || i.checked !== i.defaultChecked); });
            if (did && !typing) { MCC.refresh(); }
        });
    }
    MCC.refill = function (href) {
        if (!window.HTMLDialogElement || document.querySelector('.page #refills')) { location.href = href; return; }
        if (!box) { build(); }
        if (box.open) { return; }
        url = href; did = false; body.textContent = 'One moment.';
        box.showModal();
        load(url);
    };
})();
