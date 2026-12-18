/* WAYGO shell: the phone drawer behind the header button, and the theme change.
   Both are plain DOM work with no library, and both stand down for reduced motion. */
(function () {
  'use strict';

  var reduce = function () {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
      document.documentElement.getAttribute('data-motion') === 'reduced';
  };

  /* ------------------------------------------------------------------ drawer */
  function drawer() {
    var panel = document.getElementById('wgNav');
    var toggle = document.querySelector('[data-wg-drawer]');
    if (!panel || !toggle) return;

    var root = document.documentElement;
    var veil = document.querySelector('[data-wg-drawer-veil]');
    var close = panel.querySelector('[data-wg-drawer-close]');
    var narrow = window.matchMedia('(max-width: 1199.98px)');
    var open = false;
    var lastFocus = null;

    function onKey(e) {
      if (e.key === 'Escape') { e.preventDefault(); set(false); }
    }

    function set(next) {
      if (next === open) return;
      open = next;
      root.classList.toggle('wg-drawer-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) {
        lastFocus = document.activeElement;
        document.addEventListener('keydown', onKey);
        if (close) close.focus();
      } else {
        document.removeEventListener('keydown', onKey);
        if (lastFocus && lastFocus.focus) { try { lastFocus.focus(); } catch (e) { /* detached */ } }
      }
    }

    toggle.addEventListener('click', function (e) {
      e.preventDefault();
      set(!open);
    });
    if (veil) veil.addEventListener('click', function () { set(false); });
    if (close) close.addEventListener('click', function () { set(false); });
    panel.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', function () { set(false); });
    });
    narrow.addEventListener('change', function () { if (!narrow.matches) set(false); });
    window.addEventListener('resize', function () { if (!narrow.matches) set(false); });
  }

  /* ------------------------------------------------------------ theme change */
  function themeEvent() {
    var btn = document.getElementById('themeToggle');
    if (!btn) return;

    btn.addEventListener('click', function () {
      var going = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
      if (reduce()) return;
      if (!btn.classList.contains('wg-firing')) {
        btn.classList.add('wg-firing');
        setTimeout(function () { btn.classList.remove('wg-firing'); }, 760);
      }
      /* A warm wash for daylight, a cool one for night: the page is already the new
         theme by the time this paints, so the change never waits on the animation. */
      var wash = document.createElement('div');
      wash.className = 'wg-theme-wash ' + (going === 'light' ? 'to-light' : 'to-dark');
      wash.setAttribute('aria-hidden', 'true');
      document.body.appendChild(wash);
      var gone = function () { if (wash.parentNode) wash.parentNode.removeChild(wash); };
      wash.addEventListener('animationend', gone);
      setTimeout(gone, 1400);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { drawer(); themeEvent(); });
  } else {
    drawer();
    themeEvent();
  }
})();
