@extends('layouts.app')

@section('title', 'WAYGO | مركز عمليات المنصة')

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
    <h1 class="wg-title">مركز عمليات المنصة</h1>
    <p class="wg-sub mb-0">نظرة مباشرة على الكباتن والطلبات والإيراد.</p>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <span class="wg-pill" data-s="online" id="liveBadge">مباشر</span>
    <span class="wg-sub" id="opsLastUpdate">جارٍ التحميل…</span>
    <button class="wg-btn-soft" type="button" id="refreshNow" title="تحديث الآن"><i class="fa-solid fa-rotate"></i></button>
  </div>
</div>

<section class="wg-card wg-demo-card {{ $demoMode ? 'is-on' : '' }}" id="demoCard" aria-labelledby="demoTitle">
  <div class="wg-demo-head">
    <span class="wg-demo-ico"><i class="fa-solid fa-flask"></i></span>
    <div class="wg-demo-copy">
      <h2 id="demoTitle">وضع العرض التجريبي <span class="wg-pill" data-s="{{ $demoMode ? 'online' : 'offline' }}">{{ $demoMode ? 'شغّال' : 'متوقف' }}</span></h2>
      <p>{{ $demoMode ? 'كباتن وركاب ورحلات تجريبية شغالة دلوقتي عشان تعرض المنصة وهي مليانة نشاط. لما توقفه بتتمسح كلها.' : 'مفيش غير البيانات الحقيقية. التشغيل بيضيف كباتن وركاب ورحلات تجريبية متعلّمة، والإيقاف بيمسحها كلها.' }}</p>
    </div>
    <form method="POST" action="{{ route('admin.demo.toggle') }}" class="m-0">@csrf
      <button type="submit" class="wg-demo-switch {{ $demoMode ? 'is-on' : '' }}" role="switch" aria-checked="{{ $demoMode ? 'true' : 'false' }}" title="تشغيل أو إيقاف وضع العرض التجريبي">
        <span class="track"><span class="knob"></span></span>
        <span class="txt"><b>{{ $demoMode ? 'إيقاف الوضع' : 'تشغيل الوضع' }}</b><small>اضغط للتبديل</small></span>
      </button>
    </form>
  </div>
  @if($demoMode)
  <div class="wg-demo-ctl">
    @php $dPaused = app(\App\Services\DemoWorld::class)->paused(); @endphp
    <form method="POST" action="{{ route('admin.demo.control') }}" class="m-0">@csrf<input type="hidden" name="action" value="{{ $dPaused ? 'resume' : 'pause' }}"><button type="submit" class="wg-btn-soft" id="demoPause"><i class="fa-solid {{ $dPaused ? 'fa-play' : 'fa-pause' }}"></i> {{ $dPaused ? __('استئناف الحركة') : __('إيقاف الحركة مؤقتاً') }}</button></form>
    <form method="POST" action="{{ route('admin.demo.control') }}" class="m-0">@csrf<input type="hidden" name="action" value="reset"><button type="submit" class="wg-btn-soft" id="demoReset"><i class="fa-solid fa-rotate-left"></i> {{ __('إعادة ضبط العرض') }}</button></form>
  </div>
  @endif
  <div class="wg-demo-grid">
    <div><b>{{ $stats['demo_captains'] ?? 0 }}</b><span>كابتن تجريبي</span></div>
    <div><b>{{ $stats['demo_rides'] ?? 0 }}</b><span>رحلة تجريبية</span></div>
    <div><b>{{ $demoMode ? 'موجودة' : 'مفيش' }}</b><span>بيانات تجريبية في الأرقام والخريطة</span></div>
    <div><b>آمن</b><span>الحسابات والرحلات الحقيقية ما بتتلمسش</span></div>
  </div>
</section>

{{-- KPIs --}}
<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl-2"><div class="wg-kpi" data-tone="info"><div class="top"><span class="label">كباتن متصلون الآن</span><span class="chip"><i class="fa-solid fa-car-side"></i></span></div><div class="value" data-kpi="online">{{ $stats['online'] }}</div><div class="hint" data-kpi-hint="captains">من {{ $stats['approved'] }} كابتن معتمد</div></div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="wg-kpi" data-tone="warning"><div class="top"><span class="label">طلبات واردة</span><span class="chip"><i class="fa-solid fa-inbox"></i></span></div><div class="value" data-kpi="pending_rides">{{ $stats['pending_rides'] }}</div><div class="hint">بانتظار كابتن</div></div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="wg-kpi"><div class="top"><span class="label">رحلات جارية</span><span class="chip"><i class="fa-solid fa-route"></i></span></div><div class="value" data-kpi="accepted_rides">{{ $stats['accepted_rides'] }}</div><div class="hint"><span data-kpi="completed_today">{{ $stats['completed_today'] }}</span> مكتملة اليوم</div></div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="wg-kpi" data-tone="accent"><div class="top"><span class="label">بانتظار التحقق</span><span class="chip"><i class="fa-solid fa-file-circle-check"></i></span></div><div class="value" data-kpi="pending_verification">{{ $stats['pending_verification'] }}</div><div class="hint">طلبات كباتن جديدة</div></div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="wg-kpi" data-tone="success"><div class="top"><span class="label">إيراد المنصة</span><span class="chip"><i class="fa-solid fa-coins"></i></span></div><div class="value"><span data-kpi="platform_revenue" data-money="1">{{ number_format($stats['platform_revenue'], 2) }}</span><small>ج.م</small></div><div class="hint">من <span data-kpi="completed_rides">{{ $stats['completed_rides'] }}</span> رحلة مكتملة</div></div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="wg-kpi"><div class="top"><span class="label">المستخدمون</span><span class="chip"><i class="fa-solid fa-users"></i></span></div><div class="value" data-kpi="passengers">{{ $stats['passengers'] }}</div><div class="hint"><span data-kpi="captains">{{ $stats['captains'] }}</span> كابتن مسجل</div></div></div>
</div>

