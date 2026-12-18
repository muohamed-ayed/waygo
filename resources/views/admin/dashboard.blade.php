{{-- The admin home: the day's numbers and the operations queue. --}}
@extends('layouts.app')

@section('title', 'WAYGO | ' . __('مركز عمليات المنصة'))

@php
    $short = ['searching' => 'وارد', 'en_route' => 'الكابتن في الطريق', 'arrived' => 'وصل للراكب', 'on_trip' => 'الرحلة جارية', 'completed' => 'مكتملة', 'cancelled' => 'ملغاة'];
    $zonesJs = $zones->map(fn ($z) => [
        'slug' => $z->slug,
        'name' => $z->name_ar,
        'zoom' => (int) $z->default_zoom,
        'bounds' => array_map(fn ($p) => array_map('floatval', $p), $z->bounds),
        'geojson' => $z->geojson,
    ])->values();
    $filtersActive = collect($filters)->filter()->isNotEmpty() || request()->has('page');
    $allCount = collect($statusCounts)->sum();
    $q = fn (array $extra = []) => route('rides.index', array_filter(array_merge($filters, $extra), fn ($v) => $v !== null && $v !== ''));
@endphp

@section('content')
<div class="wg-page-head">
  <div>
    <h1 class="wg-title">{{ __('مركز عمليات المنصة') }}</h1>
    <p class="wg-sub mb-0">نظرة مباشرة على الكباتن والطلبات والإيراد.</p>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <span class="wg-pill" data-s="online" id="liveBadge">{{ __('مباشر') }}</span>
    <span class="wg-sub" id="opsLastUpdate">{{ __('جارٍ التحميل…') }}</span>
    <button class="wg-btn-soft" type="button" id="refreshNow" title="تحديث الآن"><i class="fa-solid fa-rotate"></i></button>
  </div>
</div>

{{-- One switch, no lecture: demo on shows a full platform, demo off shows the real one. --}}
<div class="d-flex align-items-center justify-content-between gap-2 mb-3 wg-inset p-2">
  <b class="small">{{ __('وضع العرض التجريبي') }}</b>
  <form method="POST" action="{{ route('admin.demo.toggle') }}" class="m-0"
        data-confirm="ده هيمسح كل حسابات ورحلات الديمو ويعيد زرعها. متأكد؟" data-confirm-danger="1">@csrf
    <button type="submit" class="wg-demo-switch {{ $demoMode ? 'is-on' : '' }}" role="switch" aria-checked="{{ $demoMode ? 'true' : 'false' }}" title="{{ __('تشغيل أو إيقاف وضع العرض التجريبي') }}">
      <span class="track"><span class="knob"></span></span>
      <span class="txt"><b>{{ $demoMode ? __('شغّال') : __('متوقف') }}</b></span>
    </button>
  </form>
</div>

{{-- KPIs --}}
<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl-2"><div class="wg-kpi" data-tone="info"><div class="top"><span class="label">{{ __('كباتن متصلون الآن') }}</span><span class="chip"><i class="fa-solid fa-car-side"></i></span></div><div class="value" data-kpi="online">{{ \App\Support\Digits::ar($stats['online']) }}</div><div class="hint" data-kpi-hint="captains">{{ __('من') }} {{ \App\Support\Arabic::count((int) $stats['approved'], 'كابتن معتمد', 'كابتنين معتمدين', 'كباتن معتمدين', 'كابتن معتمد', ['approved captain', 'approved captains']) }}</div></div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="wg-kpi" data-tone="warning"><div class="top"><span class="label">{{ __('طلبات واردة') }}</span><span class="chip"><i class="fa-solid fa-inbox"></i></span></div><div class="value" data-kpi="pending_rides">{{ \App\Support\Digits::ar($stats['pending_rides']) }}</div><div class="hint">{{ __('بانتظار كابتن') }}</div></div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="wg-kpi"><div class="top"><span class="label">{{ __('رحلات جارية') }}</span><span class="chip"><i class="fa-solid fa-route"></i></span></div><div class="value" data-kpi="accepted_rides">{{ \App\Support\Digits::ar($stats['accepted_rides']) }}</div><div class="hint"><span data-kpi="completed_today">{{ \App\Support\Digits::ar($stats['completed_today']) }}</span> {{ __('مكتملة اليوم') }}</div></div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="wg-kpi" data-tone="accent"><div class="top"><span class="label">{{ __('بانتظار التحقق') }}</span><span class="chip"><i class="fa-solid fa-file-circle-check"></i></span></div><div class="value" data-kpi="pending_verification">{{ \App\Support\Digits::ar($stats['pending_verification']) }}</div><div class="hint">{{ __('طلبات كباتن جديدة') }}</div></div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="wg-kpi" data-tone="success"><div class="top"><span class="label">{{ __('إيراد المنصة') }}</span><span class="chip"><i class="fa-solid fa-coins"></i></span></div><div class="value"><span data-kpi="platform_revenue" data-money="1">{{ \App\Support\Digits::ar(number_format($stats['platform_revenue'], 2)) }}</span><small><bdi>{{ __('ج.م') }}</bdi></small></div><div class="hint">{{ __('من') }} <span data-kpi="completed_rides">{{ \App\Support\Digits::ar($stats['completed_rides']) }}</span> {{ __('رحلة مكتملة') }}</div></div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="wg-kpi"><div class="top"><span class="label">{{ __('المستخدمون') }}</span><span class="chip"><i class="fa-solid fa-users"></i></span></div><div class="value" data-kpi="passengers">{{ \App\Support\Digits::ar($stats['passengers']) }}</div><div class="hint"><span data-kpi="captains">{{ \App\Support\Digits::ar($stats['captains']) }}</span> {{ __('كابتن مسجل') }}</div></div></div>
</div>

{{-- Intercity: the owner's numbers per city and per line --}}
@php $ic = $intercity ?? null; @endphp
@if($ic)
<div class="wg-card p-3 p-md-4 mb-4">
  <div class="wg-section-head mb-3">
    <h2 class="wg-title h5">{{ __('المواصلات بين المراكز والقرى') }}</h2>
    <a class="wg-btn-ghost btn-sm" href="{{ route('admin.intercity.numbers') }}">{{ __('كل الأرقام') }}</a>
  </div>

  <div class="row g-2 mb-3">
    <div class="col-6 col-md-3"><div class="wg-kpi" data-tone="info"><div class="top"><span class="label">{{ __('حجوزات النهاردة') }}</span><span class="chip"><i class="fa-solid fa-inbox"></i></span></div><div class="value">{{ \App\Support\Digits::ar((string) $ic['today_bookings']) }}</div><div class="hint">{{ __('منها') }} {{ \App\Support\Digits::ar((string) $ic['today_sold']) }} {{ __('مقعد مؤكد') }}</div></div></div>
    <div class="col-6 col-md-3"><div class="wg-kpi" data-tone="success"><div class="top"><span class="label">{{ __('محصّل آخر 30 يوم') }}</span><span class="chip"><i class="fa-solid fa-coins"></i></span></div><div class="value">{{ \App\Support\Digits::ar(number_format((float) $ic['paid'], 2)) }}<small><bdi>{{ __('ج.م') }}</bdi></small></div><div class="hint">{{ __('عربون ومقدمات الحجز') }}</div></div></div>
    <div class="col-6 col-md-3"><div class="wg-kpi" data-tone="warning"><div class="top"><span class="label">{{ __('اترد للركاب') }}</span><span class="chip"><i class="fa-solid fa-rotate-left"></i></span></div><div class="value">{{ \App\Support\Digits::ar(number_format((float) $ic['refunded'], 2)) }}<small><bdi>{{ __('ج.م') }}</bdi></small></div><div class="hint">{{ __('إلغاء من الكابتن أو المنصة') }}</div></div></div>
    <div class="col-6 col-md-3"><div class="wg-kpi" data-tone="accent"><div class="top"><span class="label">{{ __('محصّل النهاردة') }}</span><span class="chip"><i class="fa-solid fa-wallet"></i></span></div><div class="value">{{ \App\Support\Digits::ar(number_format((float) $ic['today_paid'], 2)) }}<small><bdi>{{ __('ج.م') }}</bdi></small></div><div class="hint">{{ __('من حجوزات النهاردة') }}</div></div></div>
  </div>

  <a class="wg-pricing-card mb-3" href="#pricingTab" role="button" id="pricingCard">
    <span class="ico"><i class="fa-solid fa-tag"></i></span>
    <span class="copy">
      <b>{{ __('التسعير والعمولة') }}</b>
      <small>
        @foreach(config('waygo.ride_types') as $wgKey => $wgType)
          @php $wgCard = $settings->card($wgKey) @endphp
          <span class="nb">{{ __($wgType['label']) }} {{ \App\Support\Digits::ar(number_format((float) $wgCard['opening'], 2)) }} + {{ \App\Support\Digits::ar(number_format((float) $wgCard['per_km'], 2)) }}{{ __('/كم') }} · {{ __('أقل') }} {{ \App\Support\Digits::ar(number_format((float) $wgCard['minimum'], 2)) }} <bdi>{{ __('ج.م') }}</bdi></span> ·
        @endforeach
        <span class="nb">{{ __('عمولة المنصة') }} {{ \App\Support\Digits::ar(number_format((float) $settings->commission_rate, 1)) }}%</span> ·
        <span class="nb">{{ __('عربون المواصلات') }} {{ \App\Support\Digits::ar((string) (int) $settings->intercity_deposit_pct) }}%</span>
      </small>
    </span>
    <span class="go"><i class="fa-solid fa-arrow-left"></i></span>
  </a>

  <div class="row g-3">
    <div class="col-lg-5">
      <div class="wg-section-head mb-2"><h2 class="wg-title h6">{{ __('بالمدينة') }}</h2><span class="wg-sub">{{ __('إشغال المقاعد ونسبة الإلغاء') }}</span></div>
      <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>{{ __('المدينة') }}</th><th>{{ __('مقاعد') }}</th><th>{{ __('إشغال') }}</th><th>{{ __('إلغاء') }}</th></tr></thead>
        <tbody>
        @forelse($ic['cities'] as $row)
          <tr>
            <td><b>{{ \App\Support\Cities::label($row['city']) ?: $row['city'] }}</b></td>
            <td>{{ \App\Support\Digits::ar((string) $row['sold']) }}</td>
            <td><div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1" style="height:6px;min-width:44px"><div class="progress-bar bg-success" style="width:{{ min(100, $row['occupancy']) }}%"></div></div><small>{{ \App\Support\Digits::ar((string) $row['occupancy']) }}%</small></div></td>
            <td><small class="wg-muted">{{ \App\Support\Digits::ar((string) $row['cancel_rate']) }}%</small></td>
          </tr>
        @empty
          <tr><td colspan="4" class="wg-muted small">{{ __('مفيش حجوزات بين المراكز في آخر 30 يوم.') }}</td></tr>
        @endforelse
        </tbody>
      </table></div>
    </div>
    <div class="col-lg-7">
      <div class="wg-section-head mb-2"><h2 class="wg-title h6">{{ __('أعلى الخطوط') }}</h2><span class="wg-sub">{{ __('بعدد المقاعد المتباعة') }}</span></div>
      <div class="wg-list">
        @forelse($ic['lines'] as $line)
          <div class="d-flex align-items-center justify-content-between gap-2 py-2 border-bottom" style="border-color:rgba(255,255,255,.06)!important">
            <div class="flex-grow-1" style="min-width:0">
              <div class="small fw-bold text-truncate">{{ $line['from_ar'] }} <span class="wg-muted">←</span> {{ $line['to_ar'] }}</div>
              <div class="small wg-muted d-flex align-items-center gap-2 mt-1">
                <span>{{ \App\Support\Digits::ar((string) $line['sold']) }} {{ __('مقعد') }}</span>
                <span class="flex-grow-1 progress" style="height:6px;max-width:120px"><span class="progress-bar" style="display:block;width:{{ min(100, $line['occupancy']) }}%"></span></span>
                <span>{{ \App\Support\Digits::ar((string) $line['occupancy']) }}%</span>
              </div>
            </div>
            <div class="text-end small fw-bold text-nowrap">{{ \App\Support\Digits::ar(number_format((float) $line['paid'], 2)) }}<span class="wg-muted"> <bdi>{{ __('ج.م') }}</bdi></span></div>
          </div>
        @empty
          <div class="wg-muted small py-2">{{ __('مفيش خطوط عليها حجوزات في آخر 30 يوم.') }}</div>
        @endforelse
      </div>
    </div>
  </div>
</div>
@endif

{{-- Map + side panels --}}
<div class="row g-4 mb-4">
  <div class="col-xl-9">
    <div class="wg-card wg-map-card">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3" style="border-bottom:1px solid var(--line)">
        <h2 class="wg-title h5">{{ __('خريطة الأسطول') }}</h2>
        <div class="d-flex flex-wrap gap-2 align-items-center">
          <div class="wg-seg" id="zoneSelector" role="group" aria-label="اختيار المنطقة">
            <a href="#" class="active" data-zone="all">{{ __('كل المناطق') }}<span class="n" data-zone-count="all">0</span></a>
            @foreach($zones as $zone)
              <a href="#" data-zone="{{ $zone->slug }}">{{ $zone->name_ar }} <span class="n" data-zone-count="{{ $zone->slug }}">0</span></a>
            @endforeach
          </div>
        </div>
      </div>
      <div style="position:relative">
        <div id="adminFleetMap" data-map="google" class="wg-map" style="height:56vh;min-height:500px"></div>
        <div class="wg-map-overlay" style="top:12px;inset-inline-start:12px"><span class="wg-map-chip" id="mapStatus"><span class="wg-spin"></span>{{ __('جارٍ تحميل الأسطول…') }}</span></div>
      </div>
      <div class="wg-legend">
        <span><i style="background:#111827;border:2px solid #fff;box-shadow:0 0 0 1px #4f8cff;border-radius:3px"></i>{{ __('كابتن متصل') }}</span>
        <span><i style="background:#22c55e"></i>{{ __('راكب ينتظر') }}</span>
        <span><i style="background:#f5b942"></i>{{ __('في رحلة') }}</span>
        <span><i style="background:#6b7688"></i>غير متصل (آخر موقع)</span>
        <span><i style="background:rgba(79,140,255,.3);border:1px solid #4f8cff;border-radius:3px"></i>حدود المنطقة التشغيلية (تقريبية)</span>
        <span><i style="background:#fbbf24;width:8px;height:8px"></i>{{ __('مدن وقرى') }}</span>
      </div>
    </div>
  </div>

  <div class="col-xl-3 d-flex flex-column gap-4">
    <div class="wg-card p-3">
      <div class="wg-section-head mb-2"><h2 class="wg-title h6">{{ __('الأسطول') }}</h2><span class="wg-sub" id="fleetCount">—</span></div>
      <div class="wg-list" id="fleetList" style="max-height:230px"><div class="wg-skel" style="height:44px"></div><div class="wg-skel" style="height:44px"></div></div>
    </div>
    <div class="wg-card p-3">
      <div class="wg-section-head mb-2"><h2 class="wg-title h6">{{ __('طلبات واردة الآن') }}</h2><span class="wg-pill" data-s="pending" id="incomingCount">0</span></div>
      <div class="wg-list" id="incomingList" style="max-height:200px"><div class="wg-skel" style="height:44px"></div></div>
    </div>
    <div class="wg-card p-3">
      <h2 class="wg-title h6 mb-2">{{ __('توزيع الإيراد') }}</h2>
      <div class="d-flex justify-content-between small fw-bold"><span>{{ __('حصة المنصة') }}</span><span class="text-success">{{ \App\Support\Digits::ar(number_format($settings->commission_rate, 1)) }}%</span></div>
      <div class="progress my-2" style="height:8px"><div class="progress-bar bg-success" style="width:{{ $settings->commission_rate }}%"></div></div>
      <div class="d-flex justify-content-between small fw-bold"><span>{{ __('حصة الكابتن') }}</span><span>{{ \App\Support\Digits::ar(number_format(100 - $settings->commission_rate, 1)) }}%</span></div>
      <div class="small mt-3 d-grid gap-1">
        <div class="d-flex justify-content-between"><span class="wg-muted">{{ __('إجمالي قيمة الرحلات') }}</span><b><span data-kpi="gross" data-money="1">{{ \App\Support\Digits::ar(number_format($stats['gross'], 2)) }}</span><bdi>{{ __('ج.م') }}</bdi></b></div>
        <div class="d-flex justify-content-between"><span class="wg-muted">{{ __('مستحقات الكباتن') }}</span><b><span data-kpi="driver_payouts" data-money="1">{{ \App\Support\Digits::ar(number_format($stats['driver_payouts'], 2)) }}</span><bdi>{{ __('ج.م') }}</bdi></b></div>
      </div>
      <div class="small wg-muted mt-2">{{ __('الدفع كاش حالياً؛ العمولة تُسجَّل كمستحق على الكابتن.') }}</div>
    </div>
    <div class="wg-card p-3">
      <div class="wg-section-head mb-2"><h2 class="wg-title h6">{{ __('حركة الأموال') }}</h2><span class="wg-sub">{{ __('آخر الرحلات المكتملة') }}</span></div>
      <div class="wg-list" id="moneyList" style="max-height:260px"><div class="wg-skel" style="height:44px"></div></div>
    </div>
  </div>
</div>

{{-- Operations tabs --}}
<div class="wg-card p-4">
  <div class="wg-tabs" role="tablist">
    <button class="active" data-bs-toggle="tab" data-bs-target="#ridesTab" type="button">{{ __('الرحلات') }}<span class="wg-muted">({{ \App\Support\Digits::ar((string) $rides->total()) }})</span></button>
    <button data-bs-toggle="tab" data-bs-target="#driversTab" type="button">الكباتن ({{ \App\Support\Digits::ar((string) $drivers->count()) }})</button>
    <button data-bs-toggle="tab" data-bs-target="#passengersTab" type="button">الركاب ({{ \App\Support\Digits::ar((string) $passengers->count()) }})</button>
    <button data-bs-toggle="tab" data-bs-target="#pricingTab" type="button">{{ __('التسعير والعمولة') }}</button>
    <button data-bs-toggle="tab" data-bs-target="#promosTab" type="button">{{ __('أكواد الخصم') }}</button>
    <button data-bs-toggle="tab" data-bs-target="#zonesTab" type="button">{{ __('المناطق') }}</button>
  </div>

  <div class="tab-content">
    {{-- Rides --}}
    <div class="tab-pane fade show active" id="ridesTab">
      <div class="wg-seg mb-3">
        <a href="{{ $q(['status' => null, 'page' => null]) }}" class="{{ empty($filters['status']) ? 'active' : '' }}">{{ __('الكل') }}<span class="n">{{ \App\Support\Digits::ar((string) $allCount) }}</span></a>
        @foreach(\App\Models\Ride::STATUS_LABELS as $key => $label)
          <a href="{{ $q(['status' => $key, 'page' => null]) }}" class="{{ ($filters['status'] ?? null) === $key ? 'active' : '' }}">{{ $label }} <span class="n">{{ \App\Support\Digits::ar((string) ($statusCounts[$key] ?? 0)) }}</span></a>
        @endforeach
      </div>
      <form method="GET" action="{{ route('rides.index') }}" class="wg-filters">
        @if(!empty($filters['status']))<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <div style="min-width:170px"><label class="form-label mb-1" for="fCity">{{ __('المركز') }}</label>
          <select id="fCity" name="city" class="form-select">
            <option value="">{{ __('كل المراكز') }}</option>
            @foreach(\App\Support\Cities::LABELS as $key => $label)<option value="{{ $key }}" @selected(($filters['city'] ?? null) === $key)>{{ $label }}</option>@endforeach
          </select></div>
        <div class="grow"><label class="form-label mb-1" for="fQ">{{ __('بحث') }}</label><input id="fQ" name="q" class="form-control" value="{{ $filters['q'] ?? '' }}" placeholder="رقم الرحلة، اسم الراكب أو الكابتن، أو اسم المكان"></div>
        <div class="d-flex gap-2"><button class="wg-btn-primary" type="submit"><i class="fa-solid fa-filter"></i>{{ __('تصفية') }}</button>
          @if($filtersActive)<a class="wg-btn-ghost" href="{{ route('rides.index') }}">{{ __('مسح') }}</a>@endif</div>
      </form>

      <div class="wg-table-wrap">
        <div class="table-responsive">
          <div class="table-scroll"><table class="table table-hover align-middle wg-stack-table">
            <thead><tr><th>{{ __('الرحلة') }}</th><th>{{ __('الراكب / الكابتن') }}</th><th>{{ __('المسار') }}</th><th>{{ __('المسافة') }}</th><th>{{ __('الأجرة') }}</th><th>{{ __('عمولة') }}</th><th>{{ __('الحالة') }}</th><th></th></tr></thead>
            <tbody>
              @forelse($rides as $ride)
              <tr>
                <td data-label="{{ __('الرحلة') }}"><strong><bdi>#WG-{{ $ride->id }}</bdi></strong><small class="d-block wg-muted">{{ $ride->city_label }} · {{ \App\Support\Digits::ago($ride->created_at) }}</small></td>
                <td data-label="{{ __('الراكب / الكابتن') }}"><b>{{ $ride->user->name ?? '—' }}</b><small class="d-block wg-muted">{{ $ride->driver->name ?? 'لم يُسند بعد' }}</small></td>
                <td class="wg-stack-wide" data-label="{{ __('المسار') }}" style="max-width:260px"><span class="d-block text-truncate">{{ $ride->pickup_point }}</span><small class="d-block wg-muted text-truncate">إلى {{ $ride->dropoff_point }}</small></td>
                <td data-label="{{ __('المسافة') }}">{{ \App\Support\Digits::ar(number_format($ride->distance_km, 1)) }} كم @if($ride->route_provider === 'estimate')<i class="fa-solid fa-circle-info wg-muted" title="مسافة تقريبية: تعذّر حساب المسار الطريقي وقت الطلب"></i>@endif</td>
                <td data-label="{{ __('الأجرة') }}">{{ \App\Support\Digits::ar(number_format($ride->fare_egp, 2)) }}</td>
                <td class="text-success" data-label="{{ __('عمولة') }}">{{ \App\Support\Digits::ar(number_format($ride->platform_fee_egp ?? 0, 2)) }}</td>
                <td data-label="{{ __('الحالة') }}"><span class="wg-pill" data-s="{{ $ride->stage }}">{{ $short[$ride->stage] ?? $ride->status }}</span></td>
                <td class="wg-stack-wide">
                  @if(in_array($ride->status, ['pending', 'accepted']))
                    <form action="{{ route('rides.status', $ride) }}" method="POST" data-confirm="إلغاء الرحلة <bdi>#WG-{{ $ride->id }}</bdi>؟ سيتم إخطار الراكب والكابتن." data-confirm-danger="1" data-confirm-ok="إلغاء الرحلة">@csrf @method('PATCH')<input type="hidden" name="status" value="cancelled"><button class="wg-btn-danger" style="padding:4px 10px;font-size:12px">{{ __('إلغاء') }}</button></form>
                  @endif
                </td>
              </tr>
              @empty
              <tr><td colspan="8"><div class="wg-empty"><div class="ico"><i class="fa-solid fa-route"></i></div><b>{{ $filtersActive ? 'مفيش رحلات مطابقة' : 'لسه مفيش رحلات' }}</b>{{ $filtersActive ? 'جرّب تغيير الحالة أو المركز أو نص البحث.' : 'الوادي هادي دلوقتي — أول ما حد يطلب رحلة هتلاقيها هنا على طول.' }}</div></td></tr>
              @endforelse
            </tbody>
          </table></div>
        </div>
      </div>
      <div class="mt-3">{{ $rides->links() }}</div>
    </div>

    {{-- Drivers --}}
    <div class="tab-pane fade" id="driversTab">
      <div class="wg-table-wrap"><div class="table-responsive">
        <div class="table-scroll"><table class="table table-hover align-middle">
          <thead><tr><th>{{ __('الكابتن') }}</th><th>{{ __('المركز') }}</th><th>{{ __('الاتصال') }}</th><th>{{ __('التحقق') }}</th><th>{{ __('المستندات') }}</th><th>{{ __('الرحلات') }}</th><th>{{ __('الأرباح') }}</th><th>{{ __('محفظته') }}</th><th>{{ __('إجراء') }}</th></tr></thead>
          <tbody>
            @forelse($drivers as $driver)
            <tr>
              <td><b>{{ $driver->name }}</b><small class="d-block wg-muted">{{ $driver->phone }} · {{ $driver->vehicle_details ?: 'بدون بيانات مركبة' }}</small></td>
              <td>{{ \App\Support\Cities::label($driver->city) }}</td>
              <td>@if($driver->isLive())<span class="wg-pill" data-s="online">{{ __('متصل') }}</span>@else<span class="wg-pill" data-s="offline">{{ __('غير متصل') }}</span>@endif</td>
              <td><span class="wg-pill" data-s="{{ $driver->verification_status }}">{{ ['pending' => 'قيد المراجعة', 'approved' => 'معتمد', 'rejected' => 'مرفوض'][$driver->verification_status] ?? $driver->verification_status }}</span></td>
              <td class="small">
                <div class="wg-docthumbs">
                @foreach(['avatar' => ['avatar_path', 'الصورة الشخصية'], 'front' => ['id_front_path', 'البطاقة (أمام)'], 'back' => ['id_back_path', 'البطاقة (خلف)'], 'license' => ['license_document_path', 'الرخصة']] as $side => [$col, $lbl])
                  @if($driver->{$col})<a href="{{ route('admin.drivers.documents', [$driver, $side]) }}" target="_blank" rel="noopener" title="{{ $lbl }}"><img src="{{ route('admin.drivers.documents', [$driver, $side]) }}" alt="{{ $lbl }}" loading="lazy" onerror="this.replaceWith(document.createTextNode(this.alt))"></a>@endif
                @endforeach
                </div>
                @if(!$driver->avatar_path && !$driver->id_front_path && !$driver->id_back_path && !$driver->license_document_path)<span class="wg-muted">{{ __('لا توجد') }}</span>@endif
                @if($driver->rating_count ?? false)<div class="wg-muted mt-1"><i class="fa-solid fa-star" style="color:#e0a526"></i> {{ \App\Support\Digits::ar(number_format($driver->rating_avg, 1)) }} ({{ \App\Support\Digits::ar((string) $driver->rating_count) }})</div>@endif
              </td>
              <td>{{ \App\Support\Digits::ar((string) $driver->driven_rides_count) }}</td>
              <td>{{ \App\Support\Digits::ar(number_format($driver->total_driver_earnings ?? 0, 2)) }} ج.م</td>
              {{-- What is in his wallet. A minus here is the commission he still owes the office. --}}
              <td>
                @php $wallet = (float) $driver->wallet_balance_egp; @endphp
                <span class="{{ $wallet < 0 ? 'text-danger fw-bold' : '' }}">{{ \App\Support\Digits::ar(number_format($wallet, 2)) }} ج.م</span>
                @if($wallet < 0)<small class="d-block wg-muted">{{ __('عليه للمكتب') }}</small>@endif
              </td>
              <td class="d-flex gap-2 flex-wrap">
                @if($driver->verification_status === 'pending')
                  <button type="button" class="wg-btn-primary" style="padding:4px 12px;font-size:12px" data-bs-toggle="modal" data-bs-target="#review{{ $driver->id }}"><i class="fa-solid fa-id-card-clip"></i>{{ __('مراجعة واعتماد') }}</button>
                @else
                  {{-- The handover at the office: the commission comes out of his wallet now. --}}
                  <form action="{{ route('admin.drivers.settle', $driver->id) }}" method="POST" data-confirm="تسليم حساب {{ $driver->name }}؟ العمولة هتتخصم من محفظته حالاً." data-confirm-ok="تسليم الحساب">@csrf<button class="wg-btn-soft" style="padding:4px 10px;font-size:12px"><i class="fa-solid fa-hand-holding-dollar"></i>{{ __('تسليم') }}</button></form>
                @endif
              </td>
            </tr>
            @empty
            <tr><td colspan="9"><div class="wg-empty"><div class="ico"><i class="fa-solid fa-id-card"></i></div><b>{{ __('مفيش كباتن مسجلين') }}</b>{{ __('الكباتن هيظهروا هنا أول ما يسجلوا.') }}</div></td></tr>
            @endforelse
          </tbody>
        </table></div>
      </div></div>
      @foreach($drivers->where('verification_status', 'pending') as $driver)
      <div class="modal fade" id="review{{ $driver->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content wg-modal">
          <div class="modal-header">
            <div><h5 class="modal-title mb-0">مراجعة الكابتن: {{ $driver->name }}</h5>
            <small class="wg-muted">{{ $driver->phone }} · {{ \App\Support\Cities::label($driver->city) }} · {{ $driver->vehicle_details ?: 'بدون بيانات مركبة' }}</small></div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <p class="wg-muted small mb-3">{{ __('قارن الصورة الشخصية بصورة بطاقة الرقم القومي واسم صاحب الرخصة قبل الاعتماد. لا يتم اعتماد أي كابتن قبل مطابقة الصور.') }}</p>
            <div class="row g-3">
              @foreach(['avatar' => ['avatar_path', 'الصورة الشخصية'], 'front' => ['id_front_path', 'البطاقة (أمام)'], 'back' => ['id_back_path', 'البطاقة (خلف)'], 'license' => ['license_document_path', 'رخصة القيادة']] as $side => [$col, $lbl])
              <div class="col-6 col-lg-3">
                <div class="wg-docbox">
                  <div class="wg-docbox-title">{{ $lbl }}</div>
                  @if($driver->{$col})
                    <a href="{{ route('admin.drivers.documents', [$driver, $side]) }}" target="_blank" rel="noopener"><img src="{{ route('admin.drivers.documents', [$driver, $side]) }}" alt="{{ $lbl }}" loading="lazy" onerror="this.replaceWith(document.createTextNode('الملف ليس صورة، افتحه في تبويب جديد'))"></a>
                  @else
                    <div class="wg-docbox-missing">{{ __('غير مرفوع') }}</div>
                  @endif
                </div>
              </div>
              @endforeach
            </div>
            <div class="row g-2 mt-3 small">
              <div class="col-md-4"><span class="wg-muted">{{ __('الرقم القومي:') }}</span> {{ $driver->national_id ?: '—' }}</div>
              <div class="col-md-4"><span class="wg-muted">{{ __('رقم الرخصة:') }}</span> {{ $driver->driving_license ?: '—' }}</div>
              <div class="col-md-4"><span class="wg-muted">{{ __('تاريخ الميلاد:') }}</span> {{ $driver->date_of_birth?->format('Y-m-d') ?: '—' }}</div>
            </div>
          </div>
          <div class="modal-footer justify-content-between">
            <form action="{{ route('admin.drivers.reject', $driver->id) }}" method="POST" data-confirm="رفض طلب هذا الكابتن؟ سيصل إشعار بالرفض." data-confirm-danger="1" data-confirm-ok="رفض الطلب">@csrf<button class="wg-btn-danger">{{ __('رفض') }}</button></form>
            <form action="{{ route('admin.drivers.approve', $driver->id) }}" method="POST">@csrf<button class="wg-btn-primary"><i class="fa-solid fa-circle-check"></i>{{ __('الصور متطابقة، اعتماد الكابتن') }}</button></form>
          </div>
        </div></div>
      </div>
      @endforeach
    </div>

    {{-- Passengers --}}
    <div class="tab-pane fade" id="passengersTab">
      <div class="wg-table-wrap"><div class="table-responsive">
        <div class="table-scroll"><table class="table table-hover align-middle">
          <thead><tr><th>{{ __('الاسم') }}</th><th>{{ __('الهاتف') }}</th><th>{{ __('المركز') }}</th><th>{{ __('الرحلات') }}</th><th>{{ __('تاريخ التسجيل') }}</th></tr></thead>
          <tbody>
            @forelse($passengers as $p)
            <tr><td><b>{{ $p->name }}</b></td><td>{{ $p->phone }}</td><td>{{ \App\Support\Cities::label($p->city) }}</td><td>{{ \App\Support\Digits::ar((string) $p->rides_count) }}</td><td>{{ $p->created_at ? \App\Support\Dates::date($p->created_at) : '—' }}</td></tr>
            @empty
            <tr><td colspan="5"><div class="wg-empty"><div class="ico"><i class="fa-solid fa-users"></i></div><b>{{ __('مفيش ركاب') }}</b></div></td></tr>
            @endforelse
          </tbody>
        </table></div>
      </div></div>
    </div>

    {{-- Pricing --}}
    <div class="tab-pane fade" id="pricingTab">
      <form method="POST" action="{{ route('admin.pricing.update') }}" class="row g-3">
        @csrf @method('PUT')
        {{-- City classes, one rate card each: what the meter opens at, the kilometre price and
             the least the ride can cost. One price day and night. --}}
        @php $wgCards = $settings->cards() @endphp
        <div class="col-12">
          <div class="table-responsive"><table class="table align-middle mb-0 wg-stack-table">
            <thead><tr><th>{{ __('الفئة') }}</th><th>{{ __('فتح العداد (ج.م)') }}</th><th>{{ __('لكل كم (ج.م)') }}</th><th>{{ __('أقل سعر (ج.م)') }}</th></tr></thead>
            <tbody>
              @foreach(config('waygo.ride_types') as $wgKey => $wgType)
                <tr>
                  <td data-label="{{ __('الفئة') }}"><b>{{ $wgType['label'] }}</b></td>
                  <td data-label="{{ __('فتح العداد') }}"><input type="number" step="0.01" min="0" max="500" class="form-control form-control-sm" name="cards[{{ $wgKey }}][opening]" value="{{ number_format((float) ($wgCards[$wgKey]['opening'] ?? 0), 2, '.', '') }}" required></td>
                  <td data-label="{{ __('لكل كم') }}"><input type="number" step="0.01" min="0" max="200" class="form-control form-control-sm" name="cards[{{ $wgKey }}][per_km]" value="{{ number_format((float) ($wgCards[$wgKey]['per_km'] ?? 0), 2, '.', '') }}" required></td>
                  <td data-label="{{ __('أقل سعر') }}"><input type="number" step="0.01" min="0" max="1000" class="form-control form-control-sm" name="cards[{{ $wgKey }}][minimum]" value="{{ number_format((float) ($wgCards[$wgKey]['minimum'] ?? 0), 2, '.', '') }}" required></td>
                </tr>
              @endforeach
            </tbody>
          </table></div>
          <div class="small wg-muted mt-1">{{ __('السعر واحد بالنهار والليل: مفيش زيادة ليلية ولا حساب بالدقيقة.') }}</div>
        </div>
        <div class="col-md-3"><label class="form-label">بين المراكز: أساسي (ج.م)</label><input type="number" step="0.01" class="form-control" name="intercity_base_egp" value="{{ $settings->intercity_base_egp ?? 150 }}" required><div class="small wg-muted mt-1">سعر البداية لرحلة بين مركزين (سفر)</div></div>
        <div class="col-md-3"><label class="form-label">بين المراكز: لكل كم (ج.م)</label><input type="number" step="0.01" class="form-control" name="intercity_per_km_egp" value="{{ $settings->intercity_per_km_egp ?? 4.5 }}" required><div class="small wg-muted mt-1">تُضاف على الأساسي لكل كيلومتر</div></div>
        <div class="col-md-3"><label class="form-label">عمولة المنصة %</label><input type="number" step="0.1" max="30" class="form-control" name="commission_rate" value="{{ $settings->commission_rate }}" required><small class="wg-muted">الحد الأقصى 30%.</small></div>
        <div class="col-md-3"><label class="form-label">رسوم الإلغاء بعد قبول الكابتن (ج.م)</label><input type="number" step="0.5" min="0" max="100" class="form-control" name="cancellation_fee_egp" value="{{ $settings->cancellation_fee_egp }}" required></div>
        <div class="col-12"><button class="wg-btn-primary"><i class="fa-solid fa-floppy-disk"></i>{{ __('حفظ إعدادات التسعير') }}</button> <span class="wg-sub me-2">{{ __('تُطبّق القيم الجديدة على الطلبات القادمة فقط.') }}</span></div>
      </form>
    </div>

    {{-- Promo codes --}}
    <div class="tab-pane fade" id="promosTab">
      @if($errors->has('promo'))<div class="alert alert-danger small">{{ $errors->first('promo') }}</div>@endif
      <form method="POST" action="{{ route('admin.promos.store') }}" class="row g-2 mb-4 align-items-end">@csrf
        <div class="col-md-3"><label class="form-label">{{ __('الكود') }}</label><input class="form-control" name="code" placeholder="WELCOME" required maxlength="32" style="text-transform:uppercase"></div>
        <div class="col-md-2"><label class="form-label">{{ __('النوع') }}</label><select class="form-select" name="type"><option value="percent">نسبة %</option><option value="fixed">{{ __('مبلغ ثابت ج.م') }}</option></select></div>
        <div class="col-md-2"><label class="form-label">{{ __('القيمة') }}</label><input type="number" step="0.5" min="1" max="100" class="form-control" name="value" required></div>
        <div class="col-md-2"><label class="form-label">{{ __('أقصى استخدام') }}</label><input type="number" min="1" class="form-control" name="max_uses" placeholder="بلا حد"></div>
        <div class="col-md-2"><label class="form-label">{{ __('ينتهي في') }}</label><input type="date" class="form-control" name="expires_at"></div>
        <div class="col-md-1"><button class="wg-btn-primary w-100">{{ __('حفظ') }}</button></div>
      </form>
      <div class="table-responsive"><div class="table-scroll"><table class="table align-middle"><thead><tr><th>{{ __('الكود') }}</th><th>{{ __('الخصم') }}</th><th>{{ __('الاستخدام') }}</th><th>{{ __('الانتهاء') }}</th><th>{{ __('الحالة') }}</th><th></th></tr></thead><tbody>
        @forelse($promos as $promo)
        <tr><td><b>{{ $promo->code }}</b></td><td>{{ $promo->label() }}</td><td><span dir="ltr">{{ $promo->used_count }}{{ $promo->max_uses ? ' / ' . $promo->max_uses : '' }}</span></td><td>{{ $promo->expires_at?->format('Y-m-d') ?? '—' }}</td>
          <td><span class="wg-pill" data-s="{{ $promo->is_active ? 'approved' : 'rejected' }}">{{ $promo->is_active ? 'فعّال' : 'موقوف' }}</span></td>
          <td><form method="POST" action="{{ route('admin.promos.toggle', $promo) }}">@csrf<button class="wg-btn-ghost" style="padding:3px 10px">{{ $promo->is_active ? 'إيقاف' : 'تفعيل' }}</button></form></td></tr>
        @empty
        <tr><td colspan="6" class="wg-muted">{{ __('لا توجد أكواد بعد.') }}</td></tr>
        @endforelse
      </tbody></table></div></div>
    </div>

    {{-- Zones --}}
    <div class="tab-pane fade" id="zonesTab">
      <div class="alert alert-info small">حدود المناطق مأخوذة من حدود مراكز الوادي الجديد الإدارية (geoBoundaries) ومقصوصة على نطاق تشغيلي حول الواحة. يمكن استبدال الملف public/geo/zones.json بحدود أدق في أي وقت.</div>
      <div class="row g-3">
        @forelse($zones as $zone)
        <div class="col-md-4"><div class="wg-inset p-3 h-100">
          <div class="fw-bold">{{ $zone->name_ar }} <span class="wg-muted fw-normal">({{ $zone->name_en }})</span></div>
          <div class="small wg-muted mt-1">{{ $zone->description }}</div>
          <div class="small mt-2">المركز: {{ \App\Support\Digits::ar(number_format($zone->center_lat, 4)) }}, {{ \App\Support\Digits::ar(number_format($zone->center_lng, 4)) }}</div>
          <button type="button" class="wg-btn-soft mt-2 zone-fly-btn" data-zone="{{ $zone->slug }}"><i class="fa-solid fa-location-crosshairs"></i>{{ __('عرض على الخريطة') }}</button>
        </div></div>
        @empty
        <div class="col-12"><div class="wg-empty"><div class="ico"><i class="fa-solid fa-map"></i></div><b>{{ __('مفيش مناطق متسجلة') }}</b>{{ __('جرّب تحديث الصفحة، ولو المشكلة فضلت كلّم الدعم.') }}</div></div>
        @endforelse
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', async () => {
  // The Google basemap is added as a layer inside the Leaflet map (WG.map.create), so every overlay below stays Leaflet.
  // Nothing waits on Google here: the map is drawn now and the layer joins it when it is ready.
  const GOOGLE = false;
  const ZONES = @json($zonesJs);
  const bySlug = Object.fromEntries(ZONES.map((z) => [z.slug, z]));
  const $ = (id) => document.getElementById(id);
  const SNAP = @json(route('admin.snapshot'));

  const map = GOOGLE ? WG.googleMap.create('adminFleetMap', { center: [25.4420, 30.5480], zoom: 12 }) : WG.map.create('adminFleetMap', { center: [25.4420, 30.5480], zoom: 12, zonesFit: false, leaflet: { minZoom: 5, maxBounds: [[22.5, 25.5], [29.5, 33.0]], maxBoundsViscosity: 0.6 } });

  /* ---- zones + localities (static layers, drawn once) ---- */
  const zoneLayers = [];
  ZONES.forEach((z) => {
    if (!z.geojson) return;
    if (GOOGLE) { WG.googleMap.geoJson(map, z.geojson, {color:'#ffd489',weight:2,fillColor:'#ffd489',fillOpacity:.10}); return; }
    const layer = L.geoJSON(z.geojson, { style: { color: '#ffd489', weight: 2, opacity: .9, fillColor: '#ffd489', fillOpacity: 0.10 } })
      .bindTooltip(z.name, { sticky: true }).addTo(map);
    zoneLayers.push(layer);
  });
  // Fit the region to the map box once the zone outlines exist, so it never opens as a small shape in empty space.
  setTimeout(() => { try { const g = L.featureGroup(zoneLayers); if (g.getLayers().length) { map.invalidateSize({ animate: false }); /* Keep the city view the map was created with: fitting every zone opened the screen on a
         governorate-wide shot where the cars are dots. */
      map.invalidateSize({ animate: false }); } } catch (e) { /* keep the default view */ } }, 400);
  // Open on the oases, not on all of Egypt: fit the zones but never zoom further out than 9.
  // Stay on Kharga city on load: a living city map, not a continent. The zone chips fly elsewhere.
  /* ---- passengers (person markers): waiting for / being picked up by a captain ---- */
  const peopleLayer = L.layerGroup().addTo(map), people = new Map();
  const renderPeople = (list) => {
    const ids = new Set();
    list.forEach((p) => {
      const id = String(p.id); ids.add(id);
      let m = people.get(id);
      if (!m) { m = L.marker([p.lat, p.lng], { icon: WG.map.personIcon(p.stage), zIndexOffset: 300, keyboard: false }).addTo(peopleLayer); m._stage = p.stage; people.set(id, m); }
      else { m.setLatLng([p.lat, p.lng]); if (m._stage !== p.stage) { m.setIcon(WG.map.personIcon(p.stage)); m._stage = p.stage; } }
      m.bindPopup('<strong>' + WG.esc(p.name || @json(__('راكب'))) + '</strong><br>' + WG.esc(p.stage_label) + (p.live ? '<br><span class="wg-pill" data-s="online">GPS مباشر</span>' : '') + '<br><small class="wg-muted">' + WG.esc(p.pickup_point || '') + (p.dropoff_point ? ' ← ' + WG.esc(p.dropoff_point) : '') + '</small>');
    });
    for (const [id, m] of people) if (!ids.has(id)) { peopleLayer.removeLayer(m); people.delete(id); }
  };

  /* ---- road routes of active rides (polylines) ---- */
  const routeLayer = L.layerGroup().addTo(map), routeLines = new Map();
  // One route colour that exists nowhere on the basemap, a dark casing under it, and a pane above the road labels.
  const routePane = WG.route.pane(map);
  const routeStyle = (stage) => ({ pane: routePane, color: WG.route.COLOR, weight: 7, opacity: stage === 'searching' ? .75 : 1, lineCap: 'round', lineJoin: 'round', dashArray: stage === 'searching' ? '2 10' : null });
  const casingStyle = { pane: routePane, color: WG.route.CASING, weight: 12, opacity: .9, lineCap: 'round', lineJoin: 'round' };
  const renderRoutes = (list) => {
    const ids = new Set();
    list.forEach((r) => {
      const id = String(r.id); ids.add(id);
      const style = routeStyle(r.stage);
      let l = routeLines.get(id);
      if (!l) {
        const casing = L.geoJSON(r.geometry, { style: casingStyle, interactive: false });
        const line = L.geoJSON(r.geometry, { style, interactive: false });
        l = L.layerGroup([casing, line]).addTo(routeLayer); l._line = line; l._stage = r.stage; routeLines.set(id, l);
      } else if (l._stage !== r.stage) { l._line.setStyle(style); l._stage = r.stage; }
    });
    for (const [id, l] of routeLines) if (!ids.has(id)) { routeLayer.removeLayer(l); routeLines.delete(id); }
  };
  document.addEventListener('click', async (e) => {
    const loc = e.target.closest('[data-locate]'); if (loc) { const [la, ln] = loc.dataset.locate.split(',').map(Number); map.flyTo([la, ln], 16); return; }
    const res = e.target.closest('[data-resolve]'); if (res) { await WG.api(res.dataset.resolve, { method: 'POST' }); refresh(); }
  });

  const renderMoney = (list) => {
    $('moneyList').innerHTML = list.length ? list.map((m) => '<div class="wg-money-row"><div style="min-width:0"><b class="small">#WG-' + m.id + ' · ' + WG.esc(m.passenger || '—') + '</b><div class="wg-sub text-truncate" style="font-size:12px">كابتن: ' + WG.esc(m.driver || '—') + ' · ' + WG.esc(m.at || '') + '</div></div>'
      + '<div class="text-end small"><b class="text-success">+ ' + WG.fmt.egp(m.fare) + '</b><div class="wg-sub" style="font-size:11.5px">للكابتن ' + WG.fmt.egp(m.earnings) + ' · عمولة ' + WG.fmt.egp(m.fee) + '</div></div></div>').join('')
      : '<div class="wg-empty py-3"><div class="ico"><i class="fa-solid fa-coins"></i></div><b>لسه مفيش رحلات مكتملة</b></div>';
  };

  /* ---- fleet: stable markers, created once, moved smoothly ---- */
  const stateLabel = { online: ['online', @json(__('متصل'))], busy: ['busy', @json(__('في رحلة'))], offline: ['offline', @json(__('غير متصل'))] };
  const fleet = new (GOOGLE ? WG.googleMap.Fleet : WG.map.Fleet)(map, {
    duration: 5500, // slightly under the 6s poll so motion looks continuous
    popup: (d) => {
      const st = d.online ? (d.busy ? 'busy' : 'online') : 'offline';
      const t = d.trip;
      let html = '<strong>' + WG.esc(d.name) + '</strong>' + (d.vehicle ? ' · ' + WG.esc(d.vehicle) : '') + '<br>' + WG.esc(WG.cityLabel(d.city))
        + '<br><span class="wg-pill" data-s="' + stateLabel[st][0] + '">' + stateLabel[st][1] + '</span>';
      if (t) {
        html += '<hr class="my-2"><b>' + WG.esc(t.rider || '—') + '</b> · ' + WG.esc(@json(__('رحلة جارية')) + ' · ' + t.passengers + ' ' + WG.esc(@json(__('راكب'))))
          + '<br><small>' + WG.esc(t.stage_label || '') + '</small>'
          + '<br><small class="wg-muted">' + WG.esc(@json(__('من'))) + ' ' + WG.esc(t.from || '—') + ' ' + WG.esc(@json(__('إلى'))) + ' ' + WG.esc(t.to || '—') + '</small>';
      }
      return html + (d.updated_at ? '<br><small class="wg-muted">' + WG.esc(@json(__('آخر موقع'))) + ' ' + WG.fmt.time(d.updated_at) + '</small>' : '');
    },
  });

  let currentZone = 'all', lastFleet = [];

  const renderFleetList = () => {
    const rows = lastFleet.filter((d) => currentZone === 'all' || d.zone === currentZone).sort((a, b) => (b.online - a.online) || a.name.localeCompare(b.name, 'ar'));
    $('fleetCount').textContent = WG.fmt.digits(rows.filter((d) => d.online).length) + ' ' + @json(__('متصل')) + ' / ' + WG.fmt.digits(rows.length);
    $('fleetList').innerHTML = rows.length ? rows.map((d) => {
      const st = d.online ? (d.busy ? 'busy' : 'online') : 'offline';
      return '<div class="wg-fleet-row" data-id="' + d.id + '"><div><b class="small">' + WG.esc(d.name) + '</b><div class="wg-sub" style="font-size:12px">' + WG.esc(WG.cityLabel(d.city)) + '</div></div><span class="wg-pill" data-s="' + stateLabel[st][0] + '">' + stateLabel[st][1] + '</span></div>';
    }).join('') : '<div class="wg-empty py-3"><div class="ico"><i class="fa-solid fa-car-side"></i></div><b>مفيش كباتن على الخريطة</b>سيظهر الكابتن عند تفعيله الاتصال ومشاركة موقعه.</div>';
  };
  $('fleetList').addEventListener('click', (e) => { const row = e.target.closest('[data-id]'); if (row) fleet.focus(row.dataset.id); });

  const setKpi = (key, value, money) => {
    document.querySelectorAll('[data-kpi="' + key + '"]').forEach((el) => {
      const txt = money ? WG.fmt.egp(value) : WG.fmt.int(value);
      if (el.textContent.trim() !== txt) { el.textContent = txt; el.classList.remove('flash'); void el.offsetWidth; el.classList.add('flash'); }
    });
  };

  const refresh = async () => {
    const r = await WG.api(SNAP);
    const chip = $('mapStatus');
    if (!r.ok) {
      chip.innerHTML = '<span class="wg-inline-err"><i class="fa-solid fa-triangle-exclamation"></i> تعذر التحديث — عرض آخر بيانات معروفة</span>';
      $('liveBadge').dataset.s = 'offline'; $('liveBadge').textContent = @json(__('منقطع'));
      return;
    }
    const { stats, fleet: drivers, incoming, passengers: waiting = [], money = [], routes = [] } = r.data;
    renderPeople(waiting); renderMoney(money); renderRoutes(routes);
    lastFleet = drivers;
    drivers.forEach((d) => fleet.upsert(d));
    fleet.prune(new Set(drivers.map((d) => String(d.id))));

    /* Cars pile on top of each other when the map is zoomed out: thin them out on every
       refresh and whenever the zoom changes. */
    try { fleet.declutter && fleet.declutter(); } catch (e) {}
    if (!map.__wgDeclutter) { map.__wgDeclutter = true; map.on('zoomend moveend', () => { try { fleet.declutter && fleet.declutter(); } catch (e) {} }); }
    /* The first poll lands before every marker element exists, so declutter found nothing; retry
       on a short timer once the icons are in the DOM. */
    [300, 900, 1800, 3000].forEach((t) => setTimeout(() => { try { fleet.declutter && fleet.declutter(); } catch (e) {} }, t));
    renderFleetList();

    // zone counts (live captains per zone)
    const counts = { all: drivers.filter((d) => d.online).length };
    ZONES.forEach((z) => { counts[z.slug] = drivers.filter((d) => d.online && d.zone === z.slug).length; });
    document.querySelectorAll('[data-zone-count]').forEach((el) => { el.textContent = WG.fmt.digits(counts[el.dataset.zoneCount] ?? 0); });

    Object.entries(stats).forEach(([k, v]) => setKpi(k, v, ['platform_revenue', 'gross', 'driver_payouts'].includes(k)));
    document.querySelector('[data-kpi-hint="captains"]').textContent = @json(__('من')) + ' ' + (stats.approved >= 3 && stats.approved <= 10 ? WG.fmt.int(stats.approved) + ' ' + @json(__('كباتن معتمدين')) : stats.approved === 2 ? @json(__('كابتنين معتمدين')) : WG.fmt.int(stats.approved) + ' ' + @json(__('كابتن معتمد')));

    $('incomingCount').textContent = WG.fmt.digits(incoming.length);
    $('incomingList').innerHTML = incoming.length ? incoming.map((i) => '<div class="wg-fleet-row" style="cursor:default"><div style="min-width:0"><b class="small">#WG-' + i.id + ' · ' + WG.esc(i.city) + '</b><div class="wg-sub text-truncate" style="font-size:12px">' + WG.esc(i.pickup_point) + '</div></div><div class="text-end small"><b>' + WG.fmt.egp(i.fare_egp) + '</b><div class="wg-sub" style="font-size:11px">' + WG.esc(i.age || '') + '</div></div></div>').join('')
      : '<div class="wg-empty py-3"><div class="ico"><i class="fa-regular fa-circle-check"></i></div><b>مفيش طلبات معلّقة</b></div>';

    const t = new Date();
    chip.textContent = @json(__('آخر تحديث')) + ' ' + WG.fmt.time(t) + ' · ' + WG.fmt.digits(counts.all) + ' ' + @json(__('كابتن متصل')) + ' · ' + WG.fmt.digits(waiting.length) + ' ' + @json(__('راكب ينتظر'));
    $('opsLastUpdate').textContent = WG.fmt.time(t);
    $('liveBadge').dataset.s = 'online'; $('liveBadge').textContent = @json(__('مباشر'));
  };

  /* ---- zone selector: moves the map for real, filters markers + list ---- */
  const selectZone = (slug) => {
    currentZone = slug;
    document.querySelectorAll('#zoneSelector [data-zone]').forEach((b) => b.classList.toggle('active', b.dataset.zone === slug));
    fleet.filterZone(slug === 'all' ? null : slug);
    WG.zoneFly(map, slug === 'all' ? null : bySlug[slug], ZONES);
    renderFleetList();
  };
  document.querySelectorAll('#zoneSelector [data-zone]').forEach((b) => b.addEventListener('click', (e) => { e.preventDefault(); selectZone(b.dataset.zone); }));
  document.querySelectorAll('.zone-fly-btn').forEach((b) => b.addEventListener('click', () => { selectZone(b.dataset.zone); $('adminFleetMap').scrollIntoView({ behavior: 'smooth', block: 'center' }); }));

  if (!ZONES.length) $('mapStatus').textContent = 'المناطق غير محمّلة — شغّل ZoneSeeder';

  const poller = WG.poll(refresh, 6000);
  $('refreshNow').addEventListener('click', () => poller.run());
});
</script>
<script>
/* Operations lists: status chips, filters and paging update in place. No full reload, so the page
   keeps its scroll position and the open tab; the address bar is updated so a refresh keeps the filter. */
document.addEventListener('DOMContentLoaded', () => {
  const pane = document.getElementById('ridesTab');
  if (!pane) return;
  let busy = false;
  const swap = async (url) => {
    if (busy) return;
    busy = true;
    const y = window.scrollY, x = window.scrollX;
    pane.style.opacity = '.55';
    try {
      const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' }, credentials: 'same-origin' });
      if (!res.ok) throw new Error('status ' + res.status);
      const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
      const fresh = doc.getElementById('ridesTab');
      if (!fresh) throw new Error('missing list');
      pane.innerHTML = fresh.innerHTML;
      history.replaceState(null, '', url);
    } catch (e) {
      window.location.href = url; // last resort: the plain page still works
      return;
    } finally {
      pane.style.opacity = '';
      busy = false;
    }
    window.scrollTo(x, y);
  };
  pane.addEventListener('click', (e) => {
    const a = e.target.closest('.wg-seg a[href], .pagination a[href], .wg-filters a[href]');
    if (!a || a.target === '_blank' || e.metaKey || e.ctrlKey || e.shiftKey) return;
    e.preventDefault();
    swap(a.href);
  });
  pane.addEventListener('submit', (e) => {
    const f = e.target.closest('form.wg-filters');
    if (!f) return;
    e.preventDefault();
    const q = new URLSearchParams(new FormData(f));
    for (const [k, v] of [...q]) if (v === '') q.delete(k);
    swap(f.action + (q.toString() ? '?' + q.toString() : ''));
  });
});

// The pricing card sits above the tabs, so opening the tab is not enough on a phone:
// the pane has to be brought into view or the tap looks like it did nothing.
document.getElementById('pricingCard')?.addEventListener('click', (e) => {
  // Hand the switch to the tab bar's own button so the previous tab closes properly,
  // then bring the tabs into view: the card sits above them on a phone.
  e.preventDefault();
  document.querySelector('.wg-tabs button[data-bs-target="#pricingTab"]')?.click();
  setTimeout(() => {
    const nav = document.querySelector('.wg-tabs');
    if (!nav) return;
    const top = nav.getBoundingClientRect().top + window.scrollY - 92;
    window.scrollTo({ top, behavior: 'smooth' });
  }, 180);
});
</script>
@endsection
