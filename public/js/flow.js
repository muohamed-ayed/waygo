/* Scroll and page-transition motion (GSAP and Lenis) for the landing page. */
(function () {
  if (!window.gsap) return;
  var calm = matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.dataset.motion === 'reduced';
  if (calm) return;
  document.documentElement.dataset.flow = '1';
  if (window.ScrollTrigger) gsap.registerPlugin(ScrollTrigger);

  document.querySelectorAll('.leaflet-container,.wg-assist-log,.wg-notif-panel,.modal,textarea,.table-responsive,.dropdown-menu').forEach(function (el) { el.setAttribute('data-lenis-prevent', ''); });
  var lenis = null;
  if (window.Lenis && !document.querySelector('.leaflet-container')) {
    lenis = new Lenis({ duration: 1.05, easing: function (t) { return 1 - Math.pow(1 - t, 3); }, smoothWheel: true });
    if (window.ScrollTrigger) lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add(function (t) { lenis.raf(t * 1000); });
    gsap.ticker.lagSmoothing(0);
    document.documentElement.classList.add('lenis');
  }

  var links = document.querySelectorAll('.wg-navbar .wg-nav-link');
  if (links.length && innerWidth >= 1400) gsap.from(links, { y: -10, opacity: 0, duration: .55, ease: 'power3.out', stagger: .05, delay: .1 });
  var tools = document.querySelectorAll('.wg-navbar .wg-tools > *, .wg-navbar .wg-userdd');
  if (tools.length && innerWidth >= 1400) gsap.from(tools, { y: -10, opacity: 0, duration: .5, ease: 'power3.out', stagger: .06, delay: .25 });

  var head = document.querySelector('main h1, main .wg-title'); if (head && head.closest('.wg-land')) head = null;
  if (head) gsap.from(head, { y: 18, opacity: 0, duration: .7, ease: 'power3.out' });

  if (window.ScrollTrigger) {
    var below = [];
    document.querySelectorAll('main .wg-card, main .lm-card, main .sf-card, main .gd-card, main .wg-strip-card').forEach(function (el) {
      var r = el.getBoundingClientRect();
      if (r.top > innerHeight * .92 && !el.closest('.leaflet-container')) below.push(el);
    });
    below.forEach(function (el) { el.classList.add('fl-hold'); });
    ScrollTrigger.batch(below, {
      start: 'top 90%', once: true,
      onEnter: function (batch) { gsap.to(batch, { opacity: 1, y: 0, duration: .7, ease: 'power3.out', stagger: .08, overwrite: true, clearProps: 'opacity,transform' }); batch.forEach(function (b) { b.classList.remove('fl-hold'); }); }
    });
    document.querySelectorAll('main .wg-stat-num, main [data-count]').forEach(function (el) {
      var v = parseFloat(String(el.textContent).replace(/[^0-9.]/g, ''));
      if (!isFinite(v) || v <= 0 || el.children.length) return;
      var txt = el.textContent, o = { n: 0 }, dec = (String(v).split('.')[1] || '').length;
      ScrollTrigger.create({ trigger: el, start: 'top 95%', once: true, onEnter: function () {
        gsap.to(o, { n: v, duration: 1.1, ease: 'power2.out', onUpdate: function () { el.textContent = txt.replace(/[0-9][0-9.,]*/, o.n.toFixed(dec)); }, onComplete: function () { el.textContent = txt; } });
      } });
    });
  }
  var fine = function (e) { return e.pointerType === 'mouse'; };
  document.querySelectorAll('.wg-btn-primary, .wg-btn-ghost, .wg-signout, .wg-assist-fab, .wg-rocker, .wg-lang').forEach(function (b) {
    var qx = gsap.quickTo(b, 'x', { duration: .45, ease: 'power3.out' }), qy = gsap.quickTo(b, 'y', { duration: .45, ease: 'power3.out' });
    b.addEventListener('pointermove', function (e) {
      if (!fine(e)) return;
      var r = b.getBoundingClientRect();
      qx((e.clientX - r.left - r.width / 2) * .22); qy((e.clientY - r.top - r.height / 2) * .28);
    });
    b.addEventListener('pointerleave', function () { qx(0); qy(0); });
  });

  if (window.ScrollTrigger) {
    document.querySelectorAll('.wg-land-art').forEach(function (el) {
      gsap.to(el, { yPercent: -7, ease: 'none', scrollTrigger: { trigger: el, start: 'top bottom', end: 'bottom top', scrub: .6 } });
    });
    document.querySelectorAll('.wg-land h2, .sf-card img, .lm-card img').forEach(function (el) {
      if (el.tagName === 'IMG') gsap.fromTo(el, { scale: 1.12 }, { scale: 1, ease: 'none', scrollTrigger: { trigger: el, start: 'top bottom', end: 'bottom 30%', scrub: .5 } });
    });
  }

  var main = document.querySelector('main');
  if (main) {
    gsap.fromTo(main, { opacity: 0, y: 10 }, { opacity: 1, y: 0, duration: .45, ease: 'power2.out', clearProps: 'opacity,transform' });
    window.addEventListener('pageshow', function (e) { if (e.persisted) gsap.set(main, { opacity: 1, y: 0 }); });
    document.addEventListener('click', function (e) {
      var a = e.target.closest && e.target.closest('a[href]');
      if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || a.target || a.hasAttribute('download') || a.classList.contains('wg-lang')) return;
      var u = new URL(a.href, location.href);
      if (u.origin !== location.origin || (u.pathname === location.pathname && u.search === location.search) || /\.(pdf|xlsx|csv|zip)$/i.test(u.pathname) || u.searchParams.get('format')) return;
      e.preventDefault();
      gsap.to(main, { opacity: 0, y: -8, duration: .22, ease: 'power1.in', onComplete: function () { location.href = a.href; } });
    });
  }
})();
