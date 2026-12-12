@extends('layouts.app')
@section('title', 'WAYGO | ' . (app()->getLocale() === 'en' ? ($station->name_en ?: $station->label()) : $station->label()))
@section('content')
@php
    /* The board opens on a real day: the first day in the strip that has a car, so the rider never
       lands on an empty day and wonders whether the line is dead. */
    $weekdays = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    $en = app()->getLocale() === 'en';
    $short = $en
        ? ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']
        : ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    $nextTrip = $trips->first();
    /* A stand can have no line at all (a village with no published fare yet): the header falls back
       to the stand's own name instead of reaching into a destination that is not there. */
    $firstDest = $destinations->first();
    $headTo = $nextTrip?->route?->toStation?->label()
        ?? (is_array($firstDest) ? ($firstDest['to'] ?? null) : null)?->label()
        ?? $station->label();
    $n = fn ($v) => number_format((float) $v, fmod((float) $v, 1) ? 2 : 0);
@endphp

<header class="ds-hdr">
    <div class="ds-bar">
        <a href="{{ route('intercity.index') }}" aria-label="{{ __('كل المواقف') }}">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M15 6l-6 6 6 6"/></svg>
        </a>
        <span class="ttl">{{ __('الموقف') }}</span>
        {{-- A ticket, not three lines: the app bar right above already draws a menu button, and two
             identical glyphs a few pixels apart made riders open the menu looking for their tickets. --}}
        <a href="{{ route('intercity.bookings') }}" aria-label="{{ __('تذاكري') }}">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9a2 2 0 0 0 0 4v1a2 2 0 0 1 0 4v1a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-1a2 2 0 0 1 0-4v-1a2 2 0 0 0 0-4V8a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1z"/><path d="M14 7v10" stroke-dasharray="2 2"/></svg>
        </a>
    </div>

    {{-- The board belongs to a stand, not to one destination, so the header names the town and the
         stand instead of drawing a route between two places that are not a route. --}}
    <div class="ds-stationhead">
        <div class="ds-town">{{ \App\Support\Cities::label($station->city) }}</div>
        <div class="ds-stand">{{ $station->label() }}</div>
    </div>

    <div class="ds-hmeta">
        @if($nextTrip)
            {{-- A car that is still loading has no departure time: it leaves when it fills. --}}
            @if($nextTrip->status === 'boarding')
                <span class="ds-hpill"><i></i>{{ __('أقرب عربية بتتحمّل') }} <b style="font-weight:700;margin-inline-start:2px">{{ __('لحد ما تتملى') }}</b></span>
            @else
                <span class="ds-hpill"><i></i>{{ __('أقرب تحرك') }} <b style="font-weight:700;margin-inline-start:2px">{{ \App\Support\Dates::time($nextTrip->departs_at) }}</b></span>
            @endif
        @else
            <span class="ds-hpill"><i></i>{{ __('مفيش عربية بتحمّل دلوقتي') }}</span>
        @endif
    </div>
</header>

<nav class="ds-strip" aria-label="{{ __('اختار اليوم') }}">
    @foreach($days as $d)
        <a class="ds-day {{ $d->isSameDay($day) ? 'on' : '' }}" href="{{ route('intercity.station', ['station' => $station, 'day' => $d->toDateString()]) }}">
            <span class="w">{{ $short[(int) $d->dayOfWeek] }}</span>
            <span class="n">{{ \App\Support\Digits::ar($d->format('j')) }}</span>
        </a>
    @endforeach
</nav>
<div class="ds-striprule"></div>


@if($moved ?? false)
    <div class="ds-card mt-3" data-moved style="padding:14px">
        <div class="small">
            <i class="fa-solid fa-circle-info ms-1"></i>
            {{ __('الموقف ده اتحوّل. الرحلات اللي اتسجلت عليه بتفضل هنا للسجل، والحجز الجديد من الموقف الجديد.') }}
        </div>
    </div>
@endif

@if($myBookings->isNotEmpty())
    <div class="ds-card mt-3" style="padding:14px">
        <div class="small">
            {{ __('عندك حجز من الموقف ده: مقعد') }} {{ $myBookings->first()->seat_no }} — {{ __('كود') }} <b>{{ $myBookings->first()->boarding_code }}</b>.
            <a href="{{ route('intercity.bookings') }}">{{ __('افتح التذكرة') }}</a>
        </div>
    </div>
@endif

<div class="ds-listhead">
    <span class="k">{{ __('الوجهات من الموقف') }}</span>
    <span class="s">@if($destinations->count()){{ $en ? $destinations->count() . ' ' . ($destinations->count() === 1 ? 'destination' : 'destinations') : \App\Support\Arabic::count($destinations->count(), 'وجهة', 'وجهتين', 'وجهات', 'وجهة') }} · {{ __('الأسعار للمقعد الواحد') }}@else{{ __('مفيش وجهات متاحة') }}@endif</span>
