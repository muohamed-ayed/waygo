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
  /* One handler owns the toggle. waygo.js and the older bundle each bound their
     own click to the same button, so one click flipped the theme twice (once to
     light, once back) and two washes painted over each other: yellow, then blue,
     then the page settled. The binding is marked on the button, so a second
     copy of any script that runs later stands down. */
  function store(t) {
    try { localStorage.setItem('waygo-theme', t); } catch (e) { /* private mode */ }
    try {
      var p = JSON.parse(localStorage.getItem('waygo-prefs') || '{}');
      p.theme = t;
      localStorage.setItem('waygo-prefs', JSON.stringify(p));
    } catch (e) { /* private mode */ }
  }

  /* The fill has to be the page's own ground colour, or the circle leaves a ring
     behind when it lands. The palette keeps that colour in --wg-bg per theme, so
     read it for the theme we are going to, then put the page back as it was. No
     paint happens between the two writes: this is all one task. */
  function groundFor(theme) {
    var root = document.documentElement;
    var was = root.dataset.theme;
    var value = '';
    try {
      root.dataset.theme = theme;
      value = getComputedStyle(root).getPropertyValue('--wg-bg').trim();
    } catch (e) { /* fall through */ }
    root.dataset.theme = was;
    return value || (theme === 'light' ? '#f4ecd9' : '#06100c');
  }

  function swapTheme(target, btn) {
    var root = document.documentElement;
    if (reduce() || typeof Element.prototype.animate !== 'function' || !document.body) {
      root.dataset.theme = target;
      store(target);
      return;
    }

    var vw = window.innerWidth, vh = window.innerHeight;
    var cx = vw / 2, cy = vh / 2;
    var box = btn ? btn.getBoundingClientRect() : { left: vw - 56, top: 16, width: 40, height: 40 };
    var ox = box.left + box.width / 2;
    var oy = box.top + box.height / 2;
    var reach = Math.hypot(Math.max(cx, vw - cx), Math.max(cy, vh - cy)) + 8;
    var size = 46;

    var orb = document.createElement('div');
    orb.className = 'wg-theme-orb ' + (target === 'light' ? 'sun' : 'moon');
    orb.setAttribute('aria-hidden', 'true');
    var glyph = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    glyph.setAttribute('class', 'glyph');
    glyph.setAttribute('viewBox', '0 0 20 20');
    glyph.setAttribute('aria-hidden', 'true');
    var use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
    use.setAttribute('href', target === 'light' ? '#wg-i-sun' : '#wg-i-moon');
    glyph.appendChild(use);
    orb.appendChild(glyph);
    document.body.appendChild(orb);

    var fill = document.createElement('div');
    fill.className = 'wg-theme-fill';
    fill.style.background = groundFor(target);
    document.body.appendChild(fill);

    var at = function (x, y) { return 'translate(' + (x - size / 2).toFixed(1) + 'px,' + (y - size / 2).toFixed(1) + 'px)'; };

    /* The sun leaves the icon, rises to the middle of the screen, and hangs there
       for a beat before the fill takes over from the centre. The travel is eased
       out, not snapped: it has to read as a rise, not as a pop. */
    var rise = orb.animate([
      { transform: at(ox, oy) + ' scale(.58)', opacity: 0, offset: 0 },
      { transform: at(ox + (cx - ox) * .22, oy + (cy - oy) * .22) + ' scale(1.05)', opacity: 1, offset: .12 },
      { transform: at(ox + (cx - ox) * .66, oy + (cy - oy) * .66) + ' scale(1.38)', opacity: 1, offset: .42 },
      { transform: at(cx, cy) + ' scale(1.72)', opacity: 1, offset: .66 },
      { transform: at(cx, cy) + ' scale(1.92)', opacity: 1, offset: .84 },
      { transform: at(cx, cy) + ' scale(2.1)', opacity: 1, offset: 1 }
    ], { duration: 660, easing: 'cubic-bezier(.34,.72,.28,1)', fill: 'forwards' });

    /* The page turns inside a circle that opens out of the middle of the screen. */
    var spread = fill.animate([
      { clipPath: 'circle(0px at 50% 50%)' },
      { clipPath: 'circle(' + reach.toFixed(1) + 'px at 50% 50%)' }
    ], { duration: 640, delay: 420, easing: 'cubic-bezier(.36,.08,.16,1)', fill: 'forwards' });

    var settled = false;
    var settle = function () {
      if (settled) return;
      settled = true;
      root.dataset.theme = target;
      store(target);
      /* The fill is the new ground colour, so it can go in the same frame as the
         flip: nothing of the old page is visible when it does. */
      if (orb.parentNode) orb.parentNode.removeChild(orb);
      if (fill.parentNode) fill.parentNode.removeChild(fill);
    };
    if (spread.finished && spread.finished.then) spread.finished.then(settle, settle);
    setTimeout(settle, 1900);
    rise.finished.then(function () { if (!settled) orb.style.opacity = '0'; }, function () {});
  }

  function themeEvent() {
    var buttons = Array.prototype.slice.call(document.querySelectorAll('#themeToggle, [data-theme-toggle]'));
    buttons.forEach(function (btn) {
      if (btn.dataset.wgThemeBound) return;
      btn.dataset.wgThemeBound = '1';
      btn.addEventListener('click', function () {
        var going = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        if (!reduce()) {
          btn.classList.remove('wg-firing');
          void btn.offsetWidth;
          btn.classList.add('wg-firing');
          setTimeout(function () { btn.classList.remove('wg-firing'); }, 700);
        }
        swapTheme(going, btn);
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { drawer(); themeEvent(); });
  } else {
    drawer();
    themeEvent();
  }
})();
