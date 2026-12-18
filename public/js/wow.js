/* WAYGO motion layer. Pure JS, no libraries. Everything is skipped for reduced motion. */
(function () {
  'use strict';
  var reduce = function () {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.getAttribute('data-motion') === 'reduced';
  };
  var fine = window.matchMedia('(pointer: fine)').matches;
  var raf = window.requestAnimationFrame.bind(window);

  // Splits an element's text into words that can animate.
  function splitWords(el) {
    if (el.dataset.split) return;
    el.dataset.split = '1';
    var k = 0;
    var walk = function (node) {
      Array.prototype.slice.call(node.childNodes).forEach(function (n) {
        if (n.nodeType === 3) {
          var frag = document.createDocumentFragment();
          n.textContent.split(/(\s+)/).forEach(function (part) {
            if (!part) return;
            if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(' ')); return; }
            var w = document.createElement('span'); w.className = 'w';
            var i = document.createElement('i'); i.textContent = part; i.style.setProperty('--k', k++);
            w.appendChild(i); frag.appendChild(w);
          });
          n.parentNode.replaceChild(frag, n);
        } else if (n.nodeType === 1 && n.tagName !== 'BR' && n.tagName !== 'SVG') { walk(n); }
      });
    };
    walk(el);
    el.classList.add('wg-split');
    raf(function () { raf(function () { el.classList.add('in'); }); });
  }

  // Starts the entrance animation on the elements that ask for it.
  function init() {
    if (reduce()) return;
    var root = document.documentElement;

    // text reveal on the landing headings
    document.querySelectorAll('.wg-land h1, .wg-land h2, .wg-land-final h2').forEach(function (h, i) {
      if (h.closest('.wg-story')) return;
      if (h.tagName === 'H1') { splitWords(h); return; }
      var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { splitWords(h); io.disconnect(); } }); }, { threshold: .3 });
      io.observe(h);
    });

    // scroll progress bar
    var bar = document.createElement('div'); bar.className = 'wg-scrollbar'; document.body.appendChild(bar);

    // cursor glow
    var glow = null;
    if (fine) {
      glow = document.createElement('div'); glow.className = 'wg-cursor-glow'; document.body.appendChild(glow);
    }
    var gx = 0, gy = 0, tx = 0, ty = 0, glowOn = false;
    window.addEventListener('pointermove', function (e) {
      tx = e.clientX; ty = e.clientY;
      if (glow && !glowOn) { glow.classList.add('on'); glowOn = true; }
      // hero tilt + parallax depth
      var art = document.querySelector('.wg-land-art');
      if (art) {
        var r = art.getBoundingClientRect();
        var inside = e.clientY > r.top - 120 && e.clientY < r.bottom + 120;
        var nx = inside ? Math.max(-1, Math.min(1, ((e.clientX - r.left) / r.width - .5) * 2)) : 0;
        var ny = inside ? Math.max(-1, Math.min(1, ((e.clientY - r.top) / r.height - .5) * 2)) : 0;
        art.style.setProperty('--mx', nx.toFixed(3)); art.style.setProperty('--my', ny.toFixed(3));
        var tilt = art.querySelector('.wg-tilt');
        if (tilt) { tilt.style.setProperty('--ry', (nx * -6).toFixed(2) + 'deg'); tilt.style.setProperty('--rx', (ny * 5).toFixed(2) + 'deg'); }
      }
    }, { passive: true });
    document.addEventListener('pointerleave', function () { if (glow) { glow.classList.remove('on'); glowOn = false; } });

    (function loop() {
      gx += (tx - gx) * .14; gy += (ty - gy) * .14;
      if (glow) glow.style.transform = 'translate3d(' + gx.toFixed(1) + 'px,' + gy.toFixed(1) + 'px,0)';
      raf(loop);
    })();

    // magnetic buttons
    if (fine) {
      document.querySelectorAll('.wg-btn-primary, .wg-btn-ghost, .wg-nav-cta, .wg-strip-card').forEach(function (b) {
        if (b.closest('.wg-phone')) return;
        b.setAttribute('data-magnetic', '');
        b.addEventListener('pointermove', function (e) {
          var r = b.getBoundingClientRect(); var k = b.classList.contains('wg-strip-card') ? .03 : .14;
          b.style.translate = ((e.clientX - r.left - r.width / 2) * k).toFixed(1) + 'px ' + ((e.clientY - r.top - r.height / 2) * k).toFixed(1) + 'px';
        });
        b.addEventListener('pointerleave', function () { b.style.translate = ''; });
      });
    }

    // pinned route story
    var story = document.querySelector('[data-story]');
    /* The landing's own inline script owns the pin: it decides whether the story is live at all
       (wide screen, motion allowed) and marks it .wg-story-live. Drive the car here only when it
       is live, so a phone showing the stacked steps never gets a car sliding across them. */
    if (story && !story.classList.contains('wg-story-live')) story = null;
    var route = story && story.querySelector('.route');
    var car = story && story.querySelector('.st-car');
    if (story && route && car) {
      if (window.WG && WG.carSvg) car.innerHTML = WG.carSvg;
      var steps = story.querySelectorAll('.wg-story-step'); var dots = story.querySelectorAll('.wg-story-dots i');
      var L = route.getTotalLength();
      route.style.strokeDasharray = L; route.style.strokeDashoffset = L;
      var svg = story.querySelector('.wg-story-stage svg');
      var update = function () {
        var r = story.getBoundingClientRect(); var total = r.height - window.innerHeight * .9;
        var p = Math.max(0, Math.min(1, -r.top / Math.max(1, total)));
        route.style.strokeDashoffset = L * (1 - p);
        var pt = route.getPointAtLength(L * p), pt2 = route.getPointAtLength(Math.min(L, L * p + 2));
        var vb = svg.viewBox.baseVal, box = svg.getBoundingClientRect(), stage = svg.parentNode.getBoundingClientRect();
        var sc = Math.min(box.width / vb.width, box.height / vb.height);
        var ox = (box.width - vb.width * sc) / 2, oy = (box.height - vb.height * sc) / 2;
        var ang = Math.atan2(pt2.y - pt.y, pt2.x - pt.x) * 180 / Math.PI + 90;
        car.style.transform = 'translate(' + (ox + pt.x * sc).toFixed(1) + 'px,' + (oy + pt.y * sc).toFixed(1) + 'px) rotate(' + ang.toFixed(1) + 'deg) scale(' + (sc * 1.1).toFixed(2) + ')';
        var idx = Math.min(2, Math.floor(p * 3 * .999));
        steps.forEach(function (s, i) { s.classList.toggle('on', i === idx); });
        dots.forEach(function (d, i) { d.classList.toggle('on', i === idx); });
      };
      window.addEventListener('scroll', function () { raf(update); }, { passive: true });
      window.addEventListener('resize', update);
      update();
    }

    // progress bar
    var onScroll = function () {
      var h = document.documentElement; var max = h.scrollHeight - h.clientHeight;
      bar.style.setProperty('--p', max > 0 ? (h.scrollTop / max).toFixed(4) : 0);
    };
    window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
