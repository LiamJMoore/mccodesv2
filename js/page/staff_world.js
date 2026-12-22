/* Staff, the ready-made city: ticking a kind ticks what it needs, so the boxes always say what will be added. The server does the same without this. */
document.addEventListener('change', function (e) {
  var form = e.target.closest && e.target.closest('form.sw');
  if (!form || e.target.name !== 'kinds[]') return;
  var box = function (kind) { return form.querySelector('input[value="' + kind + '"]'); };
  if (e.target.checked) {
    (e.target.dataset.needs || '').split(' ').forEach(function (k) { var b = k && box(k); if (b && !b.disabled) b.checked = true; });
  } else {
    form.querySelectorAll('input[data-needs]').forEach(function (b) { if (b.dataset.needs.split(' ').indexOf(e.target.value) > -1) b.checked = false; });
  }
});