{{-- Map + side panels --}}
<div class="row g-4 mb-4">
  <div class="col-xl-9">
    <div class="wg-card wg-map-card">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3" style="border-bottom:1px solid var(--line)">
        <h2 class="wg-title h5">خريطة الأسطول</h2>
        <div class="d-flex flex-wrap gap-2 align-items-center">
          <div class="wg-seg" id="zoneSelector" role="group" aria-label="اختيار المنطقة">
            <a href="#" class="active" data-zone="all">كل المناطق <span class="n" data-zone-count="all">0</span></a>
            @foreach($zones as $zone)
              <a href="#" data-zone="{{ $zone->slug }}">{{ $zone->name_ar }} <span class="n" data-zone-count="{{ $zone->slug }}">0</span></a>
            @endforeach
          </div>
        </div>
      </div>
      <div style="position:relative">
        <div id="adminFleetMap" data-map="google" class="wg-map" style="height:56vh;min-height:500px"></div>
        <div class="wg-map-overlay" style="top:12px;inset-inline-start:12px"><span class="wg-map-chip" id="mapStatus"><span class="wg-spin"></span> جارٍ تحميل الأسطول…</span></div>
      </div>
      <div class="wg-legend">
        <span><i style="background:#111827;border:2px solid #fff;box-shadow:0 0 0 1px #4f8cff;border-radius:3px"></i>كابتن متصل</span>
        <span><i style="background:#22c55e"></i>راكب ينتظر</span>
        <span><i style="background:#f5b942"></i>في رحلة</span>
        <span><i style="background:#6b7688"></i>غير متصل (آخر موقع)</span>
        <span><i style="background:rgba(79,140,255,.3);border:1px solid #4f8cff;border-radius:3px"></i>حدود المنطقة التشغيلية (تقريبية)</span>
        <span><i style="background:#fbbf24;width:8px;height:8px"></i>مدن وقرى</span>
        <span class="ms-auto">الأماكن (مستشفيات، مدارس، مطاعم...) ظاهرة تلقائياً على الخريطة</span>
      </div>
    </div>
  </div>

  <div class="col-xl-3 d-flex flex-column gap-4">
    <div class="wg-card p-3">
      <div class="wg-section-head mb-2"><h2 class="wg-title h6">الأسطول</h2><span class="wg-sub" id="fleetCount">—</span></div>
      <div class="wg-list" id="fleetList" style="max-height:230px"><div class="wg-skel" style="height:44px"></div><div class="wg-skel" style="height:44px"></div></div>
    </div>
    <div class="wg-card p-3">
      <div class="wg-section-head mb-2"><h2 class="wg-title h6">طلبات واردة الآن</h2><span class="wg-pill" data-s="pending" id="incomingCount">0</span></div>
      <div class="wg-list" id="incomingList" style="max-height:200px"><div class="wg-skel" style="height:44px"></div></div>
    </div>
    <div class="wg-card p-3">
      <h2 class="wg-title h6 mb-2">توزيع الإيراد</h2>
      <div class="d-flex justify-content-between small fw-bold"><span>حصة المنصة</span><span class="text-success">{{ number_format($settings->commission_rate, 1) }}%</span></div>
      <div class="progress my-2" style="height:8px"><div class="progress-bar bg-success" style="width:{{ $settings->commission_rate }}%"></div></div>
      <div class="d-flex justify-content-between small fw-bold"><span>حصة الكابتن</span><span>{{ number_format(100 - $settings->commission_rate, 1) }}%</span></div>
      <div class="small mt-3 d-grid gap-1">
        <div class="d-flex justify-content-between"><span class="wg-muted">إجمالي قيمة الرحلات</span><b><span data-kpi="gross" data-money="1">{{ number_format($stats['gross'], 2) }}</span> ج.م</b></div>
        <div class="d-flex justify-content-between"><span class="wg-muted">مستحقات الكباتن</span><b><span data-kpi="driver_payouts" data-money="1">{{ number_format($stats['driver_payouts'], 2) }}</span> ج.م</b></div>
      </div>
      <div class="small wg-muted mt-2">الدفع كاش حالياً؛ العمولة تُسجَّل كمستحق على الكابتن.</div>
    </div>
    <div class="wg-card p-3">
      <div class="wg-section-head mb-2"><h2 class="wg-title h6">حركة الأموال</h2><span class="wg-sub">آخر الرحلات المكتملة</span></div>
      <div class="wg-list" id="moneyList" style="max-height:260px"><div class="wg-skel" style="height:44px"></div></div>
    </div>
  </div>
</div>

