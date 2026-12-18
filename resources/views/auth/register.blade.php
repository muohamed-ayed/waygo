{{-- The sign-up form: the account, the role and the car. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('إنشاء حساب جديد'))
@section('lazy-map')@endsection
@section('content')
@php
    /* The date is three Arabic fields, not the browser's mm/dd/yyyy control: a native date input
       renders in the browser's own locale and shows a Latin placeholder in an Arabic form. */
    $oldDob = old('date_of_birth');
    $dob = $oldDob ? \Illuminate\Support\Carbon::parse($oldDob) : null;
    $years = range((int) now()->subYears(18)->format('Y'), (int) now()->subYears(90)->format('Y'));
    $months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
@endphp
@component('auth._shell', ['icon' => 'fa-user-plus', 'title' => e(__('إنشاء حساب جديد في')) . ' <bdi class="ds-brandmark">Way Go</bdi>', 'sub' => __('أنشئ حسابك الآن للانضمام إلى منصة النقل الذكي بالوادي الجديد (الخارجة والداخلة)')])
    <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data" id="registerForm">
      @csrf

      <div class="row g-3" id="regFields">
        <div class="col-12">
          <label class="ds-flabel" for="regName">{{ __('الاسم الكامل') }}</label>
          <input id="regName" type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required autofocus placeholder="{{ __('اكتب اسمك الثلاثي') }}">
          @error('name')<div class="ds-ferr">{{ $message }}</div>@enderror
        </div>

        <div class="col-12">
          <label class="ds-flabel" for="regEmail">{{ __('البريد الإلكتروني') }}</label>
          <input id="regEmail" type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required placeholder="name@example.com" dir="ltr">
          @error('email')<div class="ds-ferr">{{ $message }}</div>@enderror
        </div>

        <div class="col-12">
          <label class="ds-flabel" for="regRole">{{ __('نوع الحساب') }}</label>
          <select id="regRole" name="role" class="form-select @error('role') is-invalid @enderror" required>
            <option value="passenger" {{ old('role') == 'passenger' ? 'selected' : '' }}>{{ __('راكب (مستخدم عادي)') }}</option>
            <option value="driver" {{ old('role') == 'driver' ? 'selected' : '' }}>{{ __('كابتن / سائق (يتطلب موافقة الإدارة)') }}</option>
          </select>
          @error('role')<div class="ds-ferr">{{ $message }}</div>@enderror
        </div>

        <div class="col-12" id="dobBox">
          <label class="ds-flabel">{{ __('تاريخ الميلاد') }}</label>
          <div class="ds-dategrp" data-date-group>
            <select class="form-select ds-dsel" data-d="d" aria-label="{{ __('اليوم') }}">
              <option value="">{{ __('يوم') }}</option>
              @for($i = 1; $i <= 31; $i++)
                <option value="{{ $i }}" @selected($dob && (int) $dob->format('j') === $i)>{{ \App\Support\Digits::ar((string) $i) }}</option>
              @endfor
            </select>
            <select class="form-select ds-dsel" data-d="m" aria-label="{{ __('الشهر') }}">
              <option value="">{{ __('شهر') }}</option>
              @foreach($months as $i => $label)
                <option value="{{ $i + 1 }}" @selected($dob && (int) $dob->format('n') === $i + 1)>{{ $label }}</option>
              @endforeach
            </select>
            <select class="form-select ds-dsel" data-d="y" aria-label="{{ __('السنة') }}">
              <option value="">{{ __('سنة') }}</option>
              @foreach($years as $y)
                <option value="{{ $y }}" @selected($dob && (int) $dob->format('Y') === $y)>{{ \App\Support\Digits::ar((string) $y) }}</option>
              @endforeach
            </select>
            <input type="hidden" name="date_of_birth" id="dobInput" value="{{ $oldDob }}">
          </div>
          <div class="ds-fhint" id="dobAgeHint" hidden>{{ __('الكباتن لازم يكونوا 18 سنة أو أكتر.') }}</div>
          @error('date_of_birth')<div class="ds-ferr">{{ $message }}</div>@enderror
        </div>

        <div class="col-12">
          <label class="ds-flabel" for="regPhone">{{ __('رقم الهاتف المحمول') }}</label>
          <input id="regPhone" type="tel" name="phone" inputmode="numeric" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" required placeholder="01xxxxxxxxx" dir="ltr">
          @error('phone')<div class="ds-ferr">{{ $message }}</div>@enderror
        </div>

        <div class="col-12">
          <label class="ds-flabel" for="regCity">{{ __('مركز العمل / السكن') }}</label>
          <select id="regCity" name="city" class="form-select @error('city') is-invalid @enderror" required>
            <option value="El Kharga" {{ old('city') === 'El Kharga' ? 'selected' : '' }}>{{ __('الخارجة') }}</option>
            <option value="Dakhla" {{ old('city') === 'Dakhla' ? 'selected' : '' }}>{{ __('الداخلة') }}</option>
            <option value="Farafra" {{ old('city') === 'Farafra' ? 'selected' : '' }}>{{ __('الفرافرة') }}</option>
            <option value="Paris" {{ old('city') === 'Paris' ? 'selected' : '' }}>{{ __('باريس') }}</option>
          </select>
          @error('city')<div class="ds-ferr">{{ $message }}</div>@enderror
        </div>

        <div id="driverFields" class="row g-3 mt-1" style="display: {{ old('role') === 'driver' ? 'flex' : 'none' }};">
          <div class="col-12 col-md-6"><label class="ds-flabel">{{ __('الرقم القومي') }}</label><input name="national_id" value="{{ old('national_id') }}" class="form-control" inputmode="numeric" maxlength="14"></div>
          <div class="col-12 col-md-6"><label class="ds-flabel">{{ __('رقم رخصة القيادة') }}</label><input name="driving_license" value="{{ old('driving_license') }}" class="form-control"></div>
          <div class="col-12"><label class="ds-flabel">{{ __('بيانات المركبة') }}</label><input name="vehicle_details" value="{{ old('vehicle_details') }}" class="form-control" placeholder="{{ __('النوع والموديل ورقم اللوحة') }}"></div>
          <div class="col-12">
            <label class="ds-flabel">{{ __('نوع الكابتن') }}</label>
            <select name="captain_kind" id="captainKind" class="form-select @error('captain_kind') is-invalid @enderror">
              <option value="city" {{ old('captain_kind', 'city') === 'city' ? 'selected' : '' }}>{{ __('كابتن مدينة') }}</option>
              <option value="centers_station" {{ old('captain_kind') === 'centers_station' ? 'selected' : '' }}>{{ __('كابتن موقف المراكز (محطة)') }}</option>
              <option value="villages_station" {{ old('captain_kind') === 'villages_station' ? 'selected' : '' }}>{{ __('كابتن موقف القرى (محطة)') }}</option>
            </select>
            @error('captain_kind')<div class="ds-ferr">{{ $message }}</div>@enderror
          </div>
          <div class="col-12" id="vehicleTypeBox">
            <label class="ds-flabel">{{ __('نوع المركبة') }}</label>
            <select name="vehicle_type" id="vehicleType" class="form-select @error('vehicle_type') is-invalid @enderror">
              <option value="car" {{ old('vehicle_type', 'car') === 'car' ? 'selected' : '' }}>{{ __('سيارة') }}</option>
              <option value="scooter" {{ old('vehicle_type') === 'scooter' ? 'selected' : '' }}>{{ __('سكوتر') }}</option>
              <option value="motorcycle" {{ old('vehicle_type') === 'motorcycle' ? 'selected' : '' }}>{{ __('دراجة نارية') }}</option>
            </select>
            @error('vehicle_type')<div class="ds-ferr">{{ $message }}</div>@enderror
          </div>
          <div class="col-12" id="stationBox" style="display: none;">
            <label class="ds-flabel">{{ __('الموقف (المحطة) اللي هتشتغل منه') }}</label>
            <select name="home_station_id" id="homeStation" class="form-select @error('home_station_id') is-invalid @enderror">
              <option value="">{{ __('اختار الموقف') }}</option>
              @foreach ($centerStations ?? [] as $st)
                <option value="{{ $st->id }}" data-kind="centers_station" {{ (string) old('home_station_id') === (string) $st->id ? 'selected' : '' }}>{{ $st->name_ar }}</option>
              @endforeach
              @foreach ($villageStations ?? [] as $st)
                <option value="{{ $st->id }}" data-kind="villages_station" {{ (string) old('home_station_id') === (string) $st->id ? 'selected' : '' }}>{{ $st->name_ar }}</option>
              @endforeach
            </select>
            <div class="ds-fhint">{{ __('كابتن الموقف بيشتغل بميكروباص على خطوط بين المراكز والقرى.') }}</div>
            @error('home_station_id')<div class="ds-ferr">{{ $message }}</div>@enderror
          </div>
          <div class="col-12" id="vehicleClassBox" style="display: none;">
            {{-- Turbo seats 15, regular seats 14: he picks the car, never the number of seats. --}}
            <label class="ds-flabel" for="vehicleClass">{{ __('نوع العربية') }}</label>
            <select name="vehicle_class" id="vehicleClass" class="form-select @error('vehicle_class') is-invalid @enderror">
              @foreach(\App\Support\VehicleClass::options() as $classValue => $classLabel)
                <option value="{{ $classValue }}" @selected(old('vehicle_class', 'regular') === $classValue)>{{ $classLabel }} · {{ \App\Support\Digits::ar((string) \App\Support\VehicleClass::seats($classValue)) }} {{ __('مقعد') }}</option>
              @endforeach
            </select>
            <div class="ds-fhint">{{ __('المقاعد بتتبع نوع العربية: التيربو ١٥ مقعد والعادي ١٤.') }}</div>
            @error('vehicle_class')<div class="ds-ferr">{{ $message }}</div>@enderror
          </div>
          <div class="col-12 col-md-6"><label class="ds-flabel">{{ __('صورة البطاقة (الأمام)') }}</label><input type="file" name="id_front" accept="image/jpeg,image/png" class="form-control"></div>
          <div class="col-12 col-md-6"><label class="ds-flabel">{{ __('صورة البطاقة (الخلف)') }}</label><input type="file" name="id_back" accept="image/jpeg,image/png" class="form-control"></div>
          <div class="col-12 col-md-6"><label class="ds-flabel">{{ __('صورة رخصة القيادة') }}</label><input type="file" name="license_document" accept="image/jpeg,image/png" class="form-control"></div>
          <div class="col-12"><div class="ds-fhint">{{ __('بيانات الكابتن لن تُفعّل إلا بعد مراجعة الإدارة.') }}</div></div>
        </div>

        <div class="col-12">
          <label class="ds-flabel" for="regPass">{{ __('كلمة المرور') }}</label>
          <input id="regPass" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required placeholder="********" autocomplete="new-password">
          @error('password')<div class="ds-ferr">{{ $message }}</div>@enderror
        </div>
      </div>

      <button type="submit" class="ds-cta ds-authcta">{{ __('تسجيل حساب جديد') }}</button>

      <p class="ds-authterms">
        {{ __('بإنشاء الحساب أنت موافق على') }} <a href="{{ route('terms') }}" target="_blank">{{ __('الشروط') }}</a> {{ __('و') }}<a href="{{ route('privacy') }}" target="_blank">{{ __('الخصوصية') }}</a>.
      </p>
      <div class="ds-authalt">
        <span class="wg-muted">{{ __('لديك حساب بالفعل؟') }}</span>
        <a href="{{ route('login.form') }}">{{ __('سجل دخولك الآن') }}</a>
      </div>
    </form>
@endcomponent
@endsection
@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var role = document.querySelector('[name="role"]');
        var fields = document.getElementById('driverFields');
        var requiredNames = ['national_id', 'driving_license', 'vehicle_details', 'id_front', 'id_back', 'license_document'];
        function toggleDriverFields() {
            var isDriver = role.value === 'driver';
            fields.style.display = isDriver ? 'flex' : 'none';
            requiredNames.forEach(function (name) { var input = document.querySelector('[name="' + name + '"]'); if (input) input.required = isDriver; });
            /* The field is on the form for everyone; only the 18+ requirement follows the type. */
            var hint = document.getElementById('dobAgeHint');
            if (hint) { hint.hidden = !isDriver; }
            var dob = document.getElementById('dobBox');
            if (dob) {
                Array.prototype.forEach.call(dob.querySelectorAll('select'), function (sel) { sel.required = isDriver; });
            }
        }
        role.addEventListener('change', toggleDriverFields);
        toggleDriverFields();
    });
