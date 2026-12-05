(function () {
  var root = document.getElementById('wl-root');
  if (!root) return;
  if (window.gsap) { boot(); return; }
  var gs = document.createElement('script');
  gs.src = root.getAttribute('data-gsap') || '';
  gs.onload = function () { if (window.gsap) boot(); };
  document.head.appendChild(gs);
  function boot() {
  var gsap = window.gsap;
  var data = JSON.parse(root.getAttribute('data-items'));
  var EN = root.getAttribute('data-lang') === 'en';
  var UI = { 'صفحة الصورة': 'Photo page', 'المصدر': 'Source', 'روح هناك': 'Go there', 'كل المعالم': 'All landmarks', 'معالم الوادي الجديد': 'New Valley landmarks', 'إغلاق': 'Close', 'التالي': 'Next', 'السابق': 'Previous', 'المعالم': 'Landmarks', 'مصادر الصور وتراخيصها': 'Photo and text sources and licences', 'الصور من ويكيميديا كومنز بتراخيص حرة، وتظهر بعد التصغير والقص فقط. النصوص المختصرة من ويكيبيديا (CC BY-SA) أو ويكيداتا (CC0) وقد تتغير.': 'Photos are from Wikimedia Commons under free licences, only resized and cropped. Short texts come from Wikipedia (CC BY-SA) or Wikidata (CC0) and may change.', 'معلومات المعلم': 'Landmark information', 'اكتشف الوادي الجديد': 'Discover New Valley', 'إيقاف': 'Pause', 'تشغيل': 'Play', 'صورة: ': 'Photo: ', 'المعلومات: ': 'Info: ' };
  var tr = function (t) { if (!EN) return t; for (var k in UI) t = t.split(k).join(UI[k]); return t; };
  if (EN) {
    root.setAttribute('dir', 'ltr'); root.style.direction = 'ltr'; root.setAttribute('lang', 'en');
    data = data.map(function (l) { return Object.assign({}, l, { name: l.latin, latin: l.name, blurb: l.blurb_en || l.blurb, place: l.place_en || l.place, era: l.era_en || l.era, facts: l.facts_en || l.facts }); });
  }
  var base = root.getAttribute('data-photo-base');
  var ridesUrl = root.getAttribute('data-rides-url');
  var moreUrl = root.getAttribute('data-more-url') || '';
  var n = data.length;
  var digits = '٠١٢٣٤٥٦٧٨٩';
  var ar = function (v) { if (EN) return String(v); return String(v).replace(/\d/g, function (d) { return digits[d]; }); };
  var esc = function (s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; };
  var small = function () { return window.innerWidth < 700; };
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var idx = 0, prev = -1, auto = !reduce, timer = null, first = true, touch = null;

  var html = '<div class="wl-stage" style="touch-action:pan-y">';
  data.forEach(function (l) {
    html += '<div class="wl-slide"><div class="wl-photo"><img src="' + base + l.photo + '" alt="' + esc(l.alt) + '" style="object-position:' + l.pos + '" draggable="false"></div></div>';
  });
  html += '<div class="wl-shade"></div><canvas class="wl-dust" aria-hidden="true"></canvas>' +
    '<header class="wl-top"><div class="wl-brand"><span class="wl-mark">W</span><span>اكتشف الوادي الجديد</span></div><button type="button" class="wl-tag" data-act="grid">كل المعالم (' + ar(n) + ')</button></header>' +
    '<div class="wl-copy"></div><aside class="wl-glass" aria-label="معلومات المعلم"></aside><div class="wl-credit-line"></div>' +
    '<div class="wl-bar"><div class="wl-ctrl">' +
    '<button type="button" class="wl-arrow" data-act="prev" aria-label="السابق"><svg viewBox="0 0 24 24" width="20" height="20"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>' +
    '<button type="button" class="wl-arrow" data-act="next" aria-label="التالي"><svg viewBox="0 0 24 24" width="20" height="20"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>' +
    '<button type="button" class="wl-play" data-act="play"></button></div><div class="wl-thumbs" role="tablist" aria-label="المعالم">';
  data.forEach(function (l, i) {
    html += '<button type="button" role="tab" class="wl-thumb" data-i="' + i + '" aria-label="' + esc(l.name) + '"><img src="' + base + l.photo + '" alt="" style="object-position:' + l.pos + '" draggable="false" loading="lazy"><span>' + esc(l.name) + '</span></button>';
  });
  html += '</div></div><div class="wl-grid" role="dialog" aria-label="كل المعالم" hidden><div class="wl-grid-head"><h2>معالم الوادي الجديد</h2><button type="button" class="wl-close" data-act="close" aria-label="إغلاق"><svg viewBox="0 0 24 24" width="18" height="18"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg></button></div><div class="wl-cards">';
  data.forEach(function (l, i) {
    html += '<button type="button" class="wl-card" data-i="' + i + '" data-card="1"><img src="' + base + l.photo + '" alt="" style="object-position:' + l.pos + '" draggable="false" loading="lazy"><span><small>' + esc(l.place) + '</small><b>' + esc(l.name) + '</b></span></button>';
  });
  html += '</div></div></div>' +
    '<details class="wl-credits"><summary>مصادر الصور وتراخيصها</summary><p>الصور من ويكيميديا كومنز بتراخيص حرة، وتظهر بعد التصغير والقص فقط. النصوص المختصرة من ويكيبيديا (CC BY-SA) أو ويكيداتا (CC0) وقد تتغير.</p><ul>';
  data.forEach(function (l) {
    html += '<li><b>' + esc(l.name) + '</b><span>' + esc(l.credit.author) + ' · ' + esc(l.credit.license) + '</span><a href="' + esc(l.credit.url) + '" target="_blank" rel="noopener noreferrer">صفحة الصورة</a>' + (l.src ? '<a href="' + esc(l.src.url) + '" target="_blank" rel="noopener noreferrer">' + esc(l.src.name) + '</a>' : '') + '</li>';
  });
  html += '</ul></details>';
  root.innerHTML = tr(html);

  var stage = root.querySelector('.wl-stage');
  var slides = [].slice.call(root.querySelectorAll('.wl-slide'));
  var thumbs = [].slice.call(root.querySelectorAll('.wl-thumb'));
  var strip = root.querySelector('.wl-thumbs');
  var copy = root.querySelector('.wl-copy');
  var glass = root.querySelector('.wl-glass');
  var creditLine = root.querySelector('.wl-credit-line');
  var grid = root.querySelector('.wl-grid');
  var playBtn = root.querySelector('.wl-play');

  var fill = function () {
    var l = data[idx];
    var dest = ridesUrl + '?dest=' + l.lat + ',' + l.lng + ',' + encodeURIComponent(l.name);
    copy.innerHTML = tr('<div class="wl-kicker"><span class="wl-dot"></span>' + esc(l.place) + ' · ' + esc(l.era) + '</div>' +
      '<h2 class="wl-title">' + l.name.split(' ').map(function (w) { return '<span class="wl-word">' + esc(w) + '</span>'; }).join('') + '</h2>' +
      '<div class="wl-latin" dir="ltr">' + esc(l.latin) + '</div><p class="wl-blurb">' + esc(l.blurb) + '</p>' +
      '<div class="wl-go-wrap"><a class="wl-go" href="' + dest + '"><span>روح هناك</span><svg viewBox="0 0 24 24" width="18" height="18"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></a>' +
      (moreUrl ? '<a class="wl-more" href="' + moreUrl + '">كل المعالم</a>' : '') + '</div>');
    glass.innerHTML = tr('<div class="wl-count"><b>' + ar(idx + 1) + '</b><span> / ' + ar(n) + '</span></div><dl>' +
      l.facts.map(function (f) { return '<div class="wl-fact"><dt>' + esc(f.label) + '</dt><dd>' + esc(f.value) + '</dd></div>'; }).join('') + '</dl>');
    creditLine.innerHTML = tr('صورة: ' + esc(l.credit.author) + ' · ' + esc(l.credit.license) + ' · <a href="' + esc(l.credit.url) + '" target="_blank" rel="noopener noreferrer">المصدر</a>' + (l.src ? ' · المعلومات: <a href="' + esc(l.src.url) + '" target="_blank" rel="noopener noreferrer">' + esc(l.src.name) + '</a>' : ''));
    thumbs.forEach(function (t, i) { t.classList.toggle('is-active', i === idx); t.setAttribute('aria-selected', i === idx ? 'true' : 'false'); });
    slides.forEach(function (s, i) { s.setAttribute('aria-hidden', i === idx ? 'false' : 'true'); });
    playBtn.textContent = tr(auto ? 'إيقاف' : 'تشغيل');
    playBtn.setAttribute('aria-pressed', auto ? 'true' : 'false');
  };

  var animate = function () {
    var el = slides[idx];
    var pv = prev >= 0 ? slides[prev] : null;
    slides.forEach(function (x, i) { if (i !== idx && x !== pv) gsap.set(x, { autoAlpha: 0 }); });
    if (first) { first = false; gsap.set(el, { autoAlpha: 1, zIndex: 2 }); return; }
    var img = el.querySelector('img');
    var tl = gsap.timeline();
    if (pv) {
      gsap.killTweensOf(pv);
      gsap.set(pv, { zIndex: 1, autoAlpha: 1 });
      tl.to(pv, { scale: 0.9, yPercent: -6, filter: 'brightness(0.3)', duration: 1.3, ease: 'power3.inOut' }, 0);
      tl.set(pv, { autoAlpha: 0, clearProps: 'transform,filter' }, 1.35);
    }
    gsap.killTweensOf(el);
    gsap.set(el, { zIndex: 2, autoAlpha: 1, yPercent: 100, scale: 1, filter: 'none', borderTopLeftRadius: small() ? 40 : 90, borderTopRightRadius: small() ? 40 : 90 });
    tl.to(el, { yPercent: 0, duration: 1.3, ease: 'expo.inOut' }, 0);
    tl.to(el, { borderTopLeftRadius: 0, borderTopRightRadius: 0, duration: 1.1, ease: 'power2.out' }, 0.2);
    if (img) tl.fromTo(img, { scale: 1.45, yPercent: -12 }, { scale: 1, yPercent: 0, duration: 1.6, ease: 'expo.out' }, 0.05);
    tl.fromTo(root.querySelectorAll('.wl-copy > *, .wl-glass'), { y: 36, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 0.9, stagger: 0.09, ease: 'power3.out' }, 0.7);
    tl.fromTo(root.querySelectorAll('.wl-word'), { yPercent: 110 }, { yPercent: 0, duration: 1, stagger: 0.1, ease: 'expo.out' }, 0.75);
  };

  var center = function () {
    var b = thumbs[idx];
    var target = b.offsetLeft - strip.clientWidth / 2 + b.clientWidth / 2;
    gsap.to(strip, { scrollLeft: target, duration: 0.7, ease: 'power3.out' });
  };

  var schedule = function () {
    clearInterval(timer);
    if (auto) timer = setInterval(function () { go(idx + 1, false); }, 7500);
  };

  var go = function (i, manual) {
    var next = ((i % n) + n) % n;
    if (manual) { auto = false; }
    if (next !== idx) { prev = idx; idx = next; fill(); animate(); center(); }
    else if (manual) fill();
    schedule();
  };

  root.addEventListener('click', function (e) {
    var t = e.target.closest('[data-act],[data-i]');
    if (!t || !root.contains(t)) return;
    var act = t.getAttribute('data-act');
    if (act === 'prev') go(idx - 1, true);
    else if (act === 'next') go(idx + 1, true);
    else if (act === 'play') { auto = !auto; fill(); schedule(); }
    else if (act === 'grid') { grid.hidden = false; auto = false; fill(); schedule(); }
    else if (act === 'close') grid.hidden = true;
    else if (t.hasAttribute('data-i')) { var card = t.hasAttribute('data-card'); go(+t.getAttribute('data-i'), true); if (card) grid.hidden = true; }
  });

  document.addEventListener('keydown', function (e) {
    var r = root.getBoundingClientRect();
    var visible = r.top < window.innerHeight * 0.7 && r.bottom > window.innerHeight * 0.3;
    if (e.key === 'Escape') grid.hidden = true;
    if (!visible || /input|textarea|select/i.test((e.target.tagName || ''))) return;
    if (e.key === 'ArrowLeft') go(idx + 1, true);
    else if (e.key === 'ArrowRight') go(idx - 1, true);
  });

  stage.addEventListener('pointermove', function (e) {
    if (e.pointerType === 'touch') return;
    var r = stage.getBoundingClientRect();
    stage.style.setProperty('--px', ((e.clientX - r.left) / r.width - 0.5).toFixed(3));
    stage.style.setProperty('--py', ((e.clientY - r.top) / r.height - 0.5).toFixed(3));
  });
  stage.addEventListener('pointerdown', function (e) { touch = { x: e.clientX, y: e.clientY }; });
  stage.addEventListener('pointerup', function (e) {
    var s0 = touch; touch = null;
    if (!s0 || !grid.hidden) return;
    var dx = e.clientX - s0.x, dy = e.clientY - s0.y;
    if (Math.abs(dx) > 55 && Math.abs(dx) > Math.abs(dy) * 1.4) go(dx > 0 ? idx + 1 : idx - 1, true);
  });

  var canvas = root.querySelector('.wl-dust');
  var ctx = canvas.getContext('2d');
  if (ctx && !reduce) {
    var w = 0, h = 0, dpr = Math.min(window.devicePixelRatio || 1, 2), specks = [], visibleStage = true;
    var resize = function () { w = canvas.clientWidth; h = canvas.clientHeight; canvas.width = w * dpr; canvas.height = h * dpr; ctx.setTransform(dpr, 0, 0, dpr, 0, 0); };
    resize();
    window.addEventListener('resize', resize);
    var count = w < 600 ? 36 : 70;
    for (var k = 0; k < count; k++) specks.push({ x: Math.random() * w, y: Math.random() * h, r: Math.random() * 1.8 + 0.4, vx: (Math.random() - 0.3) * 0.25, vy: -(Math.random() * 0.35 + 0.08), a: Math.random() * 0.5 + 0.15, t: Math.random() * 6.28 });
    if ('IntersectionObserver' in window) new IntersectionObserver(function (en) { visibleStage = en[0].isIntersecting; }).observe(stage);
    var tick = function () {
      if (visibleStage) {
        ctx.clearRect(0, 0, w, h);
        specks.forEach(function (s) {
          s.x += s.vx; s.y += s.vy; s.t += 0.015;
          if (s.y < -4) { s.y = h + 4; s.x = Math.random() * w; }
          if (s.x > w + 4) s.x = -4;
          if (s.x < -4) s.x = w + 4;
          var g = ctx.createRadialGradient(s.x, s.y, 0, s.x, s.y, s.r * 4);
          var al = s.a * (0.6 + 0.4 * Math.sin(s.t));
          g.addColorStop(0, 'rgba(245,185,66,' + al + ')');
          g.addColorStop(1, 'rgba(245,185,66,0)');
          ctx.fillStyle = g;
          ctx.beginPath(); ctx.arc(s.x, s.y, s.r * 4, 0, 6.28); ctx.fill();
        });
      }
      requestAnimationFrame(tick);
    };
    tick();
  }

  fill();
  animate();
  center();
  schedule();
  }
})();
