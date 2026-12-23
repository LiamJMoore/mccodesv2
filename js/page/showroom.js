/* The showroom: choosing a colour, wheels, seats and extras changes the car and the bill at once, and Sit in it gets in. Without this the
   Show me button asks the server, which works it all out again anyway before anything is sold. */
(function () {
    'use strict';
    var cash = function (n) { return '$' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ','); };

    function look(root) {
        var fit = root.querySelector ? root.querySelector('#sr-fit') : null;
        if (!fit || fit.getAttribute('data-on')) { return; }
        fit.setAttribute('data-on', '1');
        var stage = document.querySelector('[data-stage]'), pay = document.querySelector('[data-pay]'), buy = pay.querySelector('form');
        var car = stage.querySelector('.sr-out .sr-car'), inside = stage.querySelector('.sr-in');
        var pc = pay.getAttribute('data-pc').split('|').map(Number), list = +fit.getAttribute('data-list'), gift = fit.getAttribute('data-gift') === '1';
        var most = 5;
        fit.querySelector('[data-noscript]').hidden = true;

        function one(name) { return fit.querySelector('[name="' + name + '"]:checked'); }
        function show(where, what, on) {
            where.querySelectorAll(what).forEach(function (x) { if (on) { x.removeAttribute('display'); } else { x.setAttribute('display', 'none'); } });
        }
        function text(what, n) { var x = pay.querySelector(what); if (x) { x.textContent = cash(n); } }

        function draw() {
            var coat = one('coat'), rims = one('rims'), seats = one('seats'), on = [].slice.call(fit.querySelectorAll('[name="extras[]"]:checked'));
            var has = {}, total = list, lines = [], t = coat.getAttribute('data-tones').split(' '), s = seats.getAttribute('data-tones').split(' ');
            on.forEach(function (x) { has[x.value] = true; });
            fit.querySelectorAll('[name="extras[]"]').forEach(function (x) { x.disabled = !x.checked && on.length >= most; });
            car.style.setProperty('--p', t[0]); car.style.setProperty('--pd', t[1]); car.style.setProperty('--pl', t[2]);
            car.style.setProperty('--g', has.tint ? '#0A0C0F' : '#1D2A33');
            car.querySelectorAll('.x-rim use').forEach(function (u) { u.setAttribute('href', '#rim-' + rims.value); });
            ['glow', 'box', 'line'].forEach(function (k) { show(car, '.x-' + k, has[k]); });
            inside.style.setProperty('--p', t[0]); inside.style.setProperty('--h', s[0]); inside.style.setProperty('--hd', s[1]); inside.style.setProperty('--s', s[2]);
            show(inside, '.x-stars', has.stars); show(inside, '.x-tartan', seats.value === 'tartan');

            // the bill, by the same rule as showroom_bill()
            var cost = function (x) { return +x.getAttribute('data-cost'); };
            var add = function (x, n, always) { if (n > 0 || always) { lines.push([x.getAttribute('data-name'), n]); total += n; } };
            add(coat, cost(coat)); add(rims, cost(rims)); add(seats, cost(seats));
            on.sort(function (a, b) { return cost(b) - cost(a); }).forEach(function (x, i) { add(x, gift && i === 0 ? 0 : cost(x), true); });
            var ul = pay.querySelector('[data-lines]');
            while (ul.children.length > 1) { ul.removeChild(ul.lastChild); }
            lines.forEach(function (l) {
                var li = document.createElement('li'), a = document.createElement('span'), b = document.createElement('b');
                a.textContent = l[0]; b.textContent = l[1] ? cash(l[1]) : 'Free'; li.appendChild(a); li.appendChild(b); ul.appendChild(li);
            });
            text('[data-total]', total);
            if (!buy) { return; }
            var pick = buy.querySelector('[data-trade]'), left = +pay.getAttribute('data-down');
            if (pick) { left += +pick.options[pick.selectedIndex].getAttribute('data-worth'); }
            var down = Math.max(Math.ceil(total * pc[0] / 100), Math.min(left, total)), loan = total - down;
            text('[data-cash]', Math.max(0, total - left));
            text('[data-now]', down - Math.min(left, total));
            text('[data-weekly]', Math.ceil((loan + Math.ceil(loan * pc[1] / 100)) / pc[2]));
            buy.elements.total.value = total; buy.elements.coat.value = coat.value; buy.elements.rims.value = rims.value; buy.elements.seats.value = seats.value;
            var box = buy.querySelector('[data-extras]');
            box.textContent = '';
            on.forEach(function (x) { var i = document.createElement('input'); i.type = 'hidden'; i.name = 'extras[]'; i.value = x.value; box.appendChild(i); });
        }

        fit.addEventListener('change', draw);
        if (buy) { buy.addEventListener('change', draw); }
        var sit = document.querySelector('[data-sit]');
        sit.setAttribute('role', 'button');
        sit.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var out = stage.querySelector('.sr-out'), seat = stage.querySelector('.sr-seat');
            out.hidden = !out.hidden; seat.hidden = !out.hidden;
            sit.textContent = out.hidden ? 'Get out' : 'Sit in it';
        });
        sit.addEventListener('keydown', function (e) { if (e.key === ' ') { e.preventDefault(); sit.click(); } });
        draw();
    }

    document.addEventListener('mcc:swap', function (e) { look(e.detail.root); });
    look(document);
}());
