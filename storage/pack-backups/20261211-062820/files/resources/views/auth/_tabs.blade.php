{{-- Both ways in sit side by side with equal weight on every sign-in screen. --}}
<div class="wg-gl-tabs mb-3" role="group" aria-label="{{ __('طريقة الدخول') }}">
  <a class="wg-gl-tab {{ ($active ?? '') === 'phone' ? 'active' : '' }}" href="{{ route('login.form') }}">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="3" width="10" height="18" rx="2.5"/><path d="M11 18h2"/></svg>{{ __('بالموبايل') }}
  </a>
  <a class="wg-gl-tab {{ ($active ?? '') === 'email' ? 'active' : '' }}" href="{{ route('login.email') }}">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5.5" width="18" height="13" rx="2.5"/><path d="m4 7.5 8 6 8-6"/></svg>{{ __('بالإيميل') }}
  </a>
</div>
