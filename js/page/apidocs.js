/* The API page: "Try it" asks the question and shows the answer under it. Without this the answer opens in a new tab. */
(function () {
    'use strict';
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.matches || !form.matches('form[data-try]') || !window.fetch) { return; }
        e.preventDefault();
        var out = form.parentNode.querySelector('.answer'), ask = new URLSearchParams();
        new FormData(form).forEach(function (v, k) { if (String(v).trim() !== '') { ask.append(k, String(v).trim()); } });
        var url = 'api.php?' + ask.toString(), status = '';
        out.textContent = 'Asking...';
        fetch(url, { credentials: 'same-origin' }).then(function (r) { status = r.status; return r.json(); }).then(function (data) {
            var head = document.createElement('p'), code = document.createElement('code'), close = document.createElement('button'), pre = document.createElement('pre');
            code.textContent = url;
            head.append(code, ' ' + status);
            close.type = 'button'; close.className = 'ghost'; close.textContent = 'Close';
            close.addEventListener('click', function () { out.replaceChildren(); form.querySelector('button').focus(); });
            head.append(close);
            pre.tabIndex = 0;
            pre.textContent = JSON.stringify(data, null, 2);          // text, never HTML: names in it were written by players
            out.replaceChildren(head, pre);
        }).catch(function () { out.textContent = 'No answer. Try again.'; });
    });
    document.addEventListener('focusin', function (e) { if (e.target.matches && e.target.matches('.key-shown')) { e.target.select(); } });
}());
