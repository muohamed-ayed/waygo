<!DOCTYPE html>
{{-- The app layout: the head, the header, the footer and the scripts. --}}
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- The browser chrome wears the page's own ground colour. The head script below sets the one
         for the theme this page opens in, and shell.js keeps it right when the theme is switched. --}}
    <meta name="theme-color" content="#06100c" id="wgThemeColor">
    @include('partials.favicon')
    <meta name="apple-mobile-web-app-title" content="Way Go">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <title>@yield('title', 'WAYGO | تنقّل أذكى')</title>
    <link rel="preload" href="{{ asset('assets/fonts/cairo/cairo-arabic-var.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/fonts/cairo/cairo.css') }}">
    {{-- The header paints before anything else on the page, so its own files are fetched first:
         the two brand-mark files (which one shows is only known at paint, because the theme comes
         from localStorage in the script below) and the icon font with the sheet that declares it.
         Without them the brand shows its alt text in an empty box and the icon buttons have no
         glyph to take their size from. --}}
    <link rel="preload" href="{{ asset('images/waygo-logo.svg') }}" as="image" type="image/svg+xml">
    <link rel="preload" href="{{ asset('images/waygo-logo-dark.svg') }}" as="image" type="image/svg+xml">
    <link rel="preload" href="{{ asset('assets/fontawesome/webfonts/fa-solid-900.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('assets/fontawesome/css/used.min.css') }}" as="style">
    @php
        // The landing inlines the rules its first screen needs (resources/css/critical-landing.css,
        // built by tools/build-critical.py) and loads the three big sheets without blocking the
        // first paint. Every other page keeps the plain blocking links.
        $wgDeferMainCss = View::hasSection('critical-css');
    @endphp
    @if($wgDeferMainCss)
    <style id="wg-critical-css">{!! file_get_contents(resource_path('css/critical-landing.css')) !!}</style>
    @endif
    {{-- Bootstrap, cut down to the classes these templates can reach: 79 KB instead of 232 KB.
         Rebuild with python3 tools/build-bootstrap-subset.py after adding markup. --}}
    <link rel="stylesheet" href="{{ asset('assets/bootstrap/css/' . (app()->getLocale() === 'en' ? 'bootstrap.subset.css' : 'bootstrap.rtl.subset.css')) }}"@if($wgDeferMainCss) media="print" onload="this.media='all'"@endif>
    <link rel="stylesheet" href="{{ asset('assets/fontawesome/css/used.min.css') }}"@if($wgDeferMainCss) media="print" onload="this.media='all'"@endif>
    @if($wgDeferMainCss)
    <noscript><link rel="stylesheet" href="{{ asset('assets/bootstrap/css/' . (app()->getLocale() === 'en' ? 'bootstrap.subset.css' : 'bootstrap.rtl.subset.css')) }}"><link rel="stylesheet" href="{{ asset('assets/fontawesome/css/used.min.css') }}"></noscript>
    @endif
    {{-- Map styles load without blocking the first paint. A page that marks itself
         @section('lazy-map') loads the map library itself, when the map is actually needed. --}}
    @unless(View::hasSection('lazy-map'))
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}?v={{ \App\Support\AssetVersion::of('vendor/leaflet/leaflet.css') }}" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}?v={{ \App\Support\AssetVersion::of('vendor/leaflet/leaflet.css') }}"></noscript>
    @endunless
    @unless(request()->is('/') || request()->is('login') || request()->is('register') || request()->is('password/*'))
            @endunless
    <script>try{var d=document.documentElement,P=JSON.parse(localStorage.getItem('waygo-prefs')||'{}');
/* One answer, not two: the prefs blob wins when it has a theme, because it is what the settings
   page and the toggle both write last. Reading the older waygo-theme key first is what snapped
   a dark session back to light on every refresh. */
var t=P.theme||localStorage.getItem('waygo-theme')||'dark';
d.dataset.theme=(t==='light')?'light':'dark';
/* The tab and the phone's status bar take the ground colour of the theme this page opens in. */
var m=document.getElementById('wgThemeColor');if(m){m.setAttribute('content',t==='light'?'#f4ecd9':'#06100c');}
['motion','text','contrast','density'].forEach(function(k){if(P[k])d.dataset[k]=P[k]})}catch(e){}</script>
    <link rel="stylesheet" href="{{ asset('css/waygo.bundle.css') }}?v={{ \App\Support\AssetVersion::of('css/waygo.bundle.css') }}"@if($wgDeferMainCss) media="print" onload="this.media='all'"@endif>
    {{-- Shell: the floating header, the phone drawer and the theme change. After the bundle so it wins ties. --}}
    <link rel="stylesheet" href="{{ asset('css/shell.css') }}?v={{ \App\Support\AssetVersion::of('css/shell.css') }}">
    @if($wgDeferMainCss)
    <noscript><link rel="stylesheet" href="{{ asset('css/waygo.bundle.css') }}?v={{ \App\Support\AssetVersion::of('css/waygo.bundle.css') }}"></noscript>
    @endif
    @stack('head')
    @stack('styles')
