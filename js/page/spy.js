/* LMCodes: ruling people out at the line-up. It is kept in this browser only, and nothing is sent. */
(function () {
  function start() {
    document.querySelectorAll('[data-lineup]').forEach(function (list) {
      if (list.dataset.ready) return;
      list.dataset.ready = '1';
      var key = 'mcc-lineup-' + list.dataset.lineup, out = [];
      try { out = JSON.parse(localStorage.getItem(key) || '[]'); } catch (e) { out = []; }
      function show(b) {
        var off = out.indexOf(b.dataset.who) >= 0;
        b.setAttribute('aria-pressed', off ? 'true' : 'false');
        b.parentNode.className = off ? 'dim' : 'lit';
      }
      list.querySelectorAll('button').forEach(function (b) {
        show(b);
        b.addEventListener('click', function () {
          var i = out.indexOf(b.dataset.who);
          if (i >= 0) out.splice(i, 1); else out.push(b.dataset.who);
          try { localStorage.setItem(key, JSON.stringify(out)); } catch (e) { /* private window: it lasts until the page is left */ }
          show(b);
        });
      });
    });
  }
  start();
  document.addEventListener('mcc:swap', start);
})();
