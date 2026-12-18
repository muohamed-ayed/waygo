{{-- Phone-first bottom bar: the four or five places each role opens most, inside thumb reach.
     Hidden from md up, where the top navigation already shows everything. --}}
@auth
@php
    /* One stand or two: when the rider's town runs the villages and the centres from the same
           terminal (the new Kharga station), the dock carries one entry for it instead of two.
           Dakhla keeps its two stands and its two entries. */
    $oneStand = \App\Models\Station::oneStandForBoth(auth()->user()->city);
    $intercity = $oneStand
        ? [['route' => 'intercity.index', 'match' => 'intercity.*', 'icon' => 'bus', 'label' => __('بين القرى والمراكز')]]
        : [
            ['route' => 'intercity.index', 'match' => 'intercity.index', 'icon' => 'bus', 'label' => __('بين مراكز')],
            ['route' => 'intercity.villages', 'match' => 'intercity.villages', 'icon' => 'home', 'label' => __('بين قرى')],
        ];

    $items = match (auth()->user()->role) {
        'admin' => [
            ['route' => 'rides.index', 'match' => 'rides.*', 'icon' => 'gauge', 'label' => __('العمليات')],
            ['route' => 'admin.intercity', 'match' => 'admin.intercity*', 'icon' => 'bus', 'label' => __('الخطوط')],
            ['route' => 'admin.reports', 'match' => 'admin.reports*', 'icon' => 'chart', 'label' => __('التقارير')],
            ['route' => 'admin.payments', 'match' => 'admin.payments*', 'icon' => 'wallet', 'label' => __('المدفوعات')],
            ['route' => 'profile.show', 'match' => 'profile.*', 'icon' => 'user', 'label' => __('حسابي')],
        ],
        'driver' => [
            ['route' => 'rides.index', 'match' => 'rides.*', 'icon' => 'car', 'label' => __('لوحة الكابتن')],
            ['route' => 'captain.trips', 'match' => 'captain.trips*', 'icon' => 'van', 'label' => __('الميكروباص')],
            ['route' => 'captain.vehicle', 'match' => 'captain.vehicle*', 'icon' => 'camera', 'label' => __('مركبتي')],
            ['route' => 'driver.earnings', 'match' => 'driver.earnings', 'icon' => 'chart', 'label' => __('الأرباح')],
            ['route' => 'profile.show', 'match' => 'profile.*', 'icon' => 'user', 'label' => __('حسابي')],
        ],
        default => array_merge(
            [['route' => 'rides.index', 'match' => 'rides.*', 'icon' => 'car', 'label' => __('اطلب')]],
            $intercity,
            [
                ['route' => 'intercity.bookings', 'match' => 'intercity.bookings', 'icon' => 'ticket', 'label' => __('تذاكري')],
                ['route' => 'wallet', 'match' => 'wallet', 'icon' => 'wallet', 'label' => __('المدفوعات')],
                ['route' => 'profile.show', 'match' => 'profile.*', 'icon' => 'user', 'label' => __('حسابي')],
            ],
        ),
    };

    // The van console is a station captain's screen; a city captain only got a link that answers 403.
    if (auth()->user()->role === 'driver' && ! auth()->user()->isStationCaptain()) {
        $items = array_values(array_filter($items, fn ($item) => $item['route'] !== 'captain.trips'));
    }
    /* A station captain has no city rides: "captain dashboard" only bounced him back to the van
           board, so it looked like a dead link. His board is the van console. */
    if (auth()->user()->role === 'driver' && auth()->user()->isStationCaptain()) {
        $items = array_values(array_filter($items, fn ($item) => $item['route'] !== 'rides.index'));
    }
@endphp
@php
    $paths = [
        'car' => '<path d="M5 16v2M19 16v2"/><path d="M3.5 16h17v-3.5L18.6 8a2 2 0 0 0-1.8-1.2H7.2A2 2 0 0 0 5.4 8L3.5 12.5z"/><path d="M3.5 12.5h17"/><circle cx="7.5" cy="14.3" r=".5"/><circle cx="16.5" cy="14.3" r=".5"/>',
        'pin' => '<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.4"/>',
        'bus' => '<rect x="4" y="3.5" width="16" height="14" rx="3"/><path d="M4 12h16M8 20.5v-3M16 20.5v-3"/><circle cx="8.5" cy="15" r=".6"/><circle cx="15.5" cy="15" r=".6"/>',
        'home' => '<path d="M4 11 12 4l8 7"/><path d="M6 10v10h12V10"/><path d="M10 20v-5h4v5"/>',
        'ticket' => '<path d="M4 8a2 2 0 0 0 0 4v0a2 2 0 0 1 0 4v1a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-1a2 2 0 0 1 0-4v0a2 2 0 0 0 0-4V7a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1z" transform="translate(0 0)"/><path d="M14 6v12" stroke-dasharray="2 2"/>',
        'wallet' => '<path d="M4 7.5A2.5 2.5 0 0 1 6.5 5H18v3"/><rect x="4" y="8" width="16" height="11" rx="2.5"/><circle cx="16" cy="13.5" r="1"/>',
        'user' => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/>',
        'gauge' => '<path d="M3.5 16a8.5 8.5 0 1 1 17 0"/><path d="M12 16l4.2-4.6"/><circle cx="12" cy="16" r="1.3"/>',
        'van' => '<rect x="3" y="6.5" width="18" height="9.5" rx="2.2"/><path d="M3 11.5h18M9.5 6.5v5"/><circle cx="7.5" cy="18.5" r="1.6"/><circle cx="16.5" cy="18.5" r="1.6"/>',
        'chart' => '<path d="M5 20V11M12 20V5M19 20v-7"/>',
        'camera' => '<rect x="3" y="7" width="18" height="12" rx="2.5"/><path d="M8.6 7l1.1-2h4.6l1.1 2"/><circle cx="12" cy="13" r="3.2"/>',
    ];
@endphp
{{-- One dock for every role: the rider's floating glass bar is the app's bottom navigation, and the
     admin and captain consoles use the same bar and the same inline icon family, not an older strip. --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><filter id="wg-lens" x="-5%" y="-5%" width="110%" height="110%"><feTurbulence type="fractalNoise" baseFrequency="0.012 0.03" numOctaves="1" seed="4" result="n"/><feGaussianBlur in="n" stdDeviation="2" result="b"/><feDisplacementMap in="SourceGraphic" in2="b" scale="14" xChannelSelector="R" yChannelSelector="G"/></filter></svg>
<nav class="wg-dock d-md-none" aria-label="{{ __('التنقل السريع') }}">
    <span class="wg-dock-glass" aria-hidden="true"></span>
    @foreach($items as $item)
        <a href="{{ route($item['route']) }}" class="wg-dock-item {{ request()->routeIs($item['match']) ? 'active' : '' }}">
            <span class="wg-dock-pill"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$item['icon']] !!}</svg><span class="wg-dock-label">{{ $item['label'] }}</span></span>
        </a>
    @endforeach
</nav>
@endauth