</head>
<body class="@yield('body-class')">
{{-- A real loading screen, not a spinner on top of the page: black, the palm draws itself, then the
     name. A page that should open without it opts out with @section('no-loader'). --}}
@unless(View::hasSection('no-loader'))
@include('partials.loading-screen')
@endunless
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false"><defs>
<symbol id="wg-palm" viewBox="0 0 120 200"><g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
<path d="M62 198C60 160 66 126 58 84" stroke-width="7"/><path d="M60 170h5M60 150h5M61 130h5M60 110h5" stroke-width="2.4" opacity=".55"/>
<path d="M58 84C44 70 24 66 6 74" stroke-width="4.5"/><path d="M58 84C48 62 30 50 14 50" stroke-width="4.5"/><path d="M58 84C56 60 52 40 40 26" stroke-width="4.5"/>
<path d="M58 84C66 58 78 40 94 30" stroke-width="4.5"/><path d="M58 84C72 66 92 56 112 62" stroke-width="4.5"/><path d="M58 84C74 78 96 80 114 94" stroke-width="4.5"/><path d="M58 84C42 80 22 84 8 98" stroke-width="4.5"/></g>
<g fill="#c9a227"><ellipse cx="52" cy="92" rx="4" ry="6"/><ellipse cx="60" cy="96" rx="4" ry="6"/><ellipse cx="67" cy="91" rx="4" ry="6"/><ellipse cx="57" cy="103" rx="3.6" ry="5.4"/></g></symbol><symbol id="wg-palm-color" viewBox="0 0 120 200"><g fill="none" stroke="var(--wg-palm-trunk,#7a5432)" stroke-linecap="round" stroke-linejoin="round"><path d="M62 198C60 160 66 126 58 84" stroke-width="10.5"/><path d="M60 170h5M60 150h5M61 130h5M60 110h5" stroke-width="3.6" opacity=".5"/></g><g fill="none" stroke="var(--wg-palm-leaf,#1f7a62)" stroke-linecap="round" stroke-linejoin="round"><path d="M58 84C44 70 24 66 6 74" stroke-width="6.75"/><path d="M58 84C48 62 30 50 14 50" stroke-width="6.75"/><path d="M58 84C56 60 52 40 40 26" stroke-width="6.75"/><path d="M58 84C66 58 78 40 94 30" stroke-width="6.75"/><path d="M58 84C72 66 92 56 112 62" stroke-width="6.75"/><path d="M58 84C74 78 96 80 114 94" stroke-width="6.75"/><path d="M58 84C42 80 22 84 8 98" stroke-width="6.75"/></g><g fill="#c9a227"><ellipse cx="52" cy="92" rx="4" ry="6"/><ellipse cx="60" cy="96" rx="4" ry="6"/><ellipse cx="67" cy="91" rx="4" ry="6"/><ellipse cx="57" cy="103" rx="3.6" ry="5.4"/></g></symbol>
<symbol id="wg-date" viewBox="0 0 40 40"><g fill="#c9a227"><ellipse cx="14" cy="22" rx="6" ry="10" transform="rotate(-18 14 22)"/><ellipse cx="27" cy="21" rx="6" ry="10" transform="rotate(16 27 21)"/></g><path d="M20 12c0-4 1-7 4-9" stroke="currentColor" stroke-width="2.4" fill="none" stroke-linecap="round"/></symbol>
{{-- The header's language and theme toggles share one 20px icon grid with the nav, drawn inline
     so no icon font or image is involved. --}}
<symbol id="wg-i-globe" viewBox="0 0 20 20"><circle cx="10" cy="10" r="7.1"/><path d="M2.9 10h14.2"/><path d="M10 2.9c1.85 2.05 2.85 4.55 2.85 7.1S11.85 15.05 10 17.1C8.15 15.05 7.15 12.55 7.15 10S8.15 4.95 10 2.9Z"/></symbol>
<symbol id="wg-i-sun" viewBox="0 0 20 20"><circle cx="10" cy="10" r="3.5"/><path d="M10 1.85v1.9M10 16.25v1.9M1.85 10h1.9M16.25 10h1.9M4.25 4.25l1.35 1.35M14.4 14.4l1.35 1.35M15.75 4.25L14.4 5.6M5.6 14.4l-1.35 1.35"/></symbol>
<symbol id="wg-i-moon" viewBox="0 0 20 20"><path d="M15.7 12.55A6.35 6.35 0 0 1 7.45 4.3a6.35 6.35 0 1 0 8.25 8.25Z"/></symbol>
{{-- The bell on the same 20px grid and the same 1.5 stroke as the language and theme buttons, so
     the three read as one set on both themes. --}}
<symbol id="wg-i-bell" viewBox="0 0 20 20"><path d="M10 3.2a4.55 4.55 0 0 0-4.55 4.55c0 3.05-.85 4.35-1.55 5.15-.25.29-.05.75.34.75h11.52c.39 0 .59-.46.34-.75-.7-.8-1.55-2.1-1.55-5.15A4.55 4.55 0 0 0 10 3.2Z"/><path d="M8.35 16.05a1.85 1.85 0 0 0 3.3 0"/></symbol>
</defs></svg>
@php
    $u = auth()->user();
    $roleLabel = $u ? ($u->isCaptain() && $u->verification_status !== 'approved' ? __('طلب كابتن قيد المراجعة') : $u->accountLabel()) : '';
