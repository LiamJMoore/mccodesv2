/* LMCodes: the street map. Pressing a block changes the panel without going anywhere; without this file it is a link. */
(function () {
  'use strict';
  if (window.mccTurf) { return; }
  window.mccTurf = true;
  document.addEventListener('click', function (ev) {
    var a = ev.target.closest && ev.target.closest('.blocks-map a[data-block], .book a[href*="block="], .talk a[href*="block="]');
    if (!a || ev.defaultPrevented || ev.button || ev.metaKey || ev.ctrlKey || ev.shiftKey || !window.MCC || !window.MCC.refresh) { return; }
    var url = a.getAttribute('href').split('#')[0], n = url.split('block=')[1];
    ev.preventDefault();
    history.pushState(null, '', url);
    Promise.resolve(window.MCC.refresh(url)).then(function () {
      var to = document.getElementById('block');
      if (!to) { return; }
      var top = to.getBoundingClientRect().top;
      if (top > innerHeight * 0.7 || top < 0) {
        to.scrollIntoView({behavior: matchMedia('(prefers-reduced-motion:reduce)').matches ? 'auto' : 'smooth', block: 'start'});
      }
      var same = document.querySelector('.blocks-map a[data-block="' + n + '"]:not([tabindex])');
      if (same) { same.focus({preventScroll: true}); }
    });
  });
  window.addEventListener('popstate', function () {
    if (document.querySelector('.blocks-map') && window.MCC && window.MCC.refresh) { window.MCC.refresh(location.href.split('#')[0]); }
  });
}());