</script>
<script>
(function () {
    // Captain kind: city captains pick a vehicle type, station captains pick their station and car.
    var role = document.querySelector('[name="role"]'), kind = document.getElementById('captainKind');
    var vBox = document.getElementById('vehicleTypeBox'), sBox = document.getElementById('stationBox');
    var vSel = document.getElementById('vehicleType'), stSel = document.getElementById('homeStation');
    var cBox = document.getElementById('vehicleClassBox'), cSel = document.getElementById('vehicleClass');
    if (!role || !kind || !stSel) { return; }
    function sync() {
        var isDriver = role.value === 'driver', k = kind.value, station = k !== 'city';
        vBox.style.display = station ? 'none' : '';
        sBox.style.display = station ? '' : 'none';
        vSel.disabled = !isDriver || station;
        stSel.disabled = !isDriver || !station;
        stSel.required = isDriver && station;
        /* The class belongs to the station car only: a city captain never sends one. */
        if (cBox && cSel) {
            cBox.style.display = station ? '' : 'none';
            cSel.disabled = !isDriver || !station;
            cSel.required = isDriver && station;
        }
        Array.prototype.forEach.call(stSel.options, function (o) {
            if (!o.value) { return; }
            var show = o.getAttribute('data-kind') === k;
            o.hidden = !show; o.disabled = !show;
            if (!show && o.selected) { stSel.value = ''; }
        });
    }
    role.addEventListener('change', sync); kind.addEventListener('change', sync); sync();
})();
</script>
<script>
(function () {
    // The three date fields are one value: the hidden input the server validates is assembled here,
    // so the route, the rules and the column stay exactly as they were.
    var group = document.querySelector('[data-date-group]');
    if (!group) { return; }
    var out = document.getElementById('dobInput');
    var d = group.querySelector('[data-d="d"]'), m = group.querySelector('[data-d="m"]'), y = group.querySelector('[data-d="y"]');
    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function sync() {
        var ok = d.value && m.value && y.value;
        out.value = ok ? y.value + '-' + pad(parseInt(m.value, 10)) + '-' + pad(parseInt(d.value, 10)) : '';
        var bad = false;
        if (ok) {
            var made = new Date(out.value + 'T00:00:00');
            bad = made.getDate() !== parseInt(d.value, 10) || made.getMonth() + 1 !== parseInt(m.value, 10);
        }
        d.setCustomValidity(bad ? 'التاريخ ده مش موجود. راجع اليوم والشهر.' : '');
    }
    [d, m, y].forEach(function (el) { el.addEventListener('change', sync); });
    document.querySelector('[name="role"]').addEventListener('change', sync);
    sync();
})();
</script>
{{-- Two steps: identity first, then the account itself. Done in the browser on top of the existing
     single POST, so the server validation and the route stay exactly as they were; with JavaScript
     off the whole form still shows. The submit button is moved, never the form: hiding the form's
     own ancestor is what emptied this page. --}}
