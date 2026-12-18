{{-- One trip as a card: the line, the price and the seats. --}}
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
    /* One row, one sentence: "from Kharga stand to Dakhla stand" in one weight, because a small
           origin over a bold destination made the direction of the trip a guess. The price is the
           total the rider pays, labelled as the total, and the fare and the fee sit under it. */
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
            <span class="ds-chip {{ $left <= 2 ? 'warn' : '' }}"><i></i>{{ $en ? $left . ' ' . ($left === 1 ? 'seat' : 'seats') . ' left' : ($left > 0 ? 'فاضل ' . \App\Support\Arabic::count($left, 'مقعد', 'مقعدين', 'مقاعد', 'مقعد') : __('اكتملت')) }}</span>
        @elseif($tag)
            <span class="ds-chip"><i></i>{{ $tag }}</span>
        @endif
    </div>
    <div class="ds-route">
        <div class="ds-place">
            <div class="ds-oneline">{{ __('من') }} {{ $from }} {{ __('إلى') }} {{ $to }}</div>
        </div>
        <div class="ds-price">
            <div class="ds-lbl">{{ __('الإجمالي للمقعد') }}</div>
            @if($total !== null)
                <div class="ds-amt">{{ $n($total) }}<span class="cur"><bdi>{{ __('ج.م') }}</bdi></span></div>
            @else
                <div class="ds-amt none">{{ __('السعر مش منشور') }}</div>
            @endif
        </div>
    </div>
    <div class="ds-foot">
        <span>{!! $foot ?? ($departs ? __('التحرك') . ' <b>' . $departs . '</b>' . ($stand ? ' · ' . $stand : '') : ($stand ?? '')) !!}</span>
        <span>{!! $right ?? ($total !== null ? __('سعر المقعد') . ' ' . $n($fare) . ' + ' . __('رسوم') . ' ' . $n($fee) . ' <bdi>' . __('ج.م') . '</bdi>' : '') !!}</span>
    </div>
@if($href)
</a>
@else
</div>
@endif