{{-- Operations tabs --}}
<div class="wg-card p-4">
  <div class="wg-tabs" role="tablist">
    <button class="active" data-bs-toggle="tab" data-bs-target="#ridesTab" type="button">الرحلات <span class="wg-muted">({{ $rides->total() }})</span></button>
    <button data-bs-toggle="tab" data-bs-target="#driversTab" type="button">الكباتن ({{ $drivers->count() }})</button>
    <button data-bs-toggle="tab" data-bs-target="#passengersTab" type="button">الركاب ({{ $passengers->count() }})</button>
    <button data-bs-toggle="tab" data-bs-target="#pricingTab" type="button">التسعير والعمولة</button>
    <button data-bs-toggle="tab" data-bs-target="#promosTab" type="button">أكواد الخصم</button>
    <button data-bs-toggle="tab" data-bs-target="#zonesTab" type="button">المناطق</button>
  </div>

  <div class="tab-content">
    {{-- Rides --}}
    <div class="tab-pane fade show active" id="ridesTab">
      <div class="wg-seg mb-3">
        <a href="{{ $q(['status' => null, 'page' => null]) }}" class="{{ empty($filters['status']) ? 'active' : '' }}">الكل <span class="n">{{ $allCount }}</span></a>
        @foreach(\App\Models\Ride::STATUS_LABELS as $key => $label)
          <a href="{{ $q(['status' => $key, 'page' => null]) }}" class="{{ ($filters['status'] ?? null) === $key ? 'active' : '' }}">{{ $label }} <span class="n">{{ $statusCounts[$key] ?? 0 }}</span></a>
        @endforeach
      </div>
      <form method="GET" action="{{ route('rides.index') }}" class="wg-filters">
        @if(!empty($filters['status']))<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <div style="min-width:170px"><label class="form-label mb-1" for="fCity">المركز</label>
          <select id="fCity" name="city" class="form-select">
            <option value="">كل المراكز</option>
            @foreach(\App\Support\Cities::LABELS as $key => $label)<option value="{{ $key }}" @selected(($filters['city'] ?? null) === $key)>{{ $label }}</option>@endforeach
          </select></div>
        <div class="grow"><label class="form-label mb-1" for="fQ">بحث</label><input id="fQ" name="q" class="form-control" value="{{ $filters['q'] ?? '' }}" placeholder="رقم الرحلة، اسم الراكب أو الكابتن، أو اسم المكان"></div>
        <div class="d-flex gap-2"><button class="wg-btn-primary" type="submit"><i class="fa-solid fa-filter"></i> تصفية</button>
          @if($filtersActive)<a class="wg-btn-ghost" href="{{ route('rides.index') }}">مسح</a>@endif</div>
      </form>

      <div class="wg-table-wrap">
        <div class="table-responsive">
          <div class="table-scroll"><table class="table table-hover align-middle">
            <thead><tr><th>الرحلة</th><th>الراكب / الكابتن</th><th>المسار</th><th>المسافة</th><th>الأجرة</th><th>عمولة</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
              @forelse($rides as $ride)
              <tr>
                <td><strong>#WG-{{ $ride->id }}</strong><small class="d-block wg-muted">{{ $ride->city_label }} · {{ $ride->created_at?->diffForHumans() }}</small></td>
                <td><b>{{ $ride->user->name ?? '—' }}</b><small class="d-block wg-muted">{{ $ride->driver->name ?? 'لم يُسند بعد' }}</small></td>
                <td style="max-width:260px"><span class="d-block text-truncate">{{ $ride->pickup_point }}</span><small class="d-block wg-muted text-truncate">إلى {{ $ride->dropoff_point }}</small></td>
                <td>{{ number_format($ride->distance_km, 1) }} كم @if($ride->route_provider === 'estimate')<i class="fa-solid fa-circle-info wg-muted" title="مسافة تقريبية: تعذّر حساب المسار الطريقي وقت الطلب"></i>@endif</td>
                <td>{{ number_format($ride->fare_egp, 2) }}</td>
                <td class="text-success">{{ number_format($ride->platform_fee_egp ?? 0, 2) }}</td>
                <td><span class="wg-pill" data-s="{{ $ride->stage }}">{{ $short[$ride->stage] ?? $ride->status }}</span></td>
                <td>
                  @if(in_array($ride->status, ['pending', 'accepted']))
                    <form action="{{ route('rides.status', $ride) }}" method="POST" data-confirm="إلغاء الرحلة #WG-{{ $ride->id }}؟ سيتم إخطار الراكب والكابتن." data-confirm-danger="1" data-confirm-ok="إلغاء الرحلة">@csrf @method('PATCH')<input type="hidden" name="status" value="cancelled"><button class="wg-btn-danger" style="padding:4px 10px;font-size:12px">إلغاء</button></form>
                  @endif
                </td>
              </tr>
              @empty
              <tr><td colspan="8"><div class="wg-empty"><div class="ico"><i class="fa-solid fa-route"></i></div><b>{{ $filtersActive ? 'لا توجد رحلات مطابقة' : 'لا توجد رحلات بعد' }}</b>{{ $filtersActive ? 'جرّب تغيير الحالة أو المركز أو نص البحث.' : 'الوادي هادي دلوقتي — أول ما حد يطلب رحلة هتلاقيها هنا على طول.' }}</div></td></tr>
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
          <thead><tr><th>الكابتن</th><th>المركز</th><th>الاتصال</th><th>التحقق</th><th>المستندات</th><th>الرحلات</th><th>الأرباح</th><th>إجراء</th></tr></thead>
          <tbody>
            @forelse($drivers as $driver)
            <tr>
              <td><b>{{ $driver->name }}</b><small class="d-block wg-muted">{{ $driver->phone }} · {{ $driver->vehicle_details ?: 'بدون بيانات مركبة' }}</small></td>
              <td>{{ \App\Support\Cities::label($driver->city) }}</td>
              <td>@if($driver->isLive())<span class="wg-pill" data-s="online">متصل</span>@else<span class="wg-pill" data-s="offline">غير متصل</span>@endif</td>
              <td><span class="wg-pill" data-s="{{ $driver->verification_status }}">{{ ['pending' => 'قيد المراجعة', 'approved' => 'معتمد', 'rejected' => 'مرفوض'][$driver->verification_status] ?? $driver->verification_status }}</span></td>
              <td class="small">
                <div class="wg-docthumbs">
                @foreach(['avatar' => ['avatar_path', 'الصورة الشخصية'], 'front' => ['id_front_path', 'البطاقة (أمام)'], 'back' => ['id_back_path', 'البطاقة (خلف)'], 'license' => ['license_document_path', 'الرخصة']] as $side => [$col, $lbl])
                  @if($driver->{$col})<a href="{{ route('admin.drivers.documents', [$driver, $side]) }}" target="_blank" rel="noopener" title="{{ $lbl }}"><img src="{{ route('admin.drivers.documents', [$driver, $side]) }}" alt="{{ $lbl }}" loading="lazy" onerror="this.replaceWith(document.createTextNode(this.alt))"></a>@endif
                @endforeach
                </div>
                @if(!$driver->avatar_path && !$driver->id_front_path && !$driver->id_back_path && !$driver->license_document_path)<span class="wg-muted">لا توجد</span>@endif
                @if($driver->rating_count ?? false)<div class="wg-muted mt-1"><i class="fa-solid fa-star" style="color:#e0a526"></i> {{ number_format($driver->rating_avg, 1) }} ({{ $driver->rating_count }})</div>@endif
              </td>
              <td>{{ $driver->driven_rides_count }}</td>
              <td>{{ number_format($driver->total_driver_earnings ?? 0, 2) }} ج.م</td>
              <td>
                @if($driver->verification_status === 'pending')
                  <button type="button" class="wg-btn-primary" style="padding:4px 12px;font-size:12px" data-bs-toggle="modal" data-bs-target="#review{{ $driver->id }}"><i class="fa-solid fa-id-card-clip"></i> مراجعة واعتماد</button>
                @else <span class="wg-muted">—</span> @endif
              </td>
            </tr>
            @empty
            <tr><td colspan="8"><div class="wg-empty"><div class="ico"><i class="fa-solid fa-id-card"></i></div><b>لا يوجد كباتن مسجلون</b>سيظهر الكباتن هنا بعد تسجيلهم.</div></td></tr>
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
            <p class="wg-muted small mb-3">قارن الصورة الشخصية بصورة بطاقة الرقم القومي واسم صاحب الرخصة قبل الاعتماد. لا يتم اعتماد أي كابتن قبل مطابقة الصور.</p>
            <div class="row g-3">
              @foreach(['avatar' => ['avatar_path', 'الصورة الشخصية'], 'front' => ['id_front_path', 'البطاقة (أمام)'], 'back' => ['id_back_path', 'البطاقة (خلف)'], 'license' => ['license_document_path', 'رخصة القيادة']] as $side => [$col, $lbl])
              <div class="col-6 col-lg-3">
                <div class="wg-docbox">
                  <div class="wg-docbox-title">{{ $lbl }}</div>
                  @if($driver->{$col})
                    <a href="{{ route('admin.drivers.documents', [$driver, $side]) }}" target="_blank" rel="noopener"><img src="{{ route('admin.drivers.documents', [$driver, $side]) }}" alt="{{ $lbl }}" loading="lazy" onerror="this.replaceWith(document.createTextNode('الملف ليس صورة، افتحه في تبويب جديد'))"></a>
                  @else
                    <div class="wg-docbox-missing">غير مرفوع</div>
                  @endif
                </div>
              </div>
              @endforeach
            </div>
            <div class="row g-2 mt-3 small">
              <div class="col-md-4"><span class="wg-muted">الرقم القومي:</span> {{ $driver->national_id ?: '—' }}</div>
              <div class="col-md-4"><span class="wg-muted">رقم الرخصة:</span> {{ $driver->driving_license ?: '—' }}</div>
              <div class="col-md-4"><span class="wg-muted">تاريخ الميلاد:</span> {{ $driver->date_of_birth?->format('Y-m-d') ?: '—' }}</div>
            </div>
          </div>
          <div class="modal-footer justify-content-between">
            <form action="{{ route('admin.drivers.reject', $driver->id) }}" method="POST" data-confirm="رفض طلب هذا الكابتن؟ سيصل إشعار بالرفض." data-confirm-danger="1" data-confirm-ok="رفض الطلب">@csrf<button class="wg-btn-danger">رفض</button></form>
            <form action="{{ route('admin.drivers.approve', $driver->id) }}" method="POST">@csrf<button class="wg-btn-primary"><i class="fa-solid fa-circle-check"></i> الصور متطابقة، اعتماد الكابتن</button></form>
          </div>
        </div></div>
      </div>
      @endforeach
    </div>

    {{-- Passengers --}}
    <div class="tab-pane fade" id="passengersTab">
      <div class="wg-table-wrap"><div class="table-responsive">
        <div class="table-scroll"><table class="table table-hover align-middle">
          <thead><tr><th>الاسم</th><th>الهاتف</th><th>المركز</th><th>الرحلات</th><th>تاريخ التسجيل</th></tr></thead>
          <tbody>
            @forelse($passengers as $p)
            <tr><td><b>{{ $p->name }}</b></td><td>{{ $p->phone }}</td><td>{{ \App\Support\Cities::label($p->city) }}</td><td>{{ $p->rides_count }}</td><td>{{ $p->created_at?->format('Y-m-d') }}</td></tr>
            @empty
            <tr><td colspan="5"><div class="wg-empty"><div class="ico"><i class="fa-solid fa-users"></i></div><b>لا يوجد ركاب</b></div></td></tr>
            @endforelse
          </tbody>
        </table></div>
      </div></div>
    </div>

    {{-- Pricing --}}
    <div class="tab-pane fade" id="pricingTab">
      <form method="POST" action="{{ route('admin.pricing.update') }}" class="row g-3">
        @csrf @method('PUT')
        <div class="col-md-3"><label class="form-label">الأجرة الأساسية (ج.م)</label><input type="number" step="0.01" class="form-control" name="base_fare_egp" value="{{ $settings->base_fare_egp }}" required></div>
        <div class="col-md-3"><label class="form-label">لكل كم (ج.م)</label><input type="number" step="0.01" class="form-control" name="per_km_egp" value="{{ $settings->per_km_egp }}" required></div>
        <div class="col-md-3"><label class="form-label">الحد الأدنى (ج.م)</label><input type="number" step="0.01" class="form-control" name="minimum_fare_egp" value="{{ $settings->minimum_fare_egp }}" required></div>
        <div class="col-md-3"><label class="form-label">بين المراكز: أساسي (ج.م)</label><input type="number" step="0.01" class="form-control" name="intercity_base_egp" value="{{ $settings->intercity_base_egp ?? 150 }}" required><div class="small wg-muted mt-1">سعر البداية لرحلة بين مركزين (سفر)</div></div>
        <div class="col-md-3"><label class="form-label">بين المراكز: لكل كم (ج.م)</label><input type="number" step="0.01" class="form-control" name="intercity_per_km_egp" value="{{ $settings->intercity_per_km_egp ?? 4.5 }}" required><div class="small wg-muted mt-1">تُضاف على الأساسي لكل كيلومتر</div></div>
        <div class="col-md-3"><label class="form-label">عمولة المنصة %</label><input type="number" step="0.1" max="30" class="form-control" name="commission_rate" value="{{ $settings->commission_rate }}" required><small class="wg-muted">الحد الأقصى 30%.</small></div>
        <div class="col-md-3"><label class="form-label">رسوم الإلغاء بعد قبول الكابتن (ج.م)</label><input type="number" step="0.5" min="0" max="100" class="form-control" name="cancellation_fee_egp" value="{{ $settings->cancellation_fee_egp }}" required></div>
        <div class="col-12"><button class="wg-btn-primary"><i class="fa-solid fa-floppy-disk"></i> حفظ إعدادات التسعير</button> <span class="wg-sub me-2">تُطبّق القيم الجديدة على الطلبات القادمة فقط.</span></div>
      </form>
    </div>

    {{-- Promo codes --}}
    <div class="tab-pane fade" id="promosTab">
      @if($errors->has('promo'))<div class="alert alert-danger small">{{ $errors->first('promo') }}</div>@endif
      <form method="POST" action="{{ route('admin.promos.store') }}" class="row g-2 mb-4 align-items-end">@csrf
        <div class="col-md-3"><label class="form-label">الكود</label><input class="form-control" name="code" placeholder="WELCOME" required maxlength="32" style="text-transform:uppercase"></div>
        <div class="col-md-2"><label class="form-label">النوع</label><select class="form-select" name="type"><option value="percent">نسبة %</option><option value="fixed">مبلغ ثابت ج.م</option></select></div>
        <div class="col-md-2"><label class="form-label">القيمة</label><input type="number" step="0.5" min="1" max="100" class="form-control" name="value" required></div>
        <div class="col-md-2"><label class="form-label">أقصى استخدام</label><input type="number" min="1" class="form-control" name="max_uses" placeholder="بلا حد"></div>
        <div class="col-md-2"><label class="form-label">ينتهي في</label><input type="date" class="form-control" name="expires_at"></div>
        <div class="col-md-1"><button class="wg-btn-primary w-100">حفظ</button></div>
      </form>
      <div class="table-responsive"><div class="table-scroll"><table class="table align-middle"><thead><tr><th>الكود</th><th>الخصم</th><th>الاستخدام</th><th>الانتهاء</th><th>الحالة</th><th></th></tr></thead><tbody>
        @forelse($promos as $promo)
        <tr><td><b>{{ $promo->code }}</b></td><td>{{ $promo->label() }}</td><td>{{ $promo->used_count }}{{ $promo->max_uses ? ' / ' . $promo->max_uses : '' }}</td><td>{{ $promo->expires_at?->format('Y-m-d') ?? '—' }}</td>
          <td><span class="wg-pill" data-s="{{ $promo->is_active ? 'approved' : 'rejected' }}">{{ $promo->is_active ? 'فعّال' : 'موقوف' }}</span></td>
          <td><form method="POST" action="{{ route('admin.promos.toggle', $promo) }}">@csrf<button class="wg-btn-ghost" style="padding:3px 10px">{{ $promo->is_active ? 'إيقاف' : 'تفعيل' }}</button></form></td></tr>
        @empty
        <tr><td colspan="6" class="wg-muted">لا توجد أكواد بعد.</td></tr>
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
          <div class="small mt-2">المركز: {{ number_format($zone->center_lat, 4) }}, {{ number_format($zone->center_lng, 4) }}</div>
          <button type="button" class="wg-btn-soft mt-2 zone-fly-btn" data-zone="{{ $zone->slug }}"><i class="fa-solid fa-location-crosshairs"></i> عرض على الخريطة</button>
        </div></div>
        @empty
        <div class="col-12"><div class="wg-empty"><div class="ico"><i class="fa-solid fa-map"></i></div><b>لم تُحمَّل المناطق</b>شغّل: <code>php artisan db:seed --class=ZoneSeeder</code></div></div>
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
  await WG.googleMap.ready();
  const GOOGLE = false;
  const ZONES = @json($zonesJs);
  const bySlug = Object.fromEntries(ZONES.map((z) => [z.slug, z]));
  const $ = (id) => document.getElementById(id);
  const SNAP = @json(route('admin.snapshot'));

  const map = GOOGLE ? WG.googleMap.create('adminFleetMap', { center: [25.4420, 30.5480], zoom: 12 }) : WG.map.create('adminFleetMap', { center: [25.4420, 30.5480], zoom: 12, leaflet: { minZoom: 6, maxBounds: [[22.5, 25.5], [29.5, 33.0]], maxBoundsViscosity: 0.6 } });

  window.WG.adminMap = map;
  [400, 1500, 3500].forEach((t) => setTimeout(() => { try { map.invalidateSize(); } catch (e) {} }, t));
  window.addEventListener('resize', () => { try { map.invalidateSize(); } catch (e) {} });
  /* ---- zones + localities (static layers, drawn once) ---- */
  const zoneLayers = [];
  ZONES.forEach((z) => {
    if (!z.geojson) return;
    if (GOOGLE) { WG.googleMap.geoJson(map, z.geojson, {color:'#ffd489',weight:2,fillColor:'#ffd489',fillOpacity:.10}); return; }
    const layer = L.geoJSON(z.geojson, { style: { color: '#ffd489', weight: 2, opacity: .9, fillColor: '#ffd489', fillOpacity: 0.10 } })
      .bindTooltip(z.name, { sticky: true }).addTo(map);
    zoneLayers.push(layer);
  });
  // Open on the oases, not on all of Egypt: fit the zones but never zoom further out than 9.
  // Stay on Kharga city on load: a living city map, not a continent. The zone chips fly elsewhere.
  /* ---- passengers (person markers): waiting for / being picked up by a captain ---- */
  const peopleLayer = L.layerGroup().addTo(map), people = new Map();
  let ridesById = new Map(), selected = null, driversById = new Map();
  const riderTip = (p) => '<b>' + WG.esc(p.name || 'راكب') + '</b><div class="tip-sub">' + WG.esc(p.stage_label || '') + '</div><div class="tip-row"><i class="fa-solid fa-circle" style="color:#22c55e"></i> ' + WG.esc(p.pickup_point || '—') + '</div>' + (p.dropoff_point ? '<div class="tip-row"><i class="fa-solid fa-flag-checkered" style="color:#f5b942"></i> ' + WG.esc(p.dropoff_point) + '</div>' : '') + (p.driver ? '<div class="tip-row"><i class="fa-solid fa-car-side" style="color:#4285f4"></i> ' + WG.esc(p.driver) + '</div>' : '') + '<div class="tip-row tip-safe"><i class="fa-solid fa-shield-halved" style="color:#34a853"></i> ' + @json(__('أمان الرحلة')) + ': ' + (p.shared ? @json(__('الرحلة متشاركة مع الأهل')) : @json(__('لم تتم مشاركة الرحلة'))) + '</div>' + '<div class="tip-row tip-safe"><i class="fa-solid fa-location-crosshairs" style="color:#34a853"></i> GPS: ' + (p.live ? @json(__('مباشر')) : @json(__('غير مفعّل'))) + '</div>';
  const renderPeople = (list) => {
    const ids = new Set(); ridesById = new Map();
    list.forEach((p) => {
      const id = String(p.id); ids.add(id); ridesById.set(id, p);
      let m = people.get(id);
      if (!m) {
        m = L.marker([p.lat, p.lng], { icon: WG.map.personIcon(p.stage), zIndexOffset: 300, keyboard: false }).addTo(peopleLayer); m._stage = p.stage; people.set(id, m);
        m.bindTooltip(() => riderTip(ridesById.get(id) || p), { direction: 'top', offset: [0, -4], className: 'wg-tip', opacity: 1 });
        m.on('click', () => selectRide(id));
      } else { m.setLatLng([p.lat, p.lng]); if (m._stage !== p.stage) { m.setIcon(WG.map.personIcon(p.stage)); m._stage = p.stage; } }
    });
    for (const [id, m] of people) if (!ids.has(id)) { peopleLayer.removeLayer(m); people.delete(id); }
    if (selected && !ridesById.has(selected)) clearSel();
  };

  /* ---- selection: yellow leg captain -> rider, blue leg rider -> destination ---- */
  const legLayer = L.layerGroup().addTo(map);
  const geomById = new Map();
  let legTimer = 0, legKey = '';
  const osrm = async (a, b) => {
    try {
      const r = await fetch('https://router.project-osrm.org/route/v1/driving/' + a[1] + ',' + a[0] + ';' + b[1] + ',' + b[0] + '?overview=full&geometries=geojson');
      const j = await r.json(); return j.routes && j.routes[0] ? j.routes[0].geometry : null;
    } catch (e) { return null; }
  };
  const drawLegs = async () => {
    legLayer.clearLayers();
    const p = selected && ridesById.get(selected); if (!p) return;
    const pick = p.pickup, drop = p.dropoff, cap = p.driver_id ? driversById.get(String(p.driver_id)) : null;
    const key = selected + ':' + (cap ? cap.lat.toFixed(4) + cap.lng.toFixed(4) : '');
    legKey = key;
    // blue: rider trip leg
    const g = geomById.get(selected);
    if (g) L.geoJSON(g, { style: { color: '#4285f4', weight: 6, opacity: .92, lineCap: 'round' }, interactive: false }).addTo(legLayer);
    else if (drop) L.polyline([pick, drop], { color: '#4285f4', weight: 5, opacity: .8, dashArray: '2 9', lineCap: 'round' }).addTo(legLayer);
    if (drop) L.marker(drop, { icon: WG.map.pin('dropoff', 'B'), interactive: false }).addTo(legLayer);
    // yellow: captain heading to the rider
    if (cap) {
      const y = await osrm([cap.lat, cap.lng], pick);
      if (legKey !== key) return;
      if (y) L.geoJSON(y, { style: { color: '#fbbc04', weight: 6, opacity: .95, lineCap: 'round' }, interactive: false }).addTo(legLayer);
      else L.polyline([[cap.lat, cap.lng], pick], { color: '#fbbc04', weight: 5, opacity: .9, dashArray: '2 9', lineCap: 'round' }).addTo(legLayer);
    }
  };
  const clearSel = () => { selected = null; legKey = ''; legLayer.clearLayers(); document.querySelectorAll('.wg-rpin.sel').forEach((e) => e.classList.remove('sel')); };
  const selectRide = (id) => {
    id = String(id); if (!ridesById.has(id)) return;
    selected = id; drawLegs();
    document.querySelectorAll('.wg-rpin.sel').forEach((e) => e.classList.remove('sel'));
    const m = people.get(id); const el = m && m.getElement(); if (el) el.querySelector('.wg-rpin').classList.add('sel');
    const p = ridesById.get(id); const pts = [p.pickup]; if (p.dropoff) pts.push(p.dropoff); const cap = p.driver_id ? driversById.get(String(p.driver_id)) : null; if (cap) pts.push([cap.lat, cap.lng]);
    map.flyToBounds(L.latLngBounds(pts), { padding: [70, 70], maxZoom: 15, duration: .8 });
  };
  map.on('click', clearSel);
  clearInterval(legTimer); legTimer = setInterval(() => { if (selected) drawLegs(); }, 15000);

  /* ---- road routes of active rides (polylines) ---- */
  const routeLayer = L.layerGroup().addTo(map), routeLines = new Map();
  const routeStyle = (stage) => stage === 'on_trip' ? { color: '#f5b942', weight: 5, opacity: .9 } : stage === 'searching' ? { color: '#8aa0bd', weight: 3, opacity: .7, dashArray: '6 8' } : { color: '#38bdf8', weight: 4, opacity: .85 };
  const renderRoutes = (list) => {
    const ids = new Set();
    list.forEach((r) => {
      const id = String(r.id); ids.add(id); geomById.set(id, r.geometry);
      const style = routeStyle(r.stage);
      let l = routeLines.get(id);
      if (!l) { l = L.geoJSON(r.geometry, { style, interactive: false }).addTo(routeLayer); l._stage = r.stage; routeLines.set(id, l); }
      else if (l._stage !== r.stage) { l.setStyle(style); l._stage = r.stage; }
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
      : '<div class="wg-empty py-3"><div class="ico"><i class="fa-solid fa-coins"></i></div><b>لا توجد رحلات مكتملة بعد</b></div>';
  };

  /* ---- fleet: stable markers, created once, moved smoothly ---- */
  const stateLabel = { online: ['online', 'متصل'], busy: ['busy', 'في رحلة'], offline: ['offline', 'غير متصل'] };
  const fleet = new (GOOGLE ? WG.googleMap.Fleet : WG.map.Fleet)(map, {
    duration: 5500, // slightly under the 6s poll so motion looks continuous
    tip: (d) => '<b>' + WG.esc(d.name) + '</b>' + (d.ride ? '<div class="tip-sub">' + @json(__('في الطريق إلى')) + ' ' + WG.esc(d.ride.rider || '—') + '</div><div class="tip-row"><i class="fa-solid fa-circle" style="color:#22c55e"></i> ' + WG.esc(d.ride.from || '—') + '</div><div class="tip-row"><i class="fa-solid fa-flag-checkered" style="color:#f5b942"></i> ' + WG.esc(d.ride.to || '—') + '</div><div class="tip-row tip-safe"><i class="fa-solid fa-shield-halved" style="color:#34a853"></i> ' + (d.ride.shared ? @json(__('الرحلة متشاركة مع الأهل')) : @json(__('لم تتم مشاركة الرحلة'))) + '</div>' : '<div class="tip-sub">' + (d.online ? @json(__('متاح الآن')) : @json(__('غير متصل'))) + '</div>'),
    onPick: (d) => { if (d.ride) selectRide(d.ride.id); },
    popup: (d) => {
      const st = d.online ? (d.busy ? 'busy' : 'online') : 'offline';
      return '<strong>' + WG.esc(d.name) + '</strong><br>' + WG.esc(WG.cityLabel(d.city)) + '<br><span class="wg-pill" data-s="' + stateLabel[st][0] + '">' + stateLabel[st][1] + '</span>'
        + (d.vehicle ? '<br>' + WG.esc(d.vehicle) : '') + (d.updated_at ? '<br><small class="wg-muted">آخر موقع ' + WG.fmt.time(d.updated_at) + '</small>' : '');
    },
  });

  let currentZone = 'all', lastFleet = [];

  const renderFleetList = () => {
    const rows = lastFleet.filter((d) => currentZone === 'all' || d.zone === currentZone).sort((a, b) => (b.online - a.online) || a.name.localeCompare(b.name, 'ar'));
    $('fleetCount').textContent = rows.filter((d) => d.online).length + ' متصل / ' + rows.length;
    $('fleetList').innerHTML = rows.length ? rows.map((d) => {
      const st = d.online ? (d.busy ? 'busy' : 'online') : 'offline';
      return '<div class="wg-fleet-row" data-id="' + d.id + '"><div><b class="small">' + WG.esc(d.name) + '</b><div class="wg-sub" style="font-size:12px">' + WG.esc(WG.cityLabel(d.city)) + '</div></div><span class="wg-pill" data-s="' + stateLabel[st][0] + '">' + stateLabel[st][1] + '</span></div>';
    }).join('') : '<div class="wg-empty py-3"><div class="ico"><i class="fa-solid fa-car-side"></i></div><b>لا يوجد كباتن على الخريطة</b>سيظهر الكابتن عند تفعيله الاتصال ومشاركة موقعه.</div>';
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
      $('liveBadge').dataset.s = 'offline'; $('liveBadge').textContent = 'منقطع';
      return;
    }
    const { stats, fleet: drivers, incoming, passengers: waiting = [], money = [], routes = [] } = r.data;
    renderPeople(waiting); renderMoney(money); renderRoutes(routes);
    lastFleet = drivers; driversById = new Map(drivers.map((d) => [String(d.id), d]));
    drivers.forEach((d) => fleet.upsert(d));
    fleet.prune(new Set(drivers.map((d) => String(d.id))));
    renderFleetList();

    // zone counts (live captains per zone)
    const counts = { all: drivers.filter((d) => d.online).length };
    ZONES.forEach((z) => { counts[z.slug] = drivers.filter((d) => d.online && d.zone === z.slug).length; });
    document.querySelectorAll('[data-zone-count]').forEach((el) => { el.textContent = counts[el.dataset.zoneCount] ?? 0; });

    Object.entries(stats).forEach(([k, v]) => setKpi(k, v, ['platform_revenue', 'gross', 'driver_payouts'].includes(k)));
    document.querySelector('[data-kpi-hint="captains"]').textContent = 'من ' + WG.fmt.int(stats.approved) + ' كابتن معتمد';

    $('incomingCount').textContent = incoming.length;
    $('incomingList').innerHTML = incoming.length ? incoming.map((i) => '<div class="wg-fleet-row" style="cursor:default"><div style="min-width:0"><b class="small">#WG-' + i.id + ' · ' + WG.esc(i.city) + '</b><div class="wg-sub text-truncate" style="font-size:12px">' + WG.esc(i.pickup_point) + '</div></div><div class="text-end small"><b>' + WG.fmt.egp(i.fare_egp) + '</b><div class="wg-sub" style="font-size:11px">' + WG.esc(i.age || '') + '</div></div></div>').join('')
      : '<div class="wg-empty py-3"><div class="ico"><i class="fa-regular fa-circle-check"></i></div><b>لا طلبات معلّقة</b></div>';

    const t = new Date();
    chip.textContent = 'آخر تحديث ' + WG.fmt.time(t) + ' · ' + counts.all + ' كابتن متصل · ' + waiting.length + ' راكب ينتظر';
    $('opsLastUpdate').textContent = WG.fmt.time(t);
    $('liveBadge').dataset.s = 'online'; $('liveBadge').textContent = 'مباشر';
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
@endsection