<script>
(function () {
    var form = document.getElementById('registerForm');
    if (!form) return;
    var row = document.getElementById('regFields');
    if (!row) return;

    var step1Names = ['name', 'email', 'date_of_birth', 'role', 'phone', 'city'];
    var step1 = [], step2 = [];
    Array.prototype.forEach.call(row.children, function (col) {
        var field = col.querySelector('[name]');
        var name = field ? field.getAttribute('name') : '';
        (step1Names.indexOf(name) >= 0 ? step1 : step2).push(col);
    });
    if (!step1.length) return;
    var driver = form.querySelector('#driverFields');
    if (driver && step2.indexOf(driver) < 0) step2.push(driver);
    var submit = form.querySelector('button[type="submit"]');
    if (submit) step2.push(submit);

    var bar = document.createElement('div');
    bar.className = 'ds-regbar';
    bar.innerHTML = '<span class="ds-regpill is-on">1 · ' + @json(__('بياناتك')) + '</span><span class="ds-regpill">2 · ' + @json(__('الحساب')) + '</span>';
    row.parentElement.insertBefore(bar, row);

    var next = document.createElement('button');
    next.type = 'button';
    next.className = 'ds-cta ds-authcta';
    next.textContent = 'التالي';
    row.parentElement.insertBefore(next, row.nextSibling);

    function toggle(el, hidden) {
        if (!el || el === form || el.contains(form)) return;
        el.classList.toggle('d-none', hidden);
    }
    function show(step) {
        step1.forEach(function (el) { toggle(el, step !== 1); });
        step2.forEach(function (el) { toggle(el, step !== 2); });
        toggle(next, step === 2);
        bar.children[0].classList.toggle('is-on', step === 1);
        bar.children[1].classList.toggle('is-on', step === 2);
    }

    next.addEventListener('click', function () {
        var bad = null;
        step1.forEach(function (el) {
            var f = el.querySelector('input, select');
            if (!bad && f && !f.checkValidity()) bad = f;
        });
        if (bad) { bad.reportValidity(); return; }
        show(2);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    // A rejected submit means the server found something: open the step that holds the error.
    var invalidInStep1 = step1.some(function (el) { return el.querySelector('.is-invalid'); });
    show(form.querySelector('.is-invalid') && !invalidInStep1 ? 2 : 1);
})();
</script>
@endsection