@endphp
<nav class="navbar navbar-expand-xl wg-navbar wg-navbar-float sticky-top">
    <div class="container-fluid px-3 px-lg-4">
        <a class="navbar-brand wg-brand m-0" href="{{ $u ? route('dashboard') : route('login') }}">
            <img class="wg-logo-on-light" src="{{ asset('images/waygo-logo.svg') }}" alt="WAYGO" width="124" height="34"><img class="wg-logo-on-dark" src="{{ asset('images/waygo-logo-dark.svg') }}" alt="" width="124" height="34" aria-hidden="true">
        </a>
        <button class="navbar-toggler border-0" type="button" data-wg-drawer aria-controls="wgNav" aria-expanded="false" aria-label="{{ __('فتح القائمة') }}"><i class="fa-solid fa-bars"></i></button>

        <div class="collapse navbar-collapse" id="wgNav">
            <div class="wg-drawer-head">
                <span class="wg-drawer-title">{{ __('القائمة') }}</span>
                <button class="wg-icon-btn" type="button" data-wg-drawer-close aria-label="{{ __('إغلاق') }}"><i class="fa-solid fa-xmark"></i></button>
            </div>
            @auth
                <ul class="navbar-nav mx-auto my-3 my-xl-0 gap-1">
                    @if($u->role === 'admin')
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('rides.index') ? 'active' : '' }}" href="{{ route('rides.index') }}"><i class="fa-solid fa-gauge-high"></i> {{ __('مركز العمليات') }}</a></li>
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('admin.intercity') ? 'active' : '' }}" href="{{ route('admin.intercity') }}"><i class="fa-solid fa-van-shuttle"></i> {{ __('الخطوط') }}</a></li>
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('admin.reports') ? 'active' : '' }}" href="{{ route('admin.reports') }}"><i class="fa-solid fa-chart-column"></i> {{ __('التقارير') }}</a></li>
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('admin.payments') ? 'active' : '' }}" href="{{ route('admin.payments') }}"><i class="fa-solid fa-wallet"></i> {{ __('المدفوعات') }}</a></li>
                    @elseif($u->role === 'driver')
                        @unless($u->isStationCaptain())
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('rides.index') ? 'active' : '' }}" href="{{ route('rides.index') }}"><i class="fa-solid fa-car-side"></i> {{ __('لوحة الكابتن') }}</a></li>
                        @endunless
                        @if($u->isStationCaptain())
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('captain.trips') ? 'active' : '' }}" href="{{ route('captain.trips') }}"><i class="fa-solid fa-van-shuttle"></i> {{ __('الميكروباص') }}</a></li>
                        @endif
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('captain.vehicle') ? 'active' : '' }}" href="{{ route('captain.vehicle') }}"><i class="fa-solid fa-camera"></i> {{ __('مركبتي') }}</a></li>
                        {{-- One item, not two: "earnings" and "earnings summary" opened the same subject
                                                     from two menu entries. The summary is the page, and the wallet it used to
                                                     sit next to is one press away from the top of it. --}}
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('driver.earnings') || request()->routeIs('wallet') ? 'active' : '' }}" href="{{ route('driver.earnings') }}"><i class="fa-solid fa-chart-line"></i> {{ __('الأرباح') }}</a></li>
                    @else
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('rides.index') ? 'active' : '' }}" href="{{ route('rides.index') }}"><i class="fa-solid fa-location-dot"></i> {{ __('اطلب رحلة') }}</a></li>
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('intercity.*') ? 'active' : '' }}" href="{{ route('intercity.index') }}"><i class="fa-solid fa-van-shuttle"></i> {{ __('بين المراكز والقرى') }}</a></li>
                        <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('wallet') ? 'active' : '' }}" href="{{ route('wallet') }}"><i class="fa-solid fa-wallet"></i> {{ __('المدفوعات') }}</a></li>
                    @endif
                    <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('support.*') ? 'active' : '' }}" href="{{ route('support.index') }}"><i class="fa-regular fa-life-ring"></i> {{ __('الدعم') }}</a></li>
                    <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.show') }}"><i class="fa-regular fa-user"></i> {{ __('حسابي') }}</a></li>
                    <li class="nav-item"><a class="nav-link wg-nav-link {{ request()->routeIs('settings') ? 'active' : '' }}" href="{{ route('settings') }}"><i class="fa-solid fa-sliders"></i> {{ __('الإعدادات') }}</a></li>
                </ul>

                <div class="d-flex flex-wrap align-items-center gap-2 pb-3 pb-xl-0">
                    <div class="position-relative">
                        <button class="wg-icon-btn" type="button" id="wgBell" aria-label="{{ __('الإشعارات') }}" title="{{ __('الإشعارات') }}"><svg class="wg-ic wg-ic-bell" aria-hidden="true" focusable="false"><use href="#wg-i-bell"/></svg><span class="wg-dot" id="wgBellDot">0</span></button>
                        <div class="wg-notif-panel" id="wgNotifPanel">
                            <div class="p-3 fw-bold border-bottom" style="border-color:var(--line)!important">{{ __('الإشعارات') }}</div>
                            <div id="wgNotifList" style="max-height:360px;overflow:auto"><div class="p-3"><div class="wg-skel mb-2" style="height:38px"></div><div class="wg-skel" style="height:38px"></div></div></div>
                        </div>
                    </div>
                    <a class="wg-icon-btn wg-lang-btn" href="{{ route('locale.switch', app()->getLocale() === 'en' ? 'ar' : 'en') }}" aria-label="{{ __('تبديل اللغة') }}" title="{{ __('تبديل اللغة') }}"><svg class="wg-ic wg-ic-globe" aria-hidden="true" focusable="false"><use href="#wg-i-globe"/></svg><span class="wg-lang-code">{{ app()->getLocale() === 'en' ? 'AR' : 'EN' }}</span></a>
                    <button class="wg-icon-btn wg-theme-btn" type="button" id="themeToggle" data-theme-toggle aria-label="{{ __('تغيير المظهر') }}"><svg class="wg-ic wg-ic-sun" aria-hidden="true" focusable="false"><use href="#wg-i-sun"/></svg><svg class="wg-ic wg-ic-moon" aria-hidden="true" focusable="false"><use href="#wg-i-moon"/></svg></button>
                    {{-- The chip is the way into the account page, next to the logout button where he looks for it. --}}
                    <a class="wg-user-chip" href="{{ route('profile.show') }}" title="{{ __('حسابك') }}" aria-label="{{ __('افتح صفحة حسابك') }}">
                        @if ($u->avatar_path)
                            <img class="wg-avatar wg-avatar-img" src="{{ $u->avatarUrl() }}" alt="{{ $u->name }}">
                        @else
                            <span class="wg-avatar">{{ mb_substr($u->name, 0, 1) }}</span>
                        @endif
                        <span class="lh-sm d-block"><span class="fw-bold small d-block">{{ $u->name }}</span><small class="wg-muted">{{ $roleLabel }}</small></span>
                    </a>
                    <form action="{{ route('logout') }}" method="POST">@csrf<button class="wg-btn-ghost" type="submit"><i class="fa-solid fa-right-from-bracket"></i> {{ __('خروج') }}</button></form>
                </div>
            @else
                {{-- On a wide screen the way in holds the far end of the bar, opposite the brand,
                     instead of riding on the brand's shoulder with half the bar empty. Below 1200
                     the drawer takes over and this row goes full width, so the phone layout is the
                     same as it was. --}}
                <div class="d-flex align-items-center flex-wrap gap-2 py-3 py-xl-0 wg-nav-actions">
                    <div class="wg-nav-icons d-flex align-items-center gap-2">
                        <a class="wg-icon-btn wg-lang-btn" href="{{ route('locale.switch', app()->getLocale() === 'en' ? 'ar' : 'en') }}" aria-label="Switch language" title="Switch language"><svg class="wg-ic wg-ic-globe" aria-hidden="true" focusable="false"><use href="#wg-i-globe"/></svg><span class="wg-lang-code">{{ app()->getLocale() === 'en' ? 'AR' : 'EN' }}</span></a>
                        <button class="wg-icon-btn wg-theme-btn" type="button" id="themeToggle" data-theme-toggle aria-label="تغيير المظهر"><svg class="wg-ic wg-ic-sun" aria-hidden="true" focusable="false"><use href="#wg-i-sun"/></svg><svg class="wg-ic wg-ic-moon" aria-hidden="true" focusable="false"><use href="#wg-i-moon"/></svg></button>
                    </div>
                    <a class="wg-btn-ghost" href="{{ route('login') }}">{{ __('دخول') }}</a>
                    <a class="wg-btn-primary" href="{{ route('register') }}">{{ __('ابدأ الآن') }}</a>
                </div>
            @endauth
        </div>
    </div>