</div>

<div class="ds-stack">
    @forelse($destinations as $d)
        <div class="ds-card">
            <div class="ds-top">
                <span class="ds-veh">
                    @if($d['next'])
                        {{ $d['next']->vehicle_type === 'turbo' ? __('ميكروباص تيربو') : __('ميكروباص عادي') }}
                        · {{ $en ? $d['next']->capacity . ' ' . __('مقعد') : \App\Support\Arabic::count($d['next']->capacity, 'مقعد', 'مقعدين', 'مقاعد', 'مقعدًا') }}
                    @else
                        {{ __('مفيش عربية على الخط ده النهارده') }}
                    @endif
                </span>
                @if($d['turn'])
                    <span class="ds-chip"><i></i>{{ __('الدور الآن') }}</span>
                @elseif($d['next'])
                    <span class="ds-chip {{ $d['next']->seatsLeft() <= 2 ? 'warn' : '' }}"><i></i>{{ $en ? $d['next']->seatsLeft() . ' ' . ($d['next']->seatsLeft() === 1 ? 'seat' : 'seats') . ' left' : ($d['next']->seatsLeft() > 0 ? 'فاضل ' . \App\Support\Arabic::count($d['next']->seatsLeft(), 'مقعد', 'مقعدين', 'مقاعد', 'مقعدًا') : __('اكتملت')) }}</span>
                @else
                    <span class="ds-chip"><i></i>{{ __('مفيش عربية على الخط ده النهاردة — مستنية عربية') }}</span>
                @endif
            </div>

            <div class="ds-route">
                <div class="ds-place">
                    <div class="ds-lbl"><span>{{ __('من') }}</span><span class="ds-from">{{ $station->shortLabel() }}</span></div>
                    <div class="ds-name">{{ $d['to']?->shortLabel() ?? '—' }}</div>
                </div>
                <div class="ds-price">
                    @if($d['next'])
                        @php $dFee = (float) $d['next']->booking_fee_egp; @endphp
                        <div class="ds-amt">{{ $n((float) $d['next']->seat_price_egp + $dFee) }}<span class="cur">{{ __('ج.م') }}</span></div>
                    @elseif($d['route']->seat_price_egp !== null)
                        <div class="ds-amt">{{ $n((float) $d['route']->seat_price_egp + \App\Support\BookingFee::forRoute($d['route'])) }}<span class="cur">{{ __('ج.م') }}</span></div>
                    @else
                        <div class="ds-amt none">{{ __('مش منشورة') }}</div>
                    @endif
                    <div class="ds-lbl" style="margin:5px 0 0">{{ __('للمقعد') }}</div>
                </div>
            </div>

            <div class="ds-foot">
                <span>
                    @if($d['next'])
                        @if($d['next']->status === 'boarding')
                            {{ __('بتتحمّل') }} <b>{{ __('لحد ما تتملى') }}</b>
                        @else
                            {{ __('التحرك') }} <b>{{ \App\Support\Dates::time($d['next']->departs_at) }}</b>
                        @endif
                    @else
                        {{ __('أول ما عربية تفتح على الخط ده هتلاقيها هنا.') }}
                    @endif
                </span>
                <span>
                    @if($d['next'])
                        {{ $n((float) $d['next']->seat_price_egp) }} + {{ $n((float) $d['next']->booking_fee_egp) }} {{ __('ج.م') }}
                    @elseif($d['route']->official_fare_egp !== null)
                        {{ __('تعريفة المحافظة') }} {{ $n($d['route']->official_fare_egp) }} {{ __('ج.م') }}
                    @endif
                </span>
            </div>

            {{-- The line for this car. Arrival order only: joining puts him last, and the number
                 drops as the people ahead are served. The state drives the control, so the card
                 never says "nobody is waiting" next to a button that takes a place in the queue. --}}
            @if($d['next'])
                @php $mine = $d['myTurn']; $place = $d['myPlace']; $ahead = $place ? max(0, (int) $place['position'] - 1) : (int) ($d['queue'] ?? 0); @endphp
                <div class="ds-foot ds-queue" style="border-top:0;padding-top:8px;margin-top:8px">
                    @if($mine && $place && $place['position'])
                        <span class="ds-qstate">
                            <b>{{ $place['position'] === 1 ? __('إنت أول واحد في الدور') : __('دورك :n', ['n' => $place['position']]) }}</b>
                            <span class="wg-muted">· {{ $ahead === 0 ? __('هتركب في الترتيب ده') : __('قدامك :n · هتركب في الترتيب ده', ['n' => $ahead]) }}</span>
                        </span>
                        <form method="POST" action="{{ route('intercity.turn.leave', $mine) }}">
                            @csrf
                            <button class="ds-qleave" data-leave-turn>{{ __('سيب الدور') }}</button>
                        </form>
                    @else
                        <span class="ds-qstate {{ $ahead > 0 ? '' : 'wg-muted' }}">
                            {{ $ahead > 0 ? __('قدامك :n في الدور', ['n' => $ahead]) : __('مفيش حد قدامك') }}
                        </span>
                        <form method="POST" action="{{ route('intercity.turn.join', $station) }}">
                            @csrf
                            <input type="hidden" name="to_station_id" value="{{ $d['to']->id }}">
                            <input type="hidden" name="trip_id" value="{{ $d['next']->id }}">
                            <button class="wg-btn-ghost" data-take-turn>{{ __('خد دورك') }}</button>
                        </form>
                    @endif
                </div>
            @endif

            @if($d['next'] && $d['next']->seatsLeft() > 0)
                <a class="ds-cta" href="{{ route('intercity.trip', $d['next']) }}">{{ __('احجز مقعد') }}</a>
            @endif
        </div>
    @empty
        <div class="wg-empty"><div class="ico"><i class="fa-solid fa-route"></i></div><b>{{ __('مفيش خطوط من الموقف ده دلوقتي') }}</b>{{ __('الموقف شغال، بس مفيش خط متاح منه في الفترة الحالية.') }}</div>
    @endforelse
