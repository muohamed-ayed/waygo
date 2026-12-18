/* The shared entrance animations and the card tilt. */
(function () {
  var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  // Reveals each element as it scrolls into view.
  function reveal() {
    var els = document.querySelectorAll('.lm-card,.sf-card,.gd-card,.wg-card,.wg-strip-card');
    if (!('IntersectionObserver' in window) || calm || document.documentElement.dataset.flow) return;
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) {
        if (e.isIntersecting) { e.target.classList.add('mo-in'); io.unobserve(e.target); }
      });
    }, { threshold: .08 });
    els.forEach(function (el, i) {
      var r = el.getBoundingClientRect();
      if (r.top < innerHeight * .95) return;
      el.classList.add('mo-pre');
      el.style.setProperty('--mo-d', ((i % 4) * 70) + 'ms');
      io.observe(el);
    });
  }
  // Tilts a card as the pointer moves over it.
  function tilt() {
    if (calm) return;
    document.querySelectorAll('.lm-card,.sf-card').forEach(function (c) {
      c.addEventListener('pointermove', function (e) {
        if (e.pointerType === 'touch') return;
        var r = c.getBoundingClientRect();
        var x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
        c.style.setProperty('--mo-ry', (x * 7).toFixed(2) + 'deg');
        c.style.setProperty('--mo-rx', (y * -7).toFixed(2) + 'deg');
        c.style.setProperty('--mo-gx', ((x + .5) * 100).toFixed(1) + '%');
        c.style.setProperty('--mo-gy', ((y + .5) * 100).toFixed(1) + '%');
      });
      c.addEventListener('pointerleave', function () {
        c.style.setProperty('--mo-ry', '0deg');
        c.style.setProperty('--mo-rx', '0deg');
      });
    });
  }
  // Adds the scrolled state to the navigation bar.
  function nav() {
    var n = document.querySelector('.wg-navbar');
    if (!n) return;
    var on = function () { n.classList.toggle('mo-scrolled', scrollY > 12); };
    on();
    addEventListener('scroll', on, { passive: true });
  }
  // The press feedback on buttons and cards.
  function press() {
    document.addEventListener('pointerdown', function (e) {
      var b = e.target.closest && e.target.closest('.wg-btn-primary,.wg-btn-soft,.lm-chip');
      if (!b || calm) return;
      var r = b.getBoundingClientRect(), s = document.createElement('span');
      s.className = 'mo-ripple';
      s.style.left = (e.clientX - r.left) + 'px';
      s.style.top = (e.clientY - r.top) + 'px';
      b.classList.add('mo-host');
      b.appendChild(s);
      setTimeout(function () { s.remove(); }, 650);
    });
  }
  // Opens and closes the notifications panel.
  function bell() {
    var b = document.getElementById('wgBell');
    if (!b || calm) return;
    var body = b.querySelector('.mo-bell-body'), clap = b.querySelector('.mo-bell-clapper');
    if (!body || !body.animate) return;
    var ring = function () {
      var swing = [0, 18, -15, 11, -7, 3, 0].map(function (d) { return { rotate: d + 'deg' }; });
      body.animate(swing, { duration: 760, easing: 'ease-out' });
      clap.animate(swing.map(function (f) { var d = parseFloat(f.rotate); return { rotate: (-d * 1.4) + 'deg', translate: (d * .08) + 'px 0' }; }), { duration: 760, delay: 40, easing: 'ease-out' });
    };
    var unread = function () { var d = document.getElementById('wgBellDot'); return d && parseInt(d.textContent, 10) > 0; };
    b.addEventListener('pointerenter', ring);
    setTimeout(function () { if (unread()) ring(); }, 1200);
    setInterval(function () { if (unread() && !document.hidden) ring(); }, 30000);
  }
  // Starts every motion helper.
  function init() { reveal(); tilt(); nav(); press(); bell(); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