</nav>
<div class="wg-drawer-veil" data-wg-drawer-veil></div>

@if(session('success'))<div class="container px-3 mt-2" style="max-width:720px"><div class="alert alert-success mb-0 py-2 px-3 small d-flex align-items-start gap-2" data-flash><i class="fa-solid fa-circle-check mt-1"></i><span>{{ session('success') }}</span></div></div>@endif
@if($errors->any())<div class="container-fluid px-3 px-lg-4 mt-3" style="max-width:1600px"><div class="alert alert-danger mb-0"><strong>{{ __('راجع البيانات التالية:') }}</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif

<main class="container-fluid px-3 px-lg-4 wg-main">@yield('content')</main>

<footer class="container-fluid px-3 px-lg-4 wg-footer" style="max-width:1600px">
    <div class="wg-foot-text">
        <p>{{ __('WAY GO — تنقّل أذكى في الوادي الجديد.') }}</p>
        <p>{{ __('© :year WAY GO. كل الحقوق محفوظة.', ['year' => \App\Support\Digits::ar(date('Y'))]) }}</p>
        <p class="wg-foot-links"><a href="{{ route('privacy') }}">{{ __('الخصوصية') }}</a> <span aria-hidden="true">·</span> <a href="{{ route('terms') }}">{{ __('الشروط والاستخدام') }}</a></p>
    </div>
    {{-- The accounts WAYGO will have, drawn as one family: every mark is an inline SVG in
         currentColor, stroked at a single weight, so none of them reads heavier or smaller
         than its neighbours. GitHub is the repository itself, so that mark goes somewhere
         real; the other seven are placeholders until the account exists.
         Three marks are drawn to their own geometry, because the brand shape needs it:
         GitHub is the cat's outline, legs kept short so it does not read as a cat on
         stilts (the octocat silhouette stroked at this size closed up into a coin and
         read off-centre), X is the logo's two bars cut flat at the ends (a 45-degree
         saltire at 2 reads as a close button), and WhatsApp is a round bubble with a small
         tail and a solid handset inside it. The handset is the one filled element in the
         family on purpose: stroked, its two earpieces and body merge into a hook at 20px,
         so it is drawn as the solid receiver shape the mark actually uses and the bubble
         around it stays stroked. Each mark's ink is centred on the disc by where the eye
         reads its weight, not by its bounding box. --}}
    <div class="wg-foot-social" role="group" aria-label="{{ __('حسابات WAYGO') }}">
        <a class="wg-social" href="https://github.com/muohamed-ayed/waygo" target="_blank" rel="noopener noreferrer" aria-label="GitHub" title="GitHub">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><g transform="translate(12.4 12.2) scale(1.03) translate(-12 -12)"><path d="M15 20.6v-2.4a4.6 4.6 0 0 0-1.1-3.2c3 0 6.1-1.9 6.1-5.3.08-1.2-.27-2.4-1-3.4.28-1.1.28-2.3 0-3.4 0 0-1.1 0-3 1.4-2.6-.5-5.3-.5-7.9 0-1.9-1.4-3-1.4-3-1.4-.28 1.1-.28 2.3 0 3.4a5.3 5.3 0 0 0-1 3.4c0 3.4 3.1 5.3 6.1 5.3-.4.5-.7 1.05-.9 1.65-.15.55-.2 1.15-.15 1.75v2.4"/><path d="M8.9 17.2c-4.3 1.9-4.8-1.9-6.7-1.9"/></g></svg>
        </a>
        <button class="wg-social" type="button" aria-label="Gmail" title="Gmail">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="2.6" y="5.8" width="18.8" height="12.6" rx="2.8"/><path d="m4.4 8.6 7.6 5.2 7.6-5.2"/></svg>
        </button>
        <button class="wg-social" type="button" aria-label="Facebook" title="Facebook">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9.2"/><path d="M14.7 7.6h-.9c-1.3 0-2.1.8-2.1 2.1V17"/><path d="M10 12.2h4.4"/></svg>
        </button>
        <button class="wg-social" type="button" aria-label="YouTube" title="YouTube">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="2.6" y="5.2" width="18.8" height="13.6" rx="3.6"/><path d="M10.2 9.3 15.4 12l-5.2 2.7V9.3Z"/></svg>
        </button>
        <button class="wg-social" type="button" aria-label="Instagram" title="Instagram">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3.2" y="3.2" width="17.6" height="17.6" rx="5.2"/><circle cx="12" cy="12" r="4.1"/><circle cx="17" cy="7" r="1.05"/></svg>
        </button>
        <button class="wg-social" type="button" aria-label="X" title="X">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="butt" stroke-linejoin="miter" aria-hidden="true" focusable="false"><path d="M2.6 1.2 21.4 22.8"/><path d="M21.4 1.2 2.6 22.8"/></svg>
        </button>
        <button class="wg-social" type="button" aria-label="WhatsApp" title="WhatsApp">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 21l1.65-3.8a9 9 0 1 1 3.4 2.9l-5.05.9"/><g transform="translate(11.55 11.45) scale(.57) translate(-12 -12)"><path fill="currentColor" stroke="none" d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/></g></svg>
        </button>
        <button class="wg-social" type="button" aria-label="Telegram" title="Telegram">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20.7 4.3 3.5 10.9c-.6.2-.6 1 0 1.2l4.3 1.4 1.6 4.6c.2.6.9.7 1.2.2l2.3-2.7 4.2 3.1c.5.4 1.2.1 1.3-.5l3-13.1c.1-.6-.5-1.1-1.1-.8Z"/><path stroke-width="1.8" d="m9.1 13.3 7.9-5.9"/></svg>
        </button>
    </div>
    <div class="wg-foot-mark" aria-hidden="true"><span>WAY GO</span><svg class="wg-foot-palm"><use href="#wg-palm-color"/></svg></div>
