{{-- In-trip chat between passenger and captain. Include inside an active-ride card: @include('partials.ride-chat', ['ride' => $activeRide]) --}}
<div class="wg-chat" id="rideChat" data-list="{{ route('rides.messages', $ride) }}" data-send="{{ route('rides.messages.store', $ride) }}">
  <button type="button" class="wg-btn-soft w-100" id="chatToggle"><i class="fa-solid fa-comments"></i>{{ __('محادثة الرحلة') }}<span class="wg-chat-badge d-none" id="chatBadge">0</span></button>
  <div class="wg-chat-box d-none" id="chatBox">
    <div class="wg-chat-log" id="chatLog"></div>
    <form class="d-flex gap-2 mt-2" id="chatForm" autocomplete="off">
      <input class="form-control" id="chatInput" maxlength="500" placeholder="{{ __('اكتب رسالة...') }}">
      <button class="wg-btn-primary" type="submit"><i class="fa-solid fa-paper-plane"></i></button>
    </form>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const root = document.getElementById('rideChat'); if (!root) return;
  const log = document.getElementById('chatLog'), box = document.getElementById('chatBox'), badge = document.getElementById('chatBadge');
  let last = 0, unread = 0, open = false;
  const add = (m) => {
    const d = document.createElement('div'); d.className = 'wg-chat-msg ' + (m.mine ? 'mine' : 'theirs');
    d.innerHTML = '<span></span><small></small>'; d.firstChild.textContent = m.body; d.lastChild.textContent = m.at || '';
    log.appendChild(d); log.scrollTop = log.scrollHeight;
  };
  const pull = async () => {
    const r = await WG.api(root.dataset.list + '?after=' + last);
    if (!r.ok) return;
    (r.data.messages || []).forEach((m) => { last = Math.max(last, m.id); add(m); if (!m.mine && !open) { unread++; WG.sound.newRequest(); } });
    badge.textContent = unread; badge.classList.toggle('d-none', !unread);
  };
  document.getElementById('chatToggle').addEventListener('click', () => { open = !open; box.classList.toggle('d-none', !open); if (open) { unread = 0; badge.classList.add('d-none'); log.scrollTop = log.scrollHeight; } });
  document.getElementById('chatForm').addEventListener('submit', async (e) => {
    e.preventDefault(); const i = document.getElementById('chatInput'); const body = i.value.trim(); if (!body) return; i.value = '';
    const r = await WG.api(root.dataset.send, { method: 'POST', body: { body } });
    if (!r.ok) WG.toast(@json(__('تعذر إرسال الرسالة')), r.message, 'err'); else pull();
  });
  WG.poll(pull, 4000);
});
</script>
