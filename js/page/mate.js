/* Its mouth moves when it has answered, its eyes while it looks it up, and the up arrow brings back what was asked last. The page does without any of it. */
(function () {
    'use strict';
    var last = '';
    document.addEventListener('submit', function (e) {
        var f = e.target, m = document.querySelector('.mt');
        if (!m || !f.matches || !f.matches('.mt-ask,.mt-chips')) { return; }
        var q = f.querySelector('#mt-q');
        last = q ? q.value : (e.submitter ? e.submitter.value : last);
        m.classList.add('wait');
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowUp' && e.target.id === 'mt-q' && e.target.value === '' && last) { e.preventDefault(); e.target.value = last; }
    });
    document.addEventListener('mcc:swap', function (e) {
        var m = document.querySelector('.mt'), s = document.getElementById('mt-says'), say = document.getElementById('mcc-say');
        if (!m || !s || (e.detail && e.detail.nav)) { return; }
        m.classList.add('talk');
        if (say) { say.textContent = s.querySelector('p').textContent; }
        var top = document.querySelector('.mt-stage').getBoundingClientRect().top;
        if (top < 0 && window.scrollBy) { window.scrollBy({ top: top - 80, behavior: window.MCC && MCC.calm ? 'auto' : 'smooth' }); }
    });
})();