</footer>

{{-- Bootstrap's JavaScript is for menus and modals, none of which a first paint needs,
     so it is fetched after the load event instead of competing with the page. --}}
<script>addEventListener('load',function(){var s=document.createElement('script');s.src=@json(asset('assets/bootstrap/js/bootstrap.bundle.min.js'));s.defer=true;document.body.appendChild(s);});</script>
{{-- A sign-in or sign-up screen has no map, so the library is not fetched there. --}}
@unless(View::hasSection('lazy-map') || request()->is('login*') || request()->is('register') || request()->is('password/*') || request()->is('verify-phone') || request()->is('phone/*'))
<script defer src="{{ asset('vendor/leaflet/leaflet.js') }}?v={{ \App\Support\AssetVersion::of('vendor/leaflet/leaflet.js') }}"></script>
@endunless
@unless(request()->is('/') || request()->is('login') || request()->is('register') || request()->is('password/*'))
@endunless
@unless(View::hasSection('lazy-map') || request()->is('login*') || request()->is('register') || request()->is('password/*') || request()->is('verify-phone') || request()->is('phone/*'))
<script defer src="{{ asset('vendor/leaflet/Leaflet.GoogleMutant.js') }}?v={{ \App\Support\AssetVersion::of('vendor/leaflet/Leaflet.GoogleMutant.js') }}"></script>
@endunless
{{-- For a lazy-map page: fetch the map library on demand, once. --}}
<script>
window.WG_loadLeaflet = function (done) {
  if (window.L) { done(); return; }
  if (window.__wgLeafletLoading) { window.__wgLeafletLoading.push(done); return; }
  window.__wgLeafletLoading = [done];
  var css = document.createElement('link');
  css.rel = 'stylesheet';
  css.href = @json(asset('vendor/leaflet/leaflet.css'));
  document.head.appendChild(css);
  var js = document.createElement('script');
  js.src = @json(asset('vendor/leaflet/leaflet.js'));
  js.onload = function () { (window.__wgLeafletLoading || []).forEach(function (fn) { try { fn(); } catch (e) {} }); };
  document.body.appendChild(js);
};
</script>
<script>document.addEventListener('DOMContentLoaded',function(){
/* Google Maps (satellite + hybrid) is the primary map when the key is set; Leaflet + Esri is the fallback.
   The library is fetched when a screen asks for it, not when the page merely carries a map box: the
   landing on a phone keeps its poster and never builds a map, and it used to download the whole Maps
   API for a map it does not draw. Ask by reading window.WG_GOOGLE_MAPS_READY (or WG.googleMap.ready()). */
window.WG_GOOGLE_KEY_SET = @json((bool) config('services.google_maps.key'));
(function () {
  var key = @json((string) config('services.google_maps.key'));
  var started = null;
  function start() {
  if (!document.querySelector('[data-map="google"]')) return Promise.resolve(false);
  if (!key) return Promise.resolve(false);
  /* A key in .env makes Google the basemap on every page that asks for a map. With no key the
     app never calls Google and the local tiles carry the map, so the demo runs with no internet. */
  var want = true;
  /* No lock between page loads: Google is tried again every time. A failure only switches this page to the fallback. */
  if (!want || navigator.onLine === false) return Promise.resolve(false);
  window.WG_GOOGLE_ON = true;
  /* Google reports the exact reason only in the console. Keep it so the fallback can say why. */
  var origErr = console.error;
  console.error = function () {
    try {
      var m = String(arguments[0] || '').match(/Google Maps JavaScript API (?:error|warning): ([A-Za-z]+)|Maps Demo Key limit/);
      if (m) sessionStorage.setItem('wg-gerr', m[1] || 'OverQuotaMapError'); window.WG_GOOGLE_DIAG = { code: m[1] || 'OverQuotaMapError', hint: '' };
      /* A demo key over its daily limit reports here and never calls gm_authFailure, so the map would
         otherwise stay on Google's grey "this page did not load Google Maps correctly" panel. */
      if (m) { try { if (window.WG && WG.googleMap && WG.googleMap.fallback) WG.googleMap.fallback(); } catch (e) {} }
    } catch (e) {}
    return origErr.apply(console, arguments);
  };
  /* A key Google rejects (referrer, quota, API not enabled) drops the map back to the local
     tiles: no reload, no message on screen. The reason stays in localStorage for support. */
  window.gm_authFailure = function () {
    var why = ''; try { why = sessionStorage.getItem('wg-gerr') || 'AuthFailure'; } catch (e) {} window.WG_GOOGLE_DIAG = { code: why, hint: '' }; console.warn('[WayGo] Google Maps failed (' + why + '). Using the Esri fallback for this page; Google is retried on the next load.');
    try { if (window.WG && WG.googleMap && WG.googleMap.fallback) WG.googleMap.fallback(); } catch (e) {}
    try { document.dispatchEvent(new Event('wg-google-failed')); } catch (e) {}
  };
  return new Promise(function (resolve) {
    var done = false;
    var finish = function (ok) { if (!done) { done = true; resolve(ok); } };
    window.__wgMapsReady = function () { finish(true); };
    var s = document.createElement('script');
    s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(key) + '&libraries=places&v=weekly&language=' + (window.WG_LOCALE === 'en' ? 'en' : 'ar') + '&region=EG&loading=async&callback=__wgMapsReady';
    s.async = true; s.defer = true;
    s.onerror = function () { console.warn('[WayGo] Google Maps script did not load (network or blocked). Using the Esri fallback.'); finish(false); };
    document.head.appendChild(s);
    setTimeout(function () { if (!done) console.warn('[WayGo] Google Maps did not answer in 7 s. Using the Esri fallback.'); finish(false); }, 7000);
  });
  }
  try {
    Object.defineProperty(window, 'WG_GOOGLE_MAPS_READY', {
      configurable: true,
      get: function () { if (!started) { started = start(); } return started; }
    });
  } catch (e) {
    /* A browser without defineProperty on window loads it the old way. */
    window.WG_GOOGLE_MAPS_READY = start();
  }
})();
window.WG_ZONES_URL = @json(asset('geo/zones.json'));
window.WG_ROADS_URL = @json(asset('geo/roads.json'));
window.WG_TILES_URL = @json(asset('tiles'));
window.WG_TILES_LABELS_URL = @json(asset('tiles-labels'));
window.WG_GEO_URL = @json(asset('geo/localities.json'));
});</script>
<script>
/* Bootstrap modals nested inside a hidden tab pane can never open: move them to body once. */
document.addEventListener('DOMContentLoaded', () => {
  /* Visible, calm note when Google Maps is unavailable and the backup map is in use. */
  if (window.WG_GOOGLE_DIAG) {
    document.querySelectorAll('[data-map="google"]:not(#heroMap)').forEach((el) => {
      const host = el.parentElement; if (!host) return;
      if (getComputedStyle(host).position === 'static') host.style.position = 'relative';
      const n = document.createElement('div'); n.className = 'wg-map-diag';
      n.title = window.WG_GOOGLE_DIAG.hint || '';
      n.textContent = '{{ __("Google Maps غير متاح · ") }}' + window.WG_GOOGLE_DIAG.code;
      host.appendChild(n);
    });
  }
  /* No provider button on the map. The demo draws from the tiles that ship with the app, and a
     Google logo over a local tile map only invites the wrong question on stage. */
  document.querySelectorAll('.modal').forEach((m) => { if (m.parentElement !== document.body) document.body.appendChild(m); });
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
{{-- The language and the dictionary are set before any page script runs: a deferred script's
     DOMContentLoaded handler runs before this layout's own handler, so a label it wrote then was
     looked up in an empty dictionary and stayed Arabic. --}}
<script>
window.WG_LOCALE = @json(app()->getLocale());
window.WG_I18N = @json(app()->getLocale() === 'en' ? \App\Support\Translator::forPage() : new \stdClass);
</script>
<script defer src="{{ asset('js/waygo-digits.js') }}?v={{ \App\Support\AssetVersion::of('js/waygo-digits.js') }}"></script>
{{-- The map, the fleet and the place picker live in waygo.js. The bundle is a minified build of
     an older copy of the same library, so it has to load FIRST: loaded after the source it
     overwrote WG.googleMap and every map fix made in the source never reached the screen. --}}
<script defer src="{{ asset('js/waygo.bundle.js') }}?v={{ \App\Support\AssetVersion::of('js/waygo.bundle.js') }}"></script>
<script defer src="{{ asset('js/waygo.js') }}?v={{ \App\Support\AssetVersion::of('js/waygo.js') }}"></script>
<script defer src="{{ asset('js/shell.js') }}?v={{ \App\Support\AssetVersion::of('js/shell.js') }}"></script>
<script>document.addEventListener('DOMContentLoaded',function(){
/* Guard: a half-copied or cached tree can leave waygo.js older than the page. Never let that kill the page. */
(function () {
  var need = ['route', 'api', 'toast'];
  var WG = window.WG || {};
  var missing = need.filter(function (k) { return !WG[k]; });
  if (!missing.length) return;
  window.WG = WG;
  if (!WG.placePicker) WG.placePicker = function () {};
  try { console.error('[WAYGO] public/js/waygo.js is older than this page. Missing: ' + missing.join(', ')); } catch (e) {}
  /* No automatic reload: a reload while the rider is choosing points throws away the quote
     they just asked for. A missing bundle shows the notice below and nothing else. */
  document.addEventListener('DOMContentLoaded', function () {
    var b = document.createElement('div');
    b.setAttribute('role', 'alert');
    b.style.cssText = 'position:fixed;inset-inline:12px;bottom:12px;z-index:3000;padding:.8rem 1rem;border-radius:14px;background:#2a2112;color:#f3e6bd;border:1px solid #c9a24b;font:600 .85rem Cairo,sans-serif';
    b.textContent = '{{ __("ملفات الواجهة قديمة أو ناقصة (public/js/waygo.bundle.js). انسخ ملفات الحزمة الجديدة كلها ثم اعمل Ctrl+F5.") }}';
    document.body.appendChild(b);
  });
})();
});</script>
@yield('scripts')
{{-- Landing motion upgrade: GSAP, ScrollTrigger and Lenis, self-hosted because the demo LAN may
     have no internet. Only a page that declares @section('motion') gets them, they load after the
     load event one file at a time, and a missing file simply leaves the CSS reveal in charge. --}}
@if(View::hasSection('motion'))
<script>
addEventListener('load', function () {
  /* Reduced motion, or the app's own reduced-motion switch: never spend the bytes. */
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
      document.documentElement.getAttribute('data-motion') === 'reduced') return;
  var queue = [
    @json(asset('vendor/gsap/gsap.min.js')),
    @json(asset('vendor/gsap/ScrollTrigger.min.js')),
    @json(asset('vendor/lenis/lenis.min.js')),
    @json(asset('js/waygo-motion.js')),
    @json(asset('js/wow.js'))
  ];
  (function next() {
    var src = queue.shift();
    if (!src) return;
    var s = document.createElement('script');
    s.src = src;
    s.onload = next;
    s.onerror = next;
    document.body.appendChild(s);
  })();
});
</script>
@endif
<script>if('serviceWorker' in navigator){window.addEventListener('load',function(){navigator.serviceWorker.register('/sw.js').catch(function(){});});}</script>
{{-- The welcome tour is for riders and captains; an admin lands straight on the dashboard. --}}
@if(! (auth()->user()?->role === 'admin'))
@include('partials.onboarding-tour')
@endif
@include('layouts.partials.mobile-nav')
<script>
// Number fields take a decimal keypad on mobile, and the value stays Latin like every other
// number in the interface (see app/Support/Digits.php). A rider or an admin who types
// Arabic-Indic digits still submits Latin ones.
(function () {
  var AR = ['\u0660','\u0661','\u0662','\u0663','\u0664','\u0665','\u0666','\u0667','\u0668','\u0669'];
  function toEn(s) { return String(s).replace(/[\u0660-\u0669]/g, function (d) { return String(AR.indexOf(d)); }); }
  function dress(input) {
    if (input.dataset.digitsReady) { return; }
    input.dataset.digitsReady = '1';
    if (input.type === 'number') { input.type = 'text'; input.setAttribute('inputmode', 'decimal'); }
  }
  document.querySelectorAll('input[type="number"]').forEach(dress);
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || !form.querySelectorAll) { return; }
    form.querySelectorAll('input[data-digits-ready]').forEach(function (i) { i.value = toEn(i.value); });
  }, true);
})();
</script>

