{{-- One stand: its cars, their destinations and their seats. --}}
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
        <div class="ds-stand">{{ $station->shortLabel() }}</div>
    </div>

    <div class="ds-hmeta">
        @if($nextTrip)
            {{-- A car that is still loading has no departure time: it leaves when it fills. --}}
            @if($nextTrip->status === 'boarding')
                <span class="ds-hpill"><i></i>{{ __('أقرب عربية بتحمّل') }} <b style="font-weight:700;margin-inline-start:2px">{{ __('لحد ما تتملى') }}</b></span>
            @else
                <span class="ds-hpill"><i></i>{{ __('أقرب تحرك') }} <b style="font-weight:700;margin-inline-start:2px">{{ \App\Support\Dates::time($nextTrip->departs_at) }}</b></span>
            @endif
        @else
            <span class="ds-hpill"><i></i>{{ __('الموقف فاضي دلوقتي') }}</span>
        @endif
    </div>
</header>

@if(! $nextTrip)
{{-- No car is loading: that is the one thing a rider standing at the stand needs to know, so it
     takes the whole width under the header instead of a small chip he never noticed. --}}
<div class="wg-card p-3 mt-3" id="standEmpty" style="border-color:rgba(255,255,255,.5);background:rgba(255,255,255,.08)">
  <div class="d-flex align-items-start gap-3">
    <i class="fa-solid fa-van-shuttle" style="font-size:1.6rem;color:#c9a227;margin-top:2px"></i>
    <div>
      <div class="h6 mb-1" style="font-weight:800">{{ __('مفيش عربية بتحمّل دلوقتي') }}</div>
      <div class="small wg-muted">{{ __('الكابتن بيفتح العربية من الموقف لما يجي دوره. أول ما تفتح عربية على خط من الخطوط اللي تحت، هتلاقيها هنا وهتقدر تحجز مقعدك على طول.') }}</div>
    </div>
  </div>
</div>
@endif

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
            {{ __('عندك حجز من الموقف ده: مقعد') }} {{ \App\Support\Digits::ar((string) $myBookings->first()->seat_no) }}
            @if(in_array($myBookings->first()->status, ['confirmed', 'boarded'], true))
                — {{ __('كود') }} <b>{{ $myBookings->first()->boarding_code }}</b>
            @else
                — {{ __('ادفع العربون عشان كود الركوب يظهر') }}
            @endif.
            <a href="{{ route('intercity.bookings') }}">{{ __('افتح التذكرة') }}</a>
        </div>
    </div>
@endif

@if(($standLines ?? collect())->isNotEmpty())
{{-- The stand's lines, written both ways: what leaves this stand and what comes back to it. A
     line with no published tariff is shown with that state instead of disappearing. --}}
<div class="ds-listhead mt-3">
    <span class="k">{{ __('خطوط الموقف') }}</span>
    <span class="s">{{ \App\Support\Digits::ar((string) $standLines->count()) }} {{ __('خط') }}</span>
