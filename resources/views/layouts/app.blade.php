<!DOCTYPE html>
<html lang="ar" dir="rtl" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#080d16">
    <title>@yield('title', 'WAYGO | تنقّل أذكى')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script>try{document.documentElement.dataset.theme=localStorage.getItem('waygo-theme')||'dark'}catch(e){}</script>
    <link rel="stylesheet" href="{{ asset('css/waygo.css') }}?v={{ @filemtime(public_path('css/waygo.css')) }}">
    @stack('styles')
</head>
<body>
@php
    $u = auth()->user();
    $roleLabel = $u ? (['admin' => 'مدير المنصة', 'driver' => $u->verification_status === 'approved' ? 'كابتن معتمد' : 'طلب كابتن قيد المراجعة', 'passenger' => 'راكب'][$u->role] ?? 'مستخدم') : '';
@endphp
<nav class="navbar navbar-expand-xl wg-navbar sticky-top">
    <div class="container-fluid px-3 px-lg-4">
        <a class="navbar-brand wg-brand m-0" href="{{ $u ? route('dashboard') : route('login') }}">
            <img id="waygoLogo" src="{{ asset('images/waygo-logo-dark.svg') }}" data-light="{{ asset('images/waygo-logo.svg') }}" data-dark="{{ asset('images/waygo-logo-dark.svg') }}" alt="Way Go">
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#wgNav" aria-controls="wgNav" aria-expanded="false" aria-label="فتح القائمة"><i class="fa-solid fa-bars"></i></button>

        <div class="collapse navbar-collapse" id="wgNav">
            @auth
                <ul class="navbar-nav mx-auto my-3 my-xl-0 gap-1">
                    @if($u->role === 'admin')
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('rides.index') ? 'active' : '' }}" href="{{ route('rides.index') }}"><i class="fa-solid fa-gauge-high ms-1"></i> مركز العمليات</a></li>
                    @elseif($u->role === 'driver')
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('rides.index') ? 'active' : '' }}" href="{{ route('rides.index') }}"><i class="fa-solid fa-car-side ms-1"></i> لوحة الكابتن</a></li>
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('wallet') ? 'active' : '' }}" href="{{ route('wallet') }}"><i class="fa-solid fa-wallet ms-1"></i> الأرباح</a></li>
                    @else
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('rides.index') ? 'active' : '' }}" href="{{ route('rides.index') }}"><i class="fa-solid fa-location-dot ms-1"></i> اطلب رحلة</a></li>
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('wallet') ? 'active' : '' }}" href="{{ route('wallet') }}"><i class="fa-solid fa-wallet ms-1"></i> المدفوعات</a></li>
                    @endif
                    <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.show') }}"><i class="fa-regular fa-user ms-1"></i> حسابي</a></li>
                    <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('settings') ? 'active' : '' }}" href="{{ route('settings') }}"><i class="fa-solid fa-sliders ms-1"></i> الإعدادات</a></li>
                </ul>

                <div class="d-flex flex-wrap align-items-center gap-2 pb-3 pb-xl-0">
                    <div class="position-relative">
                        <button class="wg-icon-btn" type="button" id="wgBell" aria-label="الإشعارات"><i class="fa-regular fa-bell"></i><span class="wg-dot" id="wgBellDot">0</span></button>
                        <div class="wg-notif-panel" id="wgNotifPanel">
                            <div class="p-3 fw-bold border-bottom" style="border-color:var(--line)!important">الإشعارات</div>
                            <div id="wgNotifList" style="max-height:360px;overflow:auto"><div class="p-3"><div class="wg-skel mb-2" style="height:38px"></div><div class="wg-skel" style="height:38px"></div></div></div>
                        </div>
                    </div>
                    <button class="wg-icon-btn" type="button" id="themeToggle" aria-label="تغيير المظهر"><i class="fa-solid fa-sun"></i></button>
                    <div class="wg-user-chip">
                        <div class="wg-avatar">{{ mb_substr($u->name, 0, 1) }}</div>
                        <div class="lh-sm"><div class="fw-bold small">{{ $u->name }}</div><small class="wg-muted">{{ $roleLabel }}</small></div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">@csrf<button class="wg-btn-ghost" type="submit"><i class="fa-solid fa-right-from-bracket"></i> خروج</button></form>
                </div>
            @else
                <div class="me-auto d-flex align-items-center flex-wrap gap-2 py-3 py-xl-0">
                    <button class="wg-icon-btn" type="button" id="themeToggle" aria-label="تغيير المظهر"><i class="fa-solid fa-sun"></i></button>
                    <a class="wg-btn-ghost" href="{{ route('login') }}">دخول</a>
                    <a class="wg-btn-primary" href="{{ route('register') }}">ابدأ الآن</a>
                </div>
            @endauth
        </div>
    </div>
</nav>

@if(session('success'))<div class="container-fluid px-3 px-lg-4 mt-3" style="max-width:1600px"><div class="alert alert-success mb-0"><i class="fa-solid fa-circle-check ms-2"></i>{{ session('success') }}</div></div>@endif
@if($errors->any())<div class="container-fluid px-3 px-lg-4 mt-3" style="max-width:1600px"><div class="alert alert-danger mb-0"><strong>راجع البيانات التالية:</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif

<main class="container-fluid px-3 px-lg-4 wg-main">@yield('content')</main>

<footer class="container-fluid px-3 px-lg-4 wg-footer" style="max-width:1600px">
    <div class="d-flex flex-wrap justify-content-between gap-2"><span>© {{ date('Y') }} WAYGO · تنقّل أذكى في الوادي الجديد</span><span><a href="{{ route('privacy') }}">الخصوصية</a> · <a href="{{ route('terms') }}">الشروط والاستخدام</a></span></div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
window.WG_GOOGLE_MAPS_KEY = @json(config('services.google_maps.key'));
window.WG_GOOGLE_MAPS_LANGUAGE = @json(config('services.google_maps.language', 'ar'));
window.WG_GOOGLE_MAPS_REGION = @json(config('services.google_maps.region', 'EG'));
window.WG_GOOGLE_MAPS_READY = new Promise((resolve) => {
    if (!window.WG_GOOGLE_MAPS_KEY) { resolve(false); return; }
    window.__waygoGoogleMapsCallback = () => resolve(!!(window.google && google.maps));
    const script = document.createElement('script');
    script.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(window.WG_GOOGLE_MAPS_KEY) + '&callback=__waygoGoogleMapsCallback&language=' + encodeURIComponent(window.WG_GOOGLE_MAPS_LANGUAGE) + '&region=' + encodeURIComponent(window.WG_GOOGLE_MAPS_REGION) + '&libraries=places&loading=async';
    script.async = true;
    script.onerror = () => resolve(false);
    document.head.appendChild(script);
});
</script>
<script>
window.WG_ROUTES = {
    @auth
    notifications: @json(route('notifications.index')),
    notificationsRead: @json(route('notifications.read')),
    estimate: @json(route('rides.route')),
    @endauth
};
</script>
<script src="{{ asset('js/waygo.js') }}?v={{ @filemtime(public_path('js/waygo.js')) }}"></script>
@yield('scripts')
</body>
</html>