{{-- Network notice: navigator.onLine alone gives false alarms on a phone (a captive portal,
     a blocked favicon, a slow first byte). The app's own health route decides, and while it
     answers the notice stays hidden. --}}
<script>
(function () {
  var probeUrl = @json(url('/up'));
  function probe() {
    /* A background tab does not need a health check: the 25s timer used to keep hitting
       /up with the page hidden (measured 3 hits in 60s on a still page). */
    if (document.hidden) return;
    var ctrl = window.AbortController ? new AbortController() : null;
    var t = setTimeout(function () { if (ctrl) { try { ctrl.abort(); } catch (e) {} } }, 5000);
    fetch(probeUrl, { cache: 'no-store', credentials: 'same-origin', signal: ctrl ? ctrl.signal : undefined })
      .then(function (r) { clearTimeout(t); document.body.classList.toggle('wg-net-ok', !!r && r.ok); })
      .catch(function () { clearTimeout(t); document.body.classList.remove('wg-net-ok'); });
  }
  probe();
  setInterval(probe, 25000);
  window.addEventListener('online', probe);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) probe(); });
})();
</script>

{{-- Zoom band for marker sizing: the bundle marks far and mid; the near band is derived here so
     the same rule holds without rebuilding it. --}}
<script>
(function () {
  var apply = function (c) {
    if (!c || !c.classList) return;
    var near = !c.classList.contains('wg-zoom-far') && !c.classList.contains('wg-zoom-mid');
    c.classList.toggle('wg-zoom-near', near);
  };
  var obs = new MutationObserver(function (ms) { ms.forEach(function (m) { apply(m.target); }); });
  var watch = function () {
    Array.prototype.forEach.call(document.querySelectorAll('.leaflet-container'), function (c) {
      apply(c); obs.observe(c, { attributes: true, attributeFilter: ['class'] });
    });
  };
  watch(); setTimeout(watch, 1500); setTimeout(watch, 4000);
  /* The tiles on disk stop at z14. Past that the map only stretches pixels into a blur, so the
     zoom stops where the imagery is still sharp and the labels are still readable. */
  var capZoom = function () {
    var m = window.WG_MAP_INSTANCE;
    if (!m || typeof m.setMaxZoom !== 'function') return;
    /* Offline the base is the tiles on disk, which stop at z14: never blow them up past that.
       Online the imagery is sharp to z18, so that is the ceiling. */
    m.setMaxZoom(navigator.onLine === false ? 14 : 18);
  };
  setTimeout(capZoom, 2000); setTimeout(capZoom, 5000);
})();
</script>
</body>
</html>
