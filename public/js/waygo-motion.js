/* WAYGO landing motion upgrade.
   GSAP + ScrollTrigger + Lenis, self-hosted under public/vendor because the demo runs on a school
   LAN that may have no internet. Fetched only on the public landing page, after the load event, so
   none of it delays the first paint. Nothing here is required for the page to work: with the
   libraries missing, on a low-end phone, or under reduced motion, the CSS reveal stays in charge. */
(function () {
  'use strict';

  var doc = document.documentElement;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
               doc.getAttribute('data-motion') === 'reduced';
  if (reduce || !window.gsap || !window.ScrollTrigger) return;

  var gsap = window.gsap;
  var ScrollTrigger = window.ScrollTrigger;
  gsap.registerPlugin(ScrollTrigger);

  // Smooth scroll is the heaviest part of this upgrade, so low-end phones keep native scrolling.
  var cores = navigator.hardwareConcurrency || 0;
  var memory = navigator.deviceMemory || 0;
  if (window.Lenis && cores > 4 && (memory === 0 || memory > 2)) {
    var lenis = new window.Lenis({ duration: 1.05, smoothWheel: true });
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add(function (time) { lenis.raf(time * 1000); });
    gsap.ticker.lagSmoothing(0);
    doc.classList.add('wg-lenis');
  }

  // Depth: the phone mockup and the decorations drift slower than the copy beside them.
  var hero = document.querySelector('.wg-land-hero');
  if (hero) {
    var scrub = { trigger: hero, start: 'top top', end: 'bottom top', scrub: true };
    var art = hero.querySelector('.wg-land-art');
    if (art) gsap.to(art, { yPercent: -7, ease: 'none', scrollTrigger: scrub });
    var glow = hero.querySelector('.wg-glow');
    if (glow) gsap.to(glow, { yPercent: 18, ease: 'none', scrollTrigger: scrub });
    var palms = hero.querySelectorAll('.wg-palm-deco');
    if (palms.length) gsap.to(palms, { yPercent: 12, ease: 'none', scrollTrigger: scrub });
  }

  // The pinned story stage settles into place as it enters, so the scene has depth.
  var stage = document.querySelector('.wg-story-stage');
  if (stage) {
    gsap.from(stage, {
      y: 40, scale: 0.96, ease: 'none',
      scrollTrigger: { trigger: '.wg-story', start: 'top bottom', end: 'top center', scrub: true }
    });
  }

  // A scrub position is recomputed once fonts and images settle, so nothing lands mid-page.
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { ScrollTrigger.refresh(); });
  ScrollTrigger.refresh();
})();