</div>

@if($turnHolder)
    <p class="small wg-muted mt-3"><i class="fa-solid fa-stopwatch ms-1"></i> {{ __('الدور في الموقف دلوقتي عند') }} <b>{{ $turnHolder->name }}</b>.</p>
@endif

@php
    /* One place for the two numbers a rider compares: the fare the governorate published, and what
       the seat actually costs here. The total is the price; the fare and the fee sit under it. */
    $lineMoney = function ($route) {
        if ($route->seat_price_egp === null) {
            return null;
        }
        $fee = \App\Support\BookingFee::forRoute($route);

        return [
            'total' => number_format((float) $route->seat_price_egp + $fee, 0),
            'fare' => number_format((float) $route->seat_price_egp, 0),
            'fee' => number_format($fee, 0),
        ];
    };
    $tariff = function ($route) {
        if ($route->official_fare_egp === null) {
            return null;
        }

        return number_format((float) $route->official_fare_egp, (fmod((float) $route->official_fare_egp, 1) ? 2 : 0));
    };
@endphp

@if($routes->isNotEmpty())
<div class="ds-listhead">
    <span class="k">{{ __('خطوط من الموقف') }}</span>
    <span class="s">{{ __('التعريفة المنشورة 10 ديسمبر 2026') }}</span>
</div>
<div class="ds-stack mb-4">
    @foreach($routes as $route)
        @php $money = $lineMoney($route); @endphp
        <div class="ds-card">
            <div class="ds-route" style="margin-top:0">
                <div class="ds-place">
                    <div class="ds-lbl">{{ __('من') }}</div>
                    <div class="ds-name sm">{{ $station->label() }}</div>
                </div>
                <div class="ds-place ds-to">
                    <div class="ds-lbl">{{ __('إلى') }}</div>
                    <div class="ds-name sm">{{ $route->toStation?->label() }}</div>
                </div>
                <div class="ds-price">
                    <div class="ds-lbl">{{ __('الإجمالي في WAYGO') }}</div>
                    @if($money)
                        <div class="ds-amt">{{ $money['total'] }}<span class="cur">{{ __('ج.م') }}</span></div>
                    @else
                        <div class="ds-amt none">—</div>
                    @endif
                </div>
            </div>
            <div class="ds-foot">
                <span>
                    @if($tariff($route) !== null)
                        {{ __('تعريفة المحافظة') }} <b>{{ $tariff($route) }}</b> {{ __('ج.م') }}
                    @else
                        {{ __('التعريفة مش منشورة لسه') }}
                    @endif
                </span>
                <span>
                    @if($money)
                        {{ $money['fare'] }} + {{ $money['fee'] }} {{ __('ج.م') }}
                    @endif
                    @if($route->duration_minutes)
                        · {{ $route->duration_minutes }} {{ __('دقيقة') }}
                    @endif
                </span>
            </div>
        </div>
    @endforeach
</div>
<p class="small wg-muted">{{ __('سعر المقعد ثابت على الخط، والتعريفة من تعريفة المحافظة المنشورة 10 ديسمبر 2026.') }}</p>
@endif
@endsection