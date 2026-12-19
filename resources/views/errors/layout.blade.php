{{-- Shared shell for every error page: no auth, no database, no layout dependencies,
     so it still renders when the app is broken. Arabic copy, brand colours, one way back. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') · WAYGO</title>
    <meta name="theme-color" content="#06100c">
    @include('partials.favicon')
    <link rel="stylesheet" href="{{ asset('assets/fonts/cairo/cairo.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/bootstrap/css/' . (app()->getLocale() === 'en' ? 'bootstrap.min.css' : 'bootstrap.rtl.min.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/waygo.bundle.css') }}">
    {{-- The shell sheet carries the outline button's colours; without it the 404's
         secondary button is white-on-white in the light theme. --}}
    <link rel="stylesheet" href="{{ asset('css/shell.css') }}">
    <style>
        .wg-error-wrap { min-height: 100vh; display: grid; place-items: center; padding: 24px; }
        .wg-error-card { max-width: 520px; width: 100%; text-align: center; }
        .wg-error-code { font-size: clamp(64px, 18vw, 120px); font-weight: 800; line-height: 1; letter-spacing: -2px; }
        .wg-error-actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin-top: 22px; }
    </style>
</head>
<body>
<div class="wg-error-wrap">
    <div class="wg-card p-4 p-md-5 wg-error-card">
        <div class="h5 mb-4" style="letter-spacing:.18em;color:var(--wg-gold,#c9a227)">WAYGO</div>
        <div class="wg-error-code">@yield('code')</div>
        <h1 class="h4 mt-3 mb-2">@yield('title')</h1>
        <p class="wg-muted mb-0">@yield('message')</p>
        <div class="wg-error-actions">
            <a href="{{ url('/') }}" class="btn btn-primary px-4">{{ __('الرئيسية') }}</a>
            <button type="button" class="btn btn-outline-light px-4" onclick="history.back()">{{ __('رجوع') }}</button>
        </div>
    </div>
</div>
</body>
</html>
