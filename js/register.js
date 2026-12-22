/**
 * MCCodes Version 2.0.5b
 * Copyright (C) 2005-2012 Dabomstew
 * All rights reserved.
 *
 * Redistribution of this code in any form is prohibited, except in
 * the specific cases set out in the MCCodes Customer License.
 *
 * This code license may be used to run one (1) game.
 * A game is defined as the set of users and other game database data,
 * so you are permitted to create alternative clients for your game.
 *
 * If you did not obtain this code from MCCodes.com, you are in all likelihood
 * using it illegally. Please contact MCCodes to discuss licensing options
 * in this case.
 *
 * File: js/register.js
 * Signature: 4bea7180c37e405b9005226355cea1a1
 * Date: Fri, 20 Apr 12 08:50:30 +0000
 */

/**
 * The register page says whether a name, password or email will do while it is being typed.
 * v2's version never worked: it left out the header the check pages ask for, and read their answer as JSON.
 */
(() => {
    const pages = {username: 'checkun.php', password: 'check.php', email: 'checkem.php'};
    const waiting = {};

    const check = (field) => {
        const what = field.dataset.check, out = document.getElementById(what + 'result');
        clearTimeout(waiting[what]);
        if (field.value === '') {
            out.textContent = '';
            return;
        }
        waiting[what] = setTimeout(() => {
            const asked = field.value;
            fetch(pages[what], {
                method: 'post',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                body: new URLSearchParams({[what]: asked})
            }).then(r => r.ok ? r.text() : '').then(answer => {
                if (field.value === asked) {
                    out.innerHTML = answer;         // our own server's words, and never the player's
                }
            }).catch(() => { out.textContent = ''; });
        }, 300);
    };

    const match = () => {
        const one = document.getElementById('pw1').value, two = document.getElementById('pw2').value;
        document.getElementById('cpasswordresult').textContent = two === '' ? '' : (one === two ? 'They match' : 'Not the same yet');
    };

    document.addEventListener('input', ev => {
        if (ev.target.dataset && ev.target.dataset.check) {
            check(ev.target);
        }
        if (ev.target.type === 'password') {
            match();
        }
    });
})();
