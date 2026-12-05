{{-- Phone-first bottom bar: the four or five places each role opens most, inside thumb reach.
     Hidden from md up, where the top navigation already shows everything. --}}
@auth
@php
    $items = match (auth()->user()->role) {
        'admin' => [
            ['route' => 'rides.index', 'match' => 'rides.*', 'icon' => 'fa-gauge-high', 'label' => 'العمليات'],
            ['route' => 'admin.intercity', 'match' => 'admin.intercity*', 'icon' => 'fa-van-shuttle', 'label' => 'الخطوط'],
            ['route' => 'profile.show', 'match' => 'profile.*', 'icon' => 'fa-user', 'label' => 'حسابي'],
        ],
        'driver' => [
            ['route' => 'rides.index', 'match' => 'rides.*', 'icon' => 'fa-car-side', 'label' => 'لوحة الكابتن'],
            ['route' => 'captain.trips', 'match' => 'captain.trips*', 'icon' => 'fa-van-shuttle', 'label' => 'الميكروباص'],
            ['route' => 'captain.vehicle', 'match' => 'captain.vehicle*', 'icon' => 'fa-camera', 'label' => 'مركبتي'],
            ['route' => 'wallet', 'match' => 'wallet', 'icon' => 'fa-wallet', 'label' => 'الأرباح'],
            ['route' => 'profile.show', 'match' => 'profile.*', 'icon' => 'fa-user', 'label' => 'حسابي'],
        ],
        default => [
            ['route' => 'rides.index', 'match' => 'rides.*', 'icon' => 'fa-location-dot', 'label' => 'اطلب'],
            ['route' => 'intercity.index', 'match' => 'intercity.*', 'icon' => 'fa-van-shuttle', 'label' => 'بين المراكز'],
            ['route' => 'intercity.bookings', 'match' => 'intercity.bookings', 'icon' => 'fa-ticket', 'label' => 'تذاكري'],
            ['route' => 'wallet', 'match' => 'wallet', 'icon' => 'fa-wallet', 'label' => 'المدفوعات'],
            ['route' => 'profile.show', 'match' => 'profile.*', 'icon' => 'fa-user', 'label' => 'حسابي'],
        ],
    };
@endphp
<nav class="wg-bottomnav d-md-none" aria-label="التنقل السريع">
    @foreach($items as $item)
        <a href="{{ route($item['route']) }}" class="wg-bottomnav-item {{ request()->routeIs($item['match']) ? 'active' : '' }}">
            <i class="fa-solid {{ $item['icon'] }}" aria-hidden="true"></i><span>{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>
@endauth
