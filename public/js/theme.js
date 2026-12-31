/* Dark by default (set in the HTML). Light only when the visitor picks it; the choice is remembered in this browser. */
(function () {
  var root = document.documentElement;
  function current() { return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light'; }
  function paint() {
    var dark = current() === 'dark';
    // the icon itself is drawn in CSS (.theme-btn[data-theme-toggle]::before)
    document.querySelectorAll('[data-theme-toggle]').forEach(function (b) {
      b.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
      b.setAttribute('title', dark ? 'Light mode' : 'Dark mode');
      b.setAttribute('aria-pressed', dark ? 'true' : 'false');
    });
  }
  function apply(next) {
    if (next === 'dark') root.setAttribute('data-theme', 'dark'); else root.removeAttribute('data-theme');
    try { localStorage.setItem('theme', next); } catch (err) {}
    paint();
  }
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-theme-toggle]');
    if (!btn) return;
    var next = current() === 'dark' ? 'light' : 'dark';
    if (!document.startViewTransition || matchMedia('(prefers-reduced-motion:reduce)').matches) return apply(next);
    // the new theme opens as a circle from the button
    var r = btn.getBoundingClientRect();
    root.style.setProperty('--vx', r.left + r.width / 2 + 'px');
    root.style.setProperty('--vy', r.top + r.height / 2 + 'px');
    root.classList.add('theming');
    var done = function () { root.classList.remove('theming'); };
    document.startViewTransition(function () { apply(next); }).finished.then(done, done);
  });
  paint();
})();
