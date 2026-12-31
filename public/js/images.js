/* Image placeholders: any <img> that is missing or fails to load becomes a honey cell (styles: .ph in app.css).
   Products show their initial, a broken logo falls back to the brand icon and name, anything unnamed gets a picture icon. */
window.placeholderHtml = function (name, extra) {
  var letter = Array.from((name || '').trim())[0], d = document.createElement('b');
  if (letter) d.textContent = letter.toUpperCase();
  else d.innerHTML = '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="1.5"/><circle cx="8.5" cy="10" r="1.5"/><path d="M4 18l5.5-5 3.5 3 3-2.5 4.5 4"/></svg>';
  return '<span class="ph' + (extra ? ' ' + extra : '') + '" aria-hidden="true">' + d.outerHTML + '</span>';
};
(function () {
  function swap(img) {
    if (!img.isConnected) return;
    var logo = img.closest('.logo');
    if (logo) {
      // one of two theme logos is broken: the other one serves both themes
      var twin = Array.from(logo.querySelectorAll('img')).find(function (i) { return i !== img; });
      if (twin) { img.remove(); twin.className = ''; return; }
      var mark = document.createElement('i'), name = img.alt;
      mark.textContent = img.dataset.icon || (name || '?')[0];
      img.replaceWith(mark);
      if (logo.textContent.indexOf(name) < 0) logo.append(' ' + name);
      return;
    }
    // inside an image frame the placeholder fills it; anywhere else it brings its own size
    img.outerHTML = window.placeholderHtml(img.dataset.name || img.alt, img.parentElement.matches('.im,.thumb,.mt,.img') ? '' : 'ph-box');
  }
  // error events do not bubble, so listen in the capture phase; this also covers images added later
  document.addEventListener('error', function (e) { if (e.target instanceof HTMLImageElement) swap(e.target); }, true);
  // images that failed before this script ran: load them once more to be sure, then swap
  function sweep() {
    document.querySelectorAll('img').forEach(function (img) {
      if (!img.complete || img.naturalWidth) return;
      if (!img.getAttribute('src')) return swap(img);
      var probe = new Image(); probe.onerror = function () { swap(img); }; probe.src = img.src;
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', sweep); else sweep();
})();
