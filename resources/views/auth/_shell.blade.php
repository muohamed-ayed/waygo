{{-- One card for every way in: same head, same fields, same button as the rest of Way Go.
     Every auth screen renders through this file, so the way in looks like the app after it. --}}
<div class="ds-screen ds-auth">
  <div class="ds-authcard">
    <div class="ds-authhead">
      @isset($icon)<div class="ds-authico"><i class="fa-solid {{ $icon }}"></i></div>@endisset
      <h1 class="ds-authtitle">{!! $title !!}</h1>
      @isset($sub)<p class="ds-authsub">{{ $sub }}</p>@endisset
    </div>
    {{ $slot }}
  </div>
</div>