</div>
<div class="ds-stack mb-3">
  @foreach($standLines as $line)
    <div class="ds-card" data-stand-line style="padding:12px 14px">
      <div class="d-flex justify-content-between align-items-center gap-2">
        <div style="min-width:0">
          <div style="font-weight:700">
            {{ $line['from']?->shortLabel() ?? $line['from']?->label() }}
            <span class="wg-muted" style="font-weight:400">←</span>
            {{ $line['to']?->shortLabel() ?? $line['to']?->label() }}
          </div>
          <div class="small wg-muted mt-1">
            @if($line['state'] === 'open')
              {{ __('عربية متاحة للحجز') }}@if($line['cars'] > 1) · {{ \App\Support\Digits::ar((string) $line['cars']) }} {{ __('عربيات') }}@endif
            @elseif($line['state'] === 'no_car')
              {{ __('الخط شغال، بس مفيش عربية عليه النهاردة') }}
            @else
              {{ __('التعريفة الرسمية للخط ده لسه مش منشورة، فمش بنحجز عليه لحد ما تتنشر') }}
            @endif
          </div>
        </div>
        <div class="text-end" style="white-space:nowrap">
          @if($line['price'] !== null)
            <div style="font-weight:800">{{ \App\Support\Digits::ar(number_format((float) $line['price'], fmod((float) $line['price'], 1) ? 2 : 0)) }}</div>
            <div class="small wg-muted">{{ __('ج.م للمقعد') }}</div>
          @else
            <span class="ds-chip"><i></i>{{ __('بدون سعر') }}</span>
          @endif
        </div>
      </div>
    </div>
  @endforeach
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
                        · {{ $en ? $d['next']->capacity . ' ' . __('مقعد') : \App\Support\Arabic::count($d['next']->capacity, 'مقعد', 'مقعدين', 'مقاعد', 'مقعد') }}
                    @else
                        {{ __('مفيش عربية على الخط ده النهارده') }}
                    @endif
                </span>
                @if($d['turn'])
                    <span class="ds-chip"><i></i>{{ __('الدور الآن') }}</span>
                @elseif($d['next'])
                    <span class="ds-chip {{ $d['next']->seatsLeft() <= 2 ? 'warn' : '' }}"><i></i>{{ $en ? $d['next']->seatsLeft() . ' ' . ($d['next']->seatsLeft() === 1 ? 'seat' : 'seats') . ' left' : ($d['next']->seatsLeft() > 0 ? 'فاضل ' . \App\Support\Arabic::count($d['next']->seatsLeft(), 'مقعد', 'مقعدين', 'مقاعد', 'مقعد') : __('اكتملت')) }}</span>
                @else
                    <span class="ds-chip"><i></i>{{ __('مفيش عربية على الخط ده النهاردة — مستنية عربية') }}</span>
                @endif
            </div>

            {{-- One sentence, one weight: the row says which way the trip runs before it says
                 anything about money. The big number is the total the rider pays, said out loud,
                 and the fare and the fee are written under it as the two parts it is made of. --}}
            @php
                $dFare = $d['next'] ? (float) $d['next']->seat_price_egp : (float) ($d['route']->seat_price_egp ?? 0);
                $dFee = $d['next'] ? (float) $d['next']->booking_fee_egp : \App\Support\BookingFee::forRoute($d['route']);
                $dTotal = $d['route']->seat_price_egp === null ? null : round($dFare + $dFee, 2);
                $dTariff = $d['route']->official_fare_egp;
            @endphp
            <div class="ds-route">
                <div class="ds-place">
                    <div class="ds-oneline">{{ __('من') }} {{ $station->shortLabel() }} {{ __('إلى') }} {{ $d['to']?->shortLabel() ?? '—' }}</div>
                </div>
                <div class="ds-price">
                    <div class="ds-lbl">{{ __('الإجمالي للمقعد') }}</div>
                    @if($dTotal !== null)
                        <div class="ds-amt">{{ $n($dTotal) }}<span class="cur">{{ __('ج.م') }}</span></div>
                    @else
                        <div class="ds-amt none">{{ __('مش منشورة') }}</div>
                    @endif
                </div>
            </div>

            <div class="ds-fare">
                <span>
                    @if($d['next'])
                        @if($d['next']->status === 'boarding')
                            {{ __('بتحمّل') }} <b>{{ __('لحد ما تتملى') }}</b>
                        @else
                            {{ __('التحرك') }} <b>{{ \App\Support\Dates::time($d['next']->departs_at) }}</b>
                        @endif
                    @else
                        {{ __('أول ما عربية تفتح على الخط ده هتلاقيها هنا.') }}
                    @endif
                </span>
                @if($dTotal !== null)
                    <span>{{ __('سعر المقعد') }} <b>{{ $n($dFare) }}</b> + {{ __('رسوم') }} <b>{{ $n($dFee) }}</b> {{ __('ج.م') }}@if($dTariff !== null) · {{ __('تعريفة المحافظة') }} <b>{{ $n($dTariff) }}</b> {{ __('ج.م') }}@endif</span>
                @elseif($dTariff !== null)
                    <span>{{ __('تعريفة المحافظة') }} <b>{{ $n($dTariff) }}</b> {{ __('ج.م') }} · {{ __('والسعر لسه مش منشور') }}</span>
                @endif
            </div>

            {{-- A rider books a seat. The turn is the captain's business: it belongs on his
                             console, not on the rider's card, where it read as "you are first in the queue"
                             to someone who only wanted to sit down. --}}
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
                    <div class="ds-oneline">{{ __('من') }} {{ $station->shortLabel() }} {{ __('إلى') }} {{ $route->toStation?->shortLabel() }}</div>
                </div>
                <div class="ds-price">
                    <div class="ds-lbl">{{ __('الإجمالي للمقعد') }}</div>
                    @if($money)
                        <div class="ds-amt">{{ $money['total'] }}<span class="cur">{{ __('ج.م') }}</span></div>
                    @else
                        <div class="ds-amt none">{{ __('مش منشورة') }}</div>
                    @endif
                </div>
            </div>
            <div class="ds-fare">
                <span>
                    @if($tariff($route) !== null)
                        {{ __('تعريفة المحافظة') }} <b>{{ $tariff($route) }}</b> {{ __('ج.م') }}
                    @else
                        {{ __('التعريفة مش منشورة لسه') }}
                    @endif
                    @if($route->duration_minutes)
                        · {{ \App\Support\Digits::ar((string) $route->duration_minutes) }} {{ __('دقيقة') }}
                    @endif
                </span>
                @if($money)
                    <span>{{ __('سعر المقعد') }} <b>{{ $money['fare'] }}</b> + {{ __('رسوم') }} <b>{{ $money['fee'] }}</b> {{ __('ج.م') }}</span>
                @endif
                @if($route->fare_note && str_starts_with((string) $route->fare_note, 'مجموع تعريفتين'))
                    <span class="wg-muted">{{ $route->fare_note }}</span>
                @endif
            </div>
        </div>
    @endforeach
</div>
<p class="small wg-muted">{{ __('سعر المقعد ثابت على الخط، والتعريفة من تعريفة المحافظة المنشورة 10 ديسمبر 2026.') }}</p>
@endif
@endsection