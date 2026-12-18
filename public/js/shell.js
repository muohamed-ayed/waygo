/* WAYGO shell: the phone drawer behind the header button, and the theme change.
   Both are plain DOM work with no library, and both stand down for reduced motion. */
(function () {
  'use strict';

  var reduce = function () {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
      document.documentElement.getAttribute('data-motion') === 'reduced';
  };

  /* ------------------------------------------------------------------ drawer */
  // The phone drawer: its open state, its veil and its keys.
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

    // Closes the drawer on Escape.
    function onKey(e) {
      if (e.key === 'Escape') { e.preventDefault(); set(false); }
    }

    // Opens or closes the drawer.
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
  // Saves the chosen theme.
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
  // The page's own ground colour for a theme.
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

  /* The phone's status bar and the desktop window frame wear the page's own ground colour, so the
     app does not sit inside a strip of some other colour. It is read from the palette after the
     theme has landed, which keeps it from drifting away from what is actually on screen. */
  // Paints the browser chrome in the page's ground colour.
  function syncChrome() {
    var meta = document.getElementById('wgThemeColor');
    if (!meta) return;
    var root = document.documentElement;
    var ground = '';
    try {
      var cs = getComputedStyle(root);
      ground = cs.getPropertyValue('--bg').trim() || cs.getPropertyValue('--wg-bg').trim();
    } catch (e) { /* fall through to the fixed colours */ }
    if (!ground) ground = root.dataset.theme === 'light' ? '#f4ecd9' : '#06100c';
    meta.setAttribute('content', ground);
  }

  // Changes the theme, with the circle animation when it may.
  function swapTheme(target, btn) {
    var root = document.documentElement;
    if (reduce() || typeof Element.prototype.animate !== 'function' || !document.body) {
      root.dataset.theme = target;
      store(target);
      syncChrome();
      return;
    }

    var vw = window.innerWidth, vh = window.innerHeight;
    var cx = vw / 2, cy = vh / 2;
    var box = btn ? btn.getBoundingClientRect() : { left: vw - 56, top: 16, width: 40, height: 40 };
    var ox = box.left + box.width / 2;
    var oy = box.top + box.height / 2;
    var reach = Math.hypot(Math.max(cx, vw - cx), Math.max(cy, vh - cy)) + 8;
    var size = 18; /* the button's own icon box, so the mark starts as the icon itself */

    /* The mark is the icon's own sun (or moon), drawn from the same symbol the button
       shows, in the same 1.5 stroke and at the same size. It starts exactly over the
       icon, so the eye reads one shape leaving the button rather than a second disc
       appearing beside it, and then it lifts to the middle of the screen and grows. */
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

    /* The button's own icon steps aside for the same beat, so the lifted mark is the only
       sun on screen. It comes back in settle(), by which time the theme has flipped and the
       icon for the new theme is the one that shows. */
    var icon = btn ? btn.querySelector('.wg-ic') : null;
    if (icon) icon.style.opacity = '0';

    var fill = document.createElement('div');
    fill.className = 'wg-theme-fill';
    fill.style.background = groundFor(target);
    document.body.appendChild(fill);

    var at = function (x, y, s) {
      return 'translate(' + (x - size / 2).toFixed(1) + 'px,' + (y - size / 2).toFixed(1) + 'px) scale(' + s + ')';
    };

    /* It leaves the icon at its own size, rises to the middle of the screen and keeps
       growing until the fill takes over from the centre. Eased out, not snapped: a rise,
       not a pop. */
    var rise = orb.animate([
      { transform: at(ox, oy, 1), opacity: 1, offset: 0 },
      { transform: at(ox + (cx - ox) * .22, oy + (cy - oy) * .22, 1.5), opacity: 1, offset: .16 },
      { transform: at(ox + (cx - ox) * .62, oy + (cy - oy) * .62, 2.4), opacity: 1, offset: .46 },
      { transform: at(cx, cy, 3.1), opacity: 1, offset: .74 },
      { transform: at(cx, cy, 3.5), opacity: 1, offset: 1 }
    ], { duration: 640, easing: 'cubic-bezier(.32,.72,.26,1)', fill: 'forwards' });

    /* The page turns inside a circle that opens out of the middle of the screen. */
    var spread = fill.animate([
      { clipPath: 'circle(0px at 50% 50%)' },
      { clipPath: 'circle(' + reach.toFixed(1) + 'px at 50% 50%)' }
    ], { duration: 640, delay: 460, easing: 'cubic-bezier(.36,.08,.16,1)', fill: 'forwards' });

    var settled = false;
    var settle = function () {
      if (settled) return;
      settled = true;
      root.dataset.theme = target;
      store(target);
      syncChrome();
      /* The fill is the new ground colour, so it can go in the same frame as the
         flip: nothing of the old page is visible when it does. */
      if (orb.parentNode) orb.parentNode.removeChild(orb);
      if (fill.parentNode) fill.parentNode.removeChild(fill);
      if (icon) icon.style.opacity = '';
    };
    if (spread.finished && spread.finished.then) spread.finished.then(settle, settle);
    setTimeout(settle, 1900);
    rise.finished.then(function () { if (!settled) orb.style.opacity = '0'; }, function () {});
  }

  // Tells the other tabs that the theme changed.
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
    document.addEventListener('DOMContentLoaded', function () { drawer(); themeEvent(); syncChrome(); });
  } else {
    drawer();
    themeEvent();
    syncChrome();
  }
})();
