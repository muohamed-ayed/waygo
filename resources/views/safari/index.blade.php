@extends('layouts.app')
@section('title', 'WAYGO | ' . __('رحلات السفاري'))
@section('content')
@php
  $en = app()->getLocale() === 'en';
  $L = fn ($a) => $a[$en ? 'en' : 'ar'];
  $areaAr = ['Farafra' => 'الفرافرة', 'Kharga' => 'الخارجة', 'Dakhla' => 'الداخلة', 'New Valley' => 'الوادي الجديد'];
  $statusAr = ['requested' => 'قيد المراجعة', 'confirmed' => 'مؤكد', 'declined' => 'مرفوض', 'cancelled' => 'ملغي', 'completed' => 'تم'];
  $statusCls = ['requested' => 'warn', 'confirmed' => 'ok', 'declined' => 'bad', 'cancelled' => 'mute', 'completed' => 'ok'];
@endphp
<style>
.sf-hero{padding:6px 0 18px}
.sf-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:18px}
.sf-card{border:1px solid var(--wg-line);border-radius:14px;overflow:hidden;background:var(--wg-card);display:flex;flex-direction:column}
.sf-img{height:170px;background-size:cover;background-position:center;position:relative}
.sf-img::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,transparent 45%,rgba(0,0,0,.55))}
.sf-area{position:absolute;z-index:1;inset-inline-start:12px;bottom:10px;color:#fff;font-size:12px;letter-spacing:.04em;font-weight:700}
.sf-body{padding:16px 18px 18px;display:flex;flex-direction:column;gap:10px;flex:1}
.sf-body h3{font-size:1.05rem;margin:0;font-weight:800}
.sf-meta{display:flex;flex-wrap:wrap;gap:6px 14px;font-size:12.5px;color:var(--muted)}
.sf-meta i{margin-inline-end:5px;opacity:.8}
.sf-price{font-weight:800;font-size:1.05rem}
.sf-price small{font-weight:600;color:var(--muted);font-size:11.5px}
.sf-badge{display:inline-block;padding:2px 10px;border-radius:6px;font-size:12px;font-weight:700;border:1px solid var(--wg-line)}
.sf-badge.ok{color:#2fbfa0;border-color:#2fbfa0}.sf-badge.warn{color:#d9a43a;border-color:#d9a43a}.sf-badge.bad{color:#e5675b;border-color:#e5675b}.sf-badge.mute{color:var(--muted)}
.sf-it{font-size:13px}.sf-it summary{cursor:pointer;font-weight:700}.sf-it ol{margin:8px 0;padding-inline-start:20px;line-height:1.8}.sf-unv{font-style:normal;font-size:11.5px;border:1px solid #d9a43a;color:#d9a43a;border-radius:6px;padding:1px 8px;margin-inline-start:8px}.sf-src{font-size:12px;opacity:.8;margin-inline-end:12px}
.sf-note{font-size:12.5px;color:var(--muted)}
</style>

<div class="sf-hero">
  <div class="wg-eyebrow">WAYGO / {{ __('رحلات السفاري') }}</div>
  <h1 class="wg-title h3 mb-1">{{ __('سفاري وجولات الوادي الجديد') }}</h1>
  <p class="wg-muted mb-0">{{ __('اختار الرحلة والتاريخ، وإحنا نراجع الحجز ونأكده معاك مع كابتن معتمد.') }}</p>
</div>

<div class="sf-grid mb-4">
@foreach($tours as $slug => $t)
  <article class="sf-card" id="tour-{{ $slug }}">
    <div class="sf-img" style="background-image:url('{{ asset($t['image']) }}')"><span class="sf-area">{{ $en ? $t['area'] : $areaAr[$t['area']] }}</span></div>
    <div class="sf-body">
      <h3>{{ $L($t['name']) }}</h3>
      <p class="mb-0 small wg-muted">{{ $L($t['text']) }}</p>
      <div class="sf-meta">
        <span><i class="fa-regular fa-clock"></i>{{ $t['hours'] }} {{ __('ساعات') }}</span>
        <span><i class="fa-regular fa-sun"></i>{{ $L($t['best']) }}</span>
        <span><i class="fa-solid fa-user-group"></i>{{ __('حتى') }} {{ $t['max_party'] }}</span>
      </div>
      @if(!empty($t['itinerary']))
      <details class="sf-it">
        <summary>{{ __('خط سير الرحلة') }}@if(!empty($t['unverified'])) <em class="sf-unv">{{ __('غير موثقة بعد') }}</em>@endif</summary>
        <ol>@foreach($t['itinerary'] as $stop)<li>{{ $L($stop) }}</li>@endforeach</ol>
        @foreach($t['sources'] ?? [] as $src)<a class="sf-src" href="{{ $src }}" target="_blank" rel="noopener">{{ __('المصدر') }}</a>@endforeach
      </details>
      @endif
      <div class="mt-auto d-flex align-items-end justify-content-between gap-2">
        <div class="sf-price">{{ number_format($t['per_vehicle_egp']) }} {{ __('ج.م') }}<br><small>{{ __('تقديري للعربية الواحدة') }}</small></div>
        @if($user->role === 'passenger')
          <button type="button" class="wg-btn-primary" data-pick="{{ $slug }}">{{ __('احجز') }}</button>
        @endif
      </div>
    </div>
  </article>
@endforeach
</div>

@if($user->role === 'passenger')
<section class="wg-card p-4 mb-4" id="sfForm">
  <h2 class="h5 mb-3">{{ __('طلب حجز') }}</h2>
  @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  <form method="POST" action="{{ route('safari.store') }}" class="row g-3">
    @csrf
    <div class="col-md-6"><label class="form-label">{{ __('الرحلة') }}</label>
      <select name="tour_slug" id="sfTour" class="form-select" required>
        @foreach($tours as $slug => $t)<option value="{{ $slug }}" @selected(old('tour_slug') === $slug)>{{ $L($t['name']) }}</option>@endforeach
      </select></div>
    <div class="col-md-3"><label class="form-label">{{ __('التاريخ') }}</label><input type="date" name="trip_date" class="form-control" min="{{ now()->addDay()->toDateString() }}" value="{{ old('trip_date') }}" required></div>
    <div class="col-md-3"><label class="form-label">{{ __('عدد الأشخاص') }}</label><input type="number" data-odo name="party_size" class="form-control" min="1" max="12" value="{{ old('party_size', 2) }}" required></div>
    <div class="col-md-6"><label class="form-label">{{ __('مكان الاستلام') }}</label><input type="text" name="pickup" class="form-control" maxlength="160" value="{{ old('pickup') }}" required></div>
    <div class="col-md-6"><label class="form-label">{{ __('رقم الموبايل') }}</label><input type="tel" name="phone" class="form-control" maxlength="11" value="{{ old('phone', $user->phone) }}" required></div>
    <div class="col-12"><label class="form-label">{{ __('ملاحظات (اختياري)') }}</label><input type="text" name="notes" class="form-control" maxlength="400" value="{{ old('notes') }}"></div>
    <div class="col-12 d-flex flex-wrap align-items-center gap-3">
      <button class="wg-btn-primary" type="submit">{{ __('أرسل الطلب') }}</button>
      <span class="sf-est" id="sfEst" aria-live="polite"></span>
      <span class="sf-note">{{ __('السعر تقديري ويتأكد قبل الرحلة. مفيش دفع دلوقتي.') }}</span>
    </div>
  </form>
</section>
@endif

<section class="wg-card p-4">
  <h2 class="h5 mb-3">{{ $user->role === 'admin' ? __('كل حجوزات السفاري') : ($user->role === 'driver' ? __('رحلاتك المعيّنة') : __('حجوزاتك')) }}</h2>
  @if($bookings->isEmpty())
    <p class="wg-muted mb-0">{{ __('مفيش حجوزات لسه.') }}</p>
  @else
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>#</th><th>{{ __('الرحلة') }}</th><th>{{ __('التاريخ') }}</th><th>{{ __('الأشخاص') }}</th>
      @if($user->role !== 'passenger')<th>{{ __('العميل') }}</th>@endif<th>{{ __('مكان الاستلام') }}</th>
      <th>{{ __('السعر') }}</th><th>{{ __('الحالة') }}</th><th></th></tr></thead>
    <tbody>
    @foreach($bookings as $b)
      @php $t = $b->tour(); @endphp
      <tr>
        <td>{{ $b->id }}</td>
        <td>{{ $t ? $L($t['name']) : $b->tour_slug }}@if($b->is_demo) <span class="sf-badge mute">{{ __('تجريبي') }}</span>@endif
            @if($b->driver && $user->role !== 'driver')<div class="sf-note">{{ __('الكابتن') }}: {{ $b->driver->name }}</div>@endif
            @if($b->admin_note)<div class="sf-note">{{ $b->admin_note }}</div>@endif</td>
        <td>{{ $b->trip_date->format('Y-m-d') }}</td>
        <td>{{ $b->party_size }}</td>
        @if($user->role !== 'passenger')<td>{{ $b->user->name }}@if($user->role === 'admin')<div class="sf-note">{{ $b->phone }}</div>@endif</td>@endif
        <td>{{ $b->pickup }}</td>
        <td>{{ number_format($b->estimate_egp) }} {{ __('ج.م') }}</td>
        <td><span class="sf-badge {{ $statusCls[$b->status] ?? 'mute' }}">{{ __($statusAr[$b->status] ?? $b->status) }}</span></td>
        <td style="min-width:260px">
          @if($user->role === 'passenger' && in_array($b->status, ['requested','confirmed']))
            <form method="POST" action="{{ route('safari.update', $b) }}" data-confirm="{{ __('تلغي حجز السفاري ده؟') }}">@csrf @method('PATCH')<input type="hidden" name="status" value="cancelled"><button class="wg-btn-ghost btn-sm" type="submit">{{ __('إلغاء الحجز') }}</button></form>
          @elseif($user->role === 'admin')
            <form method="POST" action="{{ route('safari.update', $b) }}" class="d-grid gap-1">@csrf @method('PATCH')
              <div class="d-flex gap-1">
                <select name="status" class="form-select form-select-sm">
                  @foreach(['confirmed','declined','completed','cancelled'] as $s)<option value="{{ $s }}" @selected($b->status === $s)>{{ __($statusAr[$s]) }}</option>@endforeach
                </select>
                <select name="driver_id" class="form-select form-select-sm"><option value="">{{ __('بدون كابتن') }}</option>
                  @foreach($captains as $c)<option value="{{ $c->id }}" @selected($b->driver_id === $c->id)>{{ $c->name }}</option>@endforeach
                </select>
              </div>
              <div class="d-flex gap-1"><input type="number" name="estimate_egp" class="form-control form-control-sm" value="{{ $b->estimate_egp }}" min="0"><input type="text" name="admin_note" class="form-control form-control-sm" placeholder="{{ __('ملاحظة') }}" maxlength="300"><button class="wg-btn-soft btn-sm" type="submit">{{ __('حفظ') }}</button></div>
            </form>
          @endif
        </td>
      </tr>
    @endforeach
    </tbody></table></div>
  @endif
</section>
<script>
document.querySelectorAll('[data-pick]').forEach(function (b) {
  b.addEventListener('click', function () {
    var s = document.getElementById('sfTour'); if (s) s.value = b.dataset.pick;
    var f = document.getElementById('sfForm'); if (f) f.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
});
</script>
@endsection
@if($user->role === 'passenger')
@section('scripts')
<script>
(function () {
  var tours = @json(collect($tours)->map(fn ($t) => ['p' => $t['per_vehicle_egp'], 'm' => $t['max_party']]));
  var sel = document.getElementById('sfTour'), party = document.querySelector('input[name="party_size"]'), out = document.getElementById('sfEst');
  var tpl = @json(__('تقدير مبدئي: :n عربية، :p ج.م'));
  var upd = function () {
    var t = tours[sel.value], n = parseInt(party.value, 10) || 1;
    if (!t) { out.textContent = ''; return; }
    var v = Math.ceil(n / t.m);
    out.textContent = tpl.replace(':n', v).replace(':p', (v * t.p).toLocaleString());
  };
  sel.addEventListener('change', upd); party.addEventListener('input', upd);
  document.querySelectorAll('.wg-odo-b').forEach(function (b) { b.addEventListener('click', function () { setTimeout(upd, 0); }); });
  upd();
})();
</script>
@endsection
@endif
