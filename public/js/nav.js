/* The navigation bar behaviour: the drawer, the scroll state and the active item. */
(function () {
  var motionOk = function () { return !matchMedia('(prefers-reduced-motion: reduce)').matches && (document.documentElement.dataset.motion !== 'reduced'); };
  document.addEventListener('DOMContentLoaded', function () {
    var rock = document.getElementById('themeToggle');
    var sync = function () { if (rock) rock.setAttribute('aria-checked', String(document.documentElement.dataset.theme === 'dark')); };
    sync();
    if (rock) new MutationObserver(sync).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
    document.querySelectorAll('.wg-lang').forEach(function (a) {
      a.addEventListener('click', function (e) {
        if (e.metaKey || e.ctrlKey) return;
        e.preventDefault();
        var href = a.href;
        if (!motionOk()) { location.href = href; return; }
        a.classList.add('is-go');
        var k = a.querySelector('.wg-lang-knob');
        if (k && k.animate) k.animate([{ scale: '1 1' }, { scale: '1.25 .85', offset: .35 }, { scale: '.95 1.05', offset: .7 }, { scale: '1 1' }], { duration: 520, easing: 'ease-out' });
        setTimeout(function () { location.href = href; }, 480);
      });
    });
    var fab = document.getElementById('assistFab'), panel = document.getElementById('assistPanel');
    if (fab && panel) {
      var f = function () { if (panel.classList.contains('d-none')) fab.removeAttribute('data-open'); else fab.setAttribute('data-open', ''); };
      new MutationObserver(f).observe(panel, { attributes: true, attributeFilter: ['class'] });
    }
    var form = document.getElementById('assistForm');
    if (form) form.addEventListener('submit', function () {
      var plane = form.querySelector('.wg-send-plane');
      if (!plane || !plane.animate || !motionOk()) return;
      plane.animate([{ transform: 'none', opacity: 1 }, { transform: 'translate(-3px,3px) rotate(8deg)', opacity: 1, offset: .2 }, { transform: 'translate(40px,-28px) rotate(-14deg) scale(.5)', opacity: 0 }], { duration: 420, easing: 'cubic-bezier(.5,0,.75,0)' });
      setTimeout(function () { plane.animate([{ transform: 'translate(-40px,14px) rotate(10deg) scale(.6)', opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 420, easing: 'cubic-bezier(.2,.8,.3,1.15)' }); }, 460);
    });
  });
  document.addEventListener('DOMContentLoaded', function () {
    var en = document.documentElement.lang === 'en';
    var labels = en ? ['Too short', 'Weak', 'Fair', 'Good', 'Strong'] : ['قصيرة جدا', 'ضعيفة', 'متوسطة', 'جيدة', 'قوية'];
    var tones = ['#d9675c', '#d9675c', '#d8b25a', '#8fb56a', '#3dbd98'];
    document.querySelectorAll('form').forEach(function (f) {
      var pw = f.querySelector('input[type="password"][name="password"]');
      if (!pw || !f.querySelector('input[name="password_confirmation"]') || pw.dataset.meter) return;
      pw.dataset.meter = '1';
      var group = pw.closest('.input-group') || pw.parentNode;
      var eye = document.createElement('button');
      eye.type = 'button'; eye.className = 'wg-eye'; eye.setAttribute('aria-pressed', 'false'); eye.setAttribute('aria-label', en ? 'Show password' : 'إظهار كلمة المرور');
      eye.innerHTML = '<svg viewBox="0 0 20 20" aria-hidden="true"><path class="lid" d="M2 10s3-5.5 8-5.5S18 10 18 10s-3 5.5-8 5.5S2 10 2 10Z"/><circle class="lid" cx="10" cy="10" r="2.4"/><path class="slash" d="M3.5 3.5l13 13"/></svg>';
      group.appendChild(eye);
      var meter = document.createElement('div');
      meter.className = 'wg-meter'; meter.innerHTML = '<div class="wg-meter-bar"><i></i><i></i><i></i><i></i></div><p><span>' + (en ? 'Strength' : 'قوة كلمة المرور') + '</span><strong></strong></p>';
      group.insertAdjacentElement('afterend', meter);
      var segs = meter.querySelectorAll('i'), note = meter.querySelector('strong');
      var score = function (v) {
        if (v.length < 6) return 0;
        var n = 0;
        if (v.length >= 8) n++;
        if (/[a-z]/.test(v) && /[A-Z]/.test(v)) n++;
        if (/\d/.test(v)) n++;
        if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) n++;
        return Math.max(1, n);
      };
      var paint = function () {
        var v = pw.value, n = v ? score(v) : 0;
        meter.style.setProperty('--tone', v ? tones[n] : 'var(--muted)');
        segs.forEach(function (sg, i) { if (i < n) sg.setAttribute('data-on', ''); else sg.removeAttribute('data-on'); });
        note.textContent = v ? labels[n] : '';
      };
      pw.addEventListener('input', paint); paint();
      eye.addEventListener('click', function () {
        var show = pw.type === 'password';
        pw.type = show ? 'text' : 'password';
        eye.setAttribute('aria-pressed', String(show));
      });
    });
  });
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('input[data-odo]').forEach(function (inp) {
      var min = +inp.min || 0, max = +inp.max || 99;
      var box = document.createElement('div');
      box.className = 'wg-odo';
      box.innerHTML = '<button type="button" class="wg-odo-b" data-d="-1" aria-label="-"><svg viewBox="0 0 16 16"><path d="M3.5 8h9"/></svg></button><div class="wg-odo-reels" role="spinbutton" aria-valuemin="' + min + '" aria-valuemax="' + max + '"><span class="wg-odo-reel"><span class="wg-odo-strip"></span></span><span class="wg-odo-reel"><span class="wg-odo-strip"></span></span></div><button type="button" class="wg-odo-b" data-d="1" aria-label="+"><svg viewBox="0 0 16 16"><path d="M3.5 8h9M8 3.5v9"/></svg></button>';
      inp.style.display = 'none';
      inp.parentNode.insertBefore(box, inp);
      var strips = box.querySelectorAll('.wg-odo-strip');
      strips.forEach(function (st) { st.innerHTML = '0123456789'.split('').map(function (d) { return '<i>' + d + '</i>'; }).join(''); });
      var paint = function () {
        var v = Math.min(max, Math.max(min, parseInt(inp.value, 10) || min));
        inp.value = v;
        var digs = [Math.floor(v / 10) % 10, v % 10];
        strips.forEach(function (st, i) { st.style.transform = 'translateY(' + (-digs[i] * 10) + '%)'; });
        box.querySelector('.wg-odo-reels').setAttribute('aria-valuenow', v);
        box.classList.toggle('lead0', v < 10);
      };
      box.addEventListener('click', function (e) {
        var b = e.target.closest('.wg-odo-b'); if (!b) return;
        inp.value = (parseInt(inp.value, 10) || min) + (+b.dataset.d); paint();
      });
      box.querySelector('.wg-odo-reels').tabIndex = 0;
      box.querySelector('.wg-odo-reels').addEventListener('keydown', function (e) {
        if (e.key === 'ArrowUp' || e.key === 'ArrowRight') { inp.value = (+inp.value || min) + 1; paint(); e.preventDefault(); }
        if (e.key === 'ArrowDown' || e.key === 'ArrowLeft') { inp.value = (+inp.value || min) - 1; paint(); e.preventDefault(); }
      });
      paint();
    });
  });

  (function () {
    if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
    document.querySelectorAll('.wg-feature,.wg-card,.wg-kpi,.lm-card,.sf-card').forEach(function (c) {
      c.classList.add('wg-spot'); if (getComputedStyle(c).position === 'static') c.style.position = 'relative';
      c.addEventListener('pointermove', function (e) {
        var r = c.getBoundingClientRect();
        c.style.setProperty('--sx', (e.clientX - r.left) + 'px');
        c.style.setProperty('--sy', (e.clientY - r.top) + 'px');
      }, { passive: true });
    });
  })();
})();
