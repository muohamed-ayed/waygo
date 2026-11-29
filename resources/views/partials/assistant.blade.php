{{-- Floating chat assistant (passenger and captain pages). --}}
<button type="button" class="wg-assist-fab" id="assistFab" aria-label="{{ __('مساعد WAYGO') }}"><svg class="wg-fab-ic wg-fab-chat" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5.5h14a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-6.5L8 21v-3.5H5a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2Z"/><path d="M8 10.5h8M8 13.5h5"/></svg><svg class="wg-fab-ic wg-fab-x" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
<div class="wg-assist d-none" id="assistPanel" role="dialog" aria-label="WAYGO assistant">
  <div class="wg-assist-head"><div><span class="wg-assist-av"><i class="fa-solid fa-wand-magic-sparkles"></i></span><div><b>مساعد WAYGO</b><small class="d-block wg-muted"><span class="wg-live"></span> يعرف الوادي الجديد · عربي وإنجليزي</small></div></div><button type="button" class="btn-close" id="assistClose" aria-label="Close"></button></div>
  <div class="wg-assist-log" id="assistLog"></div>
  <div class="wg-assist-chips" id="assistChips">
    @if(auth()->user()->role === 'driver')
      <button type="button">كيف أرفع أرباحي؟</button><button type="button">أقرب محطة وقود</button><button type="button">أقرب صيدلية</button><button type="button">أرقام الطوارئ</button>
    @else
      <button type="button">أقرب صيدلية</button><button type="button">أقرب مطعم</button><button type="button">أشهر الأماكن في الخارجة</button><button type="button">إزاي أشارك رحلتي؟</button>
    @endif
  </div>
  <form class="wg-assist-form" id="assistForm" autocomplete="off">
    <input id="assistInput" class="form-control" maxlength="600" placeholder="اكتب سؤالك...">
    <button class="wg-send" type="submit" aria-label="Send"><span class="wg-send-plane" aria-hidden="true"><svg viewBox="0 0 20 20"><path d="M17.5 2.5 9 11M17.5 2.5l-5 15-3.5-6.5L2.5 7.5l15-5Z"/></svg></span></button>
  </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const fab = document.getElementById('assistFab'), panel = document.getElementById('assistPanel'), log = document.getElementById('assistLog'), input = document.getElementById('assistInput');
  const history = [], isDriver = @json(auth()->user()->role === 'driver');
  const scroll = () => { log.scrollTop = log.scrollHeight; };
  const fmt = (el, t) => { t.replace(/^\s*[-*] /gm, '• ').split(/\*\*(.+?)\*\*/g).forEach((part, i) => { if (!part) return; if (i % 2) { const b = document.createElement('strong'); b.textContent = part; el.appendChild(b); } else { el.appendChild(document.createTextNode(part.replace(/\*\*/g, ''))); } }); };
  const bubble = (text, who) => { const d = document.createElement('div'); d.className = 'wg-assist-msg ' + who; fmt(d, String(text)); log.appendChild(d); scroll(); return d; };
  const typing = () => { const d = document.createElement('div'); d.className = 'wg-assist-msg bot wait'; d.innerHTML = '<span class="wg-typing"><i></i><i></i><i></i></span>'; log.appendChild(d); scroll(); return d; };
  const cards = (places) => {
    const box = document.createElement('div'); box.className = 'wg-assist-places';
    places.forEach((p) => {
      const dist = p.distance_m < 1000 ? p.distance_m + ' ' + WG.tr('م') : (p.distance_m / 1000).toFixed(1) + ' ' + WG.tr('كم');
      const a = document.createElement(isDriver ? 'a' : 'a'); a.className = 'wg-assist-place';
      const destUrl = @json(route('rides.index')) + '?dest=' + encodeURIComponent(p.lat + ',' + p.lng + ',' + p.name);
      a.href = isDriver ? 'https://www.google.com/maps/search/?api=1&query=' + p.lat + ',' + p.lng : destUrl;
      if (isDriver) { a.target = '_blank'; a.rel = 'noopener'; }
      a.innerHTML = '<span class="ic"><i class="fa-solid fa-location-dot"></i></span><span class="tx"><b></b><small></small></span><span class="go"><i class="fa-solid ' + (isDriver ? 'fa-up-right-from-square' : 'fa-route') + '"></i></span>';
      a.querySelector('b').textContent = p.name;
      a.querySelector('small').textContent = dist + (p.open === true ? ' · ' + WG.tr('مفتوح الآن') : p.open === false ? ' · ' + WG.tr('مغلق الآن') : '') + (p.rating ? ' · ★ ' + p.rating + (p.reviews ? ' (' + p.reviews + ')' : '') : '');
      box.appendChild(a);
    });
    log.appendChild(box); scroll();
  };
  const ask = async (text) => {
    text = (text || '').trim(); if (!text) return;
    bubble(text, 'me'); input.value = '';
    const wait = typing();
    const body = { message: text, history: history.slice(-6) };
    if (window.WG_HERE) { body.lat = window.WG_HERE.lat; body.lng = window.WG_HERE.lng; }
    const r = await WG.api(@json(route('assistant.ask')), { method: 'POST', body });
    wait.remove();
    if (!r.ok) { bubble(WG.tr('تعذر الوصول للمساعد الآن، حاول مرة أخرى.'), 'bot'); return; }
    const reply = (r.data.places && r.data.places.length) ? r.data.reply.split('\n')[0] : r.data.reply;
    bubble(reply, 'bot');
    if (r.data.places && r.data.places.length) cards(r.data.places);
    history.push({ role: 'user', text }, { role: 'assistant', text: r.data.reply });
  };
  fab.addEventListener('click', () => { panel.classList.toggle('d-none'); if (!panel.classList.contains('d-none')) { if (!log.children.length) bubble(@json(app()->getLocale() === 'en' ? 'Hi! Ask me about New Valley, places near you, fares or safety.' : 'أهلاً بيك! اسألني عن الوادي الجديد، أقرب صيدلية أو مطعم، الأجرة، أو أي حاجة في رحلتك.'), 'bot'); input.focus(); } });
  document.getElementById('assistClose').addEventListener('click', () => panel.classList.add('d-none'));
  document.getElementById('assistForm').addEventListener('submit', (e) => { e.preventDefault(); ask(input.value); });
  document.getElementById('assistChips').addEventListener('click', (e) => { const b = e.target.closest('button'); if (b) ask(b.textContent); });
});
</script>
