{{-- The reports the admin exports. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('التقارير'))
@section('content')
@php
  $ar = fn ($n) => \App\Support\Digits::ar((string) $n);
  $money = fn ($n) => \App\Support\Digits::ar(number_format((float) $n, 0));
  $days = array_keys($series);
  $peak = collect($series)->max('rides') ?: 0;
@endphp
<div class="wg-page-head wg-report-head">
  <div>
    <h1 class="wg-title">{{ __('التقارير') }}</h1>
    <p class="wg-sub mb-0">{{ __('من') }} {{ $ar($from->copy()->setTimezone(\App\Support\Dates::TZ)->format('d/m/Y')) }} {{ __('إلى') }} {{ $ar($to->copy()->setTimezone(\App\Support\Dates::TZ)->format('d/m/Y')) }} · {{ $ar(count($days)) }} {{ __('يوم') }}</p>
  </div>
  <form method="GET" class="wg-report-filter">
    <div class="wg-report-filter-row">
      <input type="text" name="from" inputmode="numeric" placeholder="{{ __('يوم/شهر/سنة') }}" class="form-control" value="{{ $ar($from->copy()->setTimezone(\App\Support\Dates::TZ)->format('d/m/Y')) }}" aria-label="{{ __('من تاريخ') }}">
      <span class="wg-muted">←</span>
      <input type="text" name="to" inputmode="numeric" placeholder="{{ __('يوم/شهر/سنة') }}" class="form-control" value="{{ $ar($to->copy()->setTimezone(\App\Support\Dates::TZ)->format('d/m/Y')) }}" aria-label="{{ __('إلى تاريخ') }}">
      <button class="wg-btn-soft">{{ __('عرض') }}</button>
    </div>
    <div class="wg-report-filter-row">
      <button class="wg-btn-primary" name="format" value="xlsx"><i class="fa-solid fa-file-excel"></i> {{ __('تصدير إكسل') }}</button>
      <button class="wg-btn-soft" name="format" value="csv"><i class="fa-solid fa-file-csv"></i> {{ __('تصدير CSV') }}</button>
    </div>
  </form>
</div>

<section class="wg-kpis" aria-label="{{ __('الأرقام الأساسية') }}">
  @foreach([
    ['كل الرحلات', $ar($total), __('رحلة'), ''],
    ['مكتملة', $ar($completed), __('رحلة'), $total ? $ar(round($completed / max(1, $total) * 100)).'٪ '.__('من الإجمالي') : ''],
    ['ملغية', $ar($cancelled), __('رحلة'), ''],
    ['الإيراد', $money($revenue), __('ج.م'), __('من الرحلات المكتملة')],
    ['إكراميات', $money($tips), __('ج.م'), ''],
    ['حجوزات المواقف', $ar($bookingsTotal), __('حجز'), $money($bookingRevenue).' '.__('ج.م')],
  ] as [$label, $value, $unit, $note])
    <div class="wg-kpi-tile">
      <div class="wg-kpi-label">{{ __($label) }}</div>
      <div class="wg-kpi-value">{{ $value }} <span class="wg-kpi-unit">{{ $unit }}</span></div>
      @if($note)<div class="wg-kpi-note">{{ $note }}</div>@endif
    </div>
  @endforeach
</section>

<div class="wg-report-grid">
  <section class="wg-card wg-chart-card wg-chart-wide">
    <header class="wg-chart-head">
      <h2>{{ __('الرحلات والإيراد يوم بيوم') }}</h2>
      <p>{{ __('الأعمدة: عدد الرحلات · الخط: الإيراد بالجنيه') }}</p>
    </header>
    @if($total || array_sum(array_column($series, 'rides')))
      <div class="wg-chart-box wg-chart-tall"><canvas id="wgChartSeries" aria-label="{{ __('الرحلات والإيراد يوم بيوم') }}" role="img"></canvas></div>
    @else
      <p class="wg-chart-empty">{{ __('مفيش رحلات في الفترة دي') }}</p>
    @endif
  </section>

  <section class="wg-card wg-chart-card">
    <header class="wg-chart-head">
      <h2>{{ __('حالة الرحلات') }}</h2>
      <p>{{ __('عدد الرحلات في كل حالة') }}</p>
    </header>
    @if($total)
      <div class="wg-chart-box"><canvas id="wgChartStatus" aria-label="{{ __('حالة الرحلات') }}" role="img"></canvas></div>
    @else
      <p class="wg-chart-empty">{{ __('مفيش رحلات في الفترة دي') }}</p>
    @endif
  </section>

  <section class="wg-card wg-chart-card">
    <header class="wg-chart-head">
      <h2>{{ __('الرحلات حسب المدينة') }}</h2>
      <p>{{ __('عدد الرحلات، وأعلاها فوق') }}</p>
    </header>
    @if($byCity->count())
      <div class="wg-chart-box"><canvas id="wgChartCity" aria-label="{{ __('الرحلات حسب المدينة') }}" role="img"></canvas></div>
    @else
      <p class="wg-chart-empty">{{ __('مفيش رحلات في الفترة دي') }}</p>
    @endif
  </section>

  <section class="wg-card wg-chart-card">
    <header class="wg-chart-head">
      <h2>{{ __('حجوزات المواقف يوم بيوم') }}</h2>
      <p>{{ __('الأعمدة: الحجوزات · الخط: قيمة المقاعد بالجنيه') }}</p>
    </header>
    @if($bookingsTotal)
      <div class="wg-chart-box"><canvas id="wgChartBookings" aria-label="{{ __('حجوزات المواقف يوم بيوم') }}" role="img"></canvas></div>
    @else
      <p class="wg-chart-empty">{{ __('مفيش حجوزات مراكز في الفترة دي') }}</p>
    @endif
  </section>

  <section class="wg-card wg-chart-card">
    <header class="wg-chart-head">
      <h2>{{ __('الحجوزات حسب الخط') }}</h2>
      <p>{{ __('عدد الحجوزات على كل خط') }}</p>
    </header>
    @if($byLine->count())
      <div class="wg-chart-box"><canvas id="wgChartLine" aria-label="{{ __('الحجوزات حسب الخط') }}" role="img"></canvas></div>
    @else
      <p class="wg-chart-empty">{{ __('مفيش حجوزات مراكز في الفترة دي') }}</p>
    @endif
  </section>

  <section class="wg-card wg-chart-card">
    <header class="wg-chart-head">
      <h2>{{ __('حسب نوع الرحلة') }}</h2>
      <p>{{ __('الرحلات المكتملة على كل نوع') }}</p>
    </header>
    @if($byType->count())
      <div class="wg-chart-box"><canvas id="wgChartType" aria-label="{{ __('حسب نوع الرحلة') }}" role="img"></canvas></div>
    @else
      <p class="wg-chart-empty">{{ __('مفيش رحلات مكتملة') }}</p>
    @endif
  </section>

  <section class="wg-card wg-chart-card">
    <header class="wg-chart-head">
      <h2>{{ __('المدفوعات حسب الوسيلة') }}</h2>
      <p>{{ __('المبلغ المحصّل:') }} <b>{{ $money($collected) }}</b> {{ __('ج.م') }}@if($refunded > 0) · {{ __('مرتجع:') }} <b>{{ $money($refunded) }}</b> {{ __('ج.م') }}@endif</p>
    </header>
    @if($payByMethod->count())
      <div class="wg-chart-box"><canvas id="wgChartPay" aria-label="{{ __('المدفوعات حسب الوسيلة') }}" role="img"></canvas></div>
    @else
      <p class="wg-chart-empty">{{ __('مفيش مدفوعات في الفترة دي') }}</p>
    @endif
  </section>
</div>

<div class="wg-report-lists">
  <section class="wg-card">
    <h2 class="wg-chart-title">{{ __('حالة الحجوزات') }}</h2>
    @forelse($bookingStatus as $k => $n)
      <div class="wg-report-line"><span>{{ $k ?: __('غير محدد') }}</span><b>{{ $ar($n) }}</b></div>
    @empty
      <p class="wg-chart-empty">{{ __('مفيش حجوزات') }}</p>
    @endforelse
    <h2 class="wg-chart-title mt-3">{{ __('حالة المدفوعات') }}</h2>
    @forelse($payByStatus as $k => $r)
      <div class="wg-report-line"><span>{{ $k }}</span><b>{{ $ar($r['n']) }} · {{ $money($r['sum']) }} {{ __('ج.م') }}</b></div>
    @empty
      <p class="wg-chart-empty">{{ __('مفيش مدفوعات') }}</p>
    @endforelse
  </section>
  <section class="wg-card">
    <h2 class="wg-chart-title">{{ __('أسباب الإلغاء') }}</h2>
    @forelse($reasons as $k => $n)
      <div class="wg-report-line"><span>{{ __(\App\Models\Ride::CANCEL_REASONS[$k] ?? $k) }}</span><b>{{ $ar($n) }}</b></div>
    @empty
      <p class="wg-chart-empty">{{ $cancelled > 0 ? __('مفيش أسباب مسجلة للإلغاء') : __('مفيش إلغاءات') }}</p>
    @endforelse
    <h2 class="wg-chart-title mt-3">{{ __('أكتر الكباتن رحلات') }}</h2>
    @forelse($top as $r)
      <div class="wg-report-line"><span>{{ $r['name'] }}</span><b>{{ $ar($r['n']) }} · {{ $money($r['sum']) }}</b></div>
    @empty
      <p class="wg-chart-empty">—</p>
    @endforelse
  </section>
</div>
@endsection

@section('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
(function () {
  var cs = getComputedStyle(document.body);
  var ink = cs.getPropertyValue('--ds-ink').trim() || '#141416';
  var muted = cs.getPropertyValue('--ds-muted').trim() || '#6a6a73';
  var hair = cs.getPropertyValue('--ds-hair').trim() || 'rgba(0,0,0,.10)';
  var green = cs.getPropertyValue('--ds-accent').trim() || '#f0873a';
  var gold = cs.getPropertyValue('--ds-gold').trim() || '#c08a2a';
  var red = cs.getPropertyValue('--ds-danger').trim() || '#c85a4f';
  var ar = function (v) { return String(v); };
  var money = function (v) { return ar(Number(v).toLocaleString('en-US')); };
  if (!window.Chart) { return; }
  Chart.defaults.font.family = 'Cairo, system-ui, sans-serif';
  Chart.defaults.font.size = 11;
  Chart.defaults.color = muted;
  var base = { maintainAspectRatio: false, animation: { duration: 700 }, plugins: { legend: { labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, padding: 12 } } } };
  var series = @json($series);
  var days = Object.keys(series);
  var short = days.map(function (d) { var p = d.split('-'); return ar(Number(p[2])) + '/' + ar(Number(p[1])); });

  var el = function (id) { return document.getElementById(id); };
  if (el('wgChartSeries')) new Chart(el('wgChartSeries'), {
    data: { labels: short, datasets: [
      { type: 'bar', label: @json(__('رحلات')), data: days.map(function (d) { return series[d].rides; }), backgroundColor: green + 'cc', borderRadius: 5, maxBarThickness: 22, yAxisID: 'y' },
      { type: 'line', label: @json(__('إيراد (ج.م)')), data: days.map(function (d) { return series[d].revenue; }), borderColor: gold, backgroundColor: gold, borderWidth: 2, tension: .35, pointRadius: days.length > 40 ? 0 : 2.5, yAxisID: 'y1' }
    ] },
    options: Object.assign({}, base, { interaction: { mode: 'index', intersect: false },
      scales: { x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 12 } },
        y: { beginAtZero: true, grid: { color: hair }, ticks: { precision: 0, callback: ar }, title: { display: true, text: @json(__('رحلات')) } },
        y1: { beginAtZero: true, position: 'right', grid: { display: false }, ticks: { callback: money }, title: { display: true, text: @json(__('ج.م')) } } },
      plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': ' + (c.dataset.yAxisID === 'y1' ? money(c.parsed.y) : ar(c.parsed.y)); } } } } })
  });

  var statusRows = @json($statusChart);
  var statusLabels = statusRows.map(function (r) { return r.label; });
  var statusData = statusRows.map(function (r) { return r.n; });
  var statusColors = statusRows.map(function (r) { return r.color; });
  if (el('wgChartStatus')) new Chart(el('wgChartStatus'), {
    type: 'doughnut',
    data: { labels: statusLabels, datasets: [{ data: statusData, backgroundColor: statusColors, borderColor: 'transparent', hoverOffset: 6 }] },
    options: Object.assign({}, base, { cutout: '62%', plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: function (c) { return c.label + ': ' + ar(c.parsed) + ' ' + @json(__('رحلة')); } } } } })
  });

  var cityLabels = @json($byCity->keys()->values());
  var cityData = @json($byCity->pluck('n')->values());
  if (el('wgChartCity')) new Chart(el('wgChartCity'), {
    type: 'bar',
    data: { labels: cityLabels, datasets: [{ label: @json(__('رحلات')), data: cityData, backgroundColor: green + 'cc', borderRadius: 5, maxBarThickness: 18 }] },
    options: Object.assign({}, base, { indexAxis: 'y', plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return ar(c.parsed.x) + ' ' + @json(__('رحلة')); } } } },
      scales: { x: { beginAtZero: true, grid: { color: hair }, ticks: { precision: 0, callback: ar } }, y: { grid: { display: false } } } })
  });

  if (el('wgChartBookings')) new Chart(el('wgChartBookings'), {
    data: { labels: short, datasets: [
      { type: 'bar', label: @json(__('حجوزات')), data: days.map(function (d) { return series[d].bookings; }), backgroundColor: green + 'cc', borderRadius: 5, maxBarThickness: 22, yAxisID: 'y' },
      { type: 'line', label: @json(__('قيمة المقاعد (ج.م)')), data: days.map(function (d) { return series[d].seatValue; }), borderColor: gold, backgroundColor: gold, borderWidth: 2, tension: .35, pointRadius: days.length > 40 ? 0 : 2.5, yAxisID: 'y1' }
    ] },
    options: Object.assign({}, base, { interaction: { mode: 'index', intersect: false },
      scales: { x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 12 } },
        y: { beginAtZero: true, grid: { color: hair }, ticks: { precision: 0, callback: ar }, title: { display: true, text: @json(__('حجوزات')) } },
        y1: { beginAtZero: true, position: 'right', grid: { display: false }, ticks: { precision: 0, callback: ar }, title: { display: true, text: @json(__('قيمة المقاعد')) } } },
      plugins: { legend: { position: 'bottom' } } })
  });

  var lineLabels = @json($byLine->keys()->values());
  var lineData = @json($byLine->pluck('n')->values());
  if (el('wgChartLine')) new Chart(el('wgChartLine'), {
    type: 'bar',
    data: { labels: lineLabels, datasets: [{ label: @json(__('مقاعد')), data: lineData, backgroundColor: gold + 'cc', borderRadius: 5, maxBarThickness: 18 }] },
    options: Object.assign({}, base, { indexAxis: 'y', plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return ar(c.parsed.x) + ' ' + @json(__('مقعد')); } } } },
      scales: { x: { beginAtZero: true, grid: { color: hair }, ticks: { precision: 0, callback: ar } }, y: { grid: { display: false } } } })
  });

  var typeLabels = @json($byType->keys()->map(fn ($k) => config('waygo.ride_types')[$k]['label'] ?? ['city' => __('داخل المدينة'), 'intercity' => __('بين المراكز')][$k] ?? $k)->values());
  var typeData = @json($byType->pluck('n')->values());
  if (el('wgChartType')) new Chart(el('wgChartType'), {
    type: 'bar',
    data: { labels: typeLabels, datasets: [{ label: @json(__('رحلات')), data: typeData, backgroundColor: green + 'cc', borderRadius: 5, maxBarThickness: 18 }] },
    options: Object.assign({}, base, { indexAxis: 'y', plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return ar(c.parsed.x) + ' ' + @json(__('رحلة')); } } } },
      scales: { x: { beginAtZero: true, grid: { color: hair }, ticks: { precision: 0, callback: ar } }, y: { grid: { display: false } } } })
  });

  var payLabels = @json($payByMethod->keys()->values());
  var payData = @json($payByMethod->pluck('sum')->values());
  if (el('wgChartPay')) new Chart(el('wgChartPay'), {
    type: 'doughnut',
    data: { labels: payLabels, datasets: [{ data: payData, backgroundColor: [green, gold, '#7aa7c7', red, '#9b8ec4'], borderColor: 'transparent', hoverOffset: 6 }] },
    options: Object.assign({}, base, { cutout: '62%', plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: function (c) { return c.label + ': ' + money(c.parsed) + ' ' + @json(__('ج.م')); } } } } })
  });
})();
</script>
@endsection
