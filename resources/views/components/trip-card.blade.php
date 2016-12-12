@props([
    'from' => null,
    'to' => null,
    'fare' => null,
    'fee' => 0,
    'vehicle' => null,
    'left' => null,
    'departs' => null,
    'stand' => null,
    'href' => null,
    'tag' => null,
    'foot' => null,
    'right' => null,
])
@php
    /* The card is the same everywhere a trip or a line is offered: two names and the price are the
       only large type, the fee and the total sit on one hairline underneath. */
    $n = function ($v) {
        return \App\Support\Digits::ar(number_format((float) $v, fmod((float) $v, 1) ? 2 : 0));
    };
    $total = $fare === null ? null : (float) $fare + (float) $fee;
    $en = app()->getLocale() === 'en';
    $tagText = $vehicle ?: __('ميكروباص عادي');
@endphp
@if($href)
<a href="{{ $href }}" class="ds-card">
@else
<div class="ds-card">
@endif
    <div class="ds-top">
        <span class="ds-veh">{{ $tagText }}</span>
        @if($left !== null)
            <span class="ds-chip {{ $left <= 2 ? 'warn' : '' }}"><i></i>{{ $en ? $left . ' ' . ($left === 1 ? 'seat' : 'seats') . ' left' : ($left > 0 ? 'فاضل ' . \App\Support\Arabic::count($left, 'مقعد', 'مقعدين', 'مقاعد', 'مقعدًا') : __('اكتملت')) }}</span>
        @elseif($tag)
            <span class="ds-chip"><i></i>{{ $tag }}</span>
        @endif
    </div>
    <div class="ds-route">
        <div class="ds-place">
            <div class="ds-lbl">{{ __('من') }}</div>
            <div class="ds-name sm">{{ $from }}</div>
        </div>
        <div class="ds-place ds-to">
            <div class="ds-lbl">{{ __('إلى') }}</div>
            <div class="ds-name sm">{{ $to }}</div>
        </div>
        <div class="ds-price">
            @if($total !== null)
                <div class="ds-amt">{{ $n($total) }}<span class="cur"><bdi>{{ __('ج.م') }}</bdi></span></div>
            @else
                <div class="ds-amt none">{{ __('مش منشورة') }}</div>
            @endif
            <div class="ds-lbl" style="margin:5px 0 0">{{ __('للمقعد') }}</div>
        </div>
    </div>
    <div class="ds-foot">
        <span>{!! $foot ?? ($departs ? __('التحرك') . ' <b>' . $departs . '</b>' . ($stand ? ' · ' . $stand : '') : ($stand ?? '')) !!}</span>
        <span>{!! $right ?? ($total !== null ? $n($fee) . ' ' . __('رسوم') . ' · ' . __('الإجمالي') . ' ' . $n($total) . ' ' . '<bdi>' . __('ج.م') . '</bdi>' : '') !!}</span>
    </div>
@if($href)
</a>
@else
</div>
@endif