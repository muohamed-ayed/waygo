@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="wg-card p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="d-inline-flex align-items-center justify-content-center wg-inset text-warning mb-3" style="width: 60px; height: 60px; font-size: 24px;">
                    <i class="fa-solid fa-user-plus"></i>
                </div>
                <h3 class="wg-title mb-1">إنشاء حساب جديد في Way Go</h3>
                <p class="wg-muted small">أنشئ حسابك الآن للانضمام إلى منصة النقل الذكي بالوادي الجديد (الخارجة والداخلة)</p>
            </div>

            <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data">
                @csrf

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">{{ __('الاسم الكامل') }}</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-user text-muted"></i></span>
                            <input type="text" name="name" class="form-control border-start-0 rounded-end-4 @error('name') is-invalid @enderror" value="{{ old('name') }}" required autofocus placeholder="اكتب اسمك الثلاثي">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">{{ __('البريد الإلكتروني') }}</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-envelope text-muted"></i></span>
                            <input type="email" name="email" class="form-control border-start-0 rounded-end-4 @error('email') is-invalid @enderror" value="{{ old('email') }}" required placeholder="name@example.com">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">تاريخ الميلاد (لمن هم 18 عاماً فأكثر)</label>
                        <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" class="form-control" max="{{ now()->subYears(18)->toDateString() }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">{{ __('نوع الحساب') }}</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-id-badge text-muted"></i></span>
                            <select name="role" class="form-select border-start-0 rounded-end-4 @error('role') is-invalid @enderror" required>
                                <option value="passenger" {{ old('role') == 'passenger' ? 'selected' : '' }}>راكب (مستخدم عادي)</option>
                                <option value="driver" {{ old('role') == 'driver' ? 'selected' : '' }}>كابتن / سائق (يتطلب موافقة الإدارة)</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">{{ __('رقم الهاتف المحمول') }}</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-phone text-muted"></i></span>
                            <input type="text" name="phone" class="form-control border-start-0 rounded-end-4 @error('phone') is-invalid @enderror" value="{{ old('phone') }}" required placeholder="010xxxxxxxx">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">{{ __('مركز العمل / السكن') }}</label>
                        <select name="city" class="form-select @error('city') is-invalid @enderror" required>
                            <option value="El Kharga" {{ old('city') === 'El Kharga' ? 'selected' : '' }}>{{ __('الخارجة') }}</option>
                            <option value="Dakhla" {{ old('city') === 'Dakhla' ? 'selected' : '' }}>{{ __('الداخلة') }}</option>
                            <option value="Farafra" {{ old('city') === 'Farafra' ? 'selected' : '' }}>{{ __('الفرافرة') }}</option>
                        </select>
                    </div>
                    <div id="driverFields" class="row g-3 mt-1" style="display: {{ old('role') === 'driver' ? 'flex' : 'none' }};">
                        <div class="col-md-6"><label class="form-label small fw-bold">{{ __('الرقم القومي') }}</label><input name="national_id" value="{{ old('national_id') }}" class="form-control" inputmode="numeric" maxlength="14"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">{{ __('رقم رخصة القيادة') }}</label><input name="driving_license" value="{{ old('driving_license') }}" class="form-control"></div>
                        <div class="col-12"><label class="form-label small fw-bold">{{ __('بيانات المركبة') }}</label><input name="vehicle_details" value="{{ old('vehicle_details') }}" class="form-control" placeholder="النوع والموديل ورقم اللوحة"></div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">نوع الكابتن</label>
                            <select name="captain_kind" id="captainKind" class="form-select @error('captain_kind') is-invalid @enderror">
                                <option value="city" {{ old('captain_kind', 'city') === 'city' ? 'selected' : '' }}>كابتن مدينة</option>
                                <option value="centers_station" {{ old('captain_kind') === 'centers_station' ? 'selected' : '' }}>كابتن موقف المراكز (محطة)</option>
                                <option value="villages_station" {{ old('captain_kind') === 'villages_station' ? 'selected' : '' }}>كابتن موقف القرى (محطة)</option>
                            </select>
                            @error('captain_kind')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12" id="vehicleTypeBox">
                            <label class="form-label small fw-bold">{{ __('نوع المركبة') }}</label>
                            <select name="vehicle_type" id="vehicleType" class="form-select @error('vehicle_type') is-invalid @enderror">
                                <option value="car" {{ old('vehicle_type', 'car') === 'car' ? 'selected' : '' }}>{{ __('سيارة') }}</option>
                                <option value="scooter" {{ old('vehicle_type') === 'scooter' ? 'selected' : '' }}>{{ __('سكوتر') }}</option>
                                <option value="motorcycle" {{ old('vehicle_type') === 'motorcycle' ? 'selected' : '' }}>{{ __('دراجة نارية') }}</option>
                            </select>
                            @error('vehicle_type')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12" id="stationBox" style="display: none;">
                            <label class="form-label small fw-bold">{{ __('الموقف (المحطة) اللي هتشتغل منه') }}</label>
                            <select name="home_station_id" id="homeStation" class="form-select @error('home_station_id') is-invalid @enderror">
                                <option value="">{{ __('اختار الموقف') }}</option>
                                @foreach ($centerStations ?? [] as $st)
                                    <option value="{{ $st->id }}" data-kind="centers_station" {{ (string) old('home_station_id') === (string) $st->id ? 'selected' : '' }}>{{ $st->name_ar }}</option>
                                @endforeach
                                @foreach ($villageStations ?? [] as $st)
                                    <option value="{{ $st->id }}" data-kind="villages_station" {{ (string) old('home_station_id') === (string) $st->id ? 'selected' : '' }}>{{ $st->name_ar }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">كابتن الموقف بيشتغل بميكروباص على خطوط بين المراكز والقرى.</small>
                            @error('home_station_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6"><label class="form-label small fw-bold">صورة البطاقة (الأمام)</label><input type="file" name="id_front" accept="image/jpeg,image/png" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">صورة البطاقة (الخلف)</label><input type="file" name="id_back" accept="image/jpeg,image/png" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">{{ __('صورة رخصة القيادة') }}</label><input type="file" name="license_document" accept="image/jpeg,image/png" class="form-control"></div>
                        <div class="col-12"><small class="text-muted">{{ __('بيانات الكابتن لن تُفعّل إلا بعد مراجعة الإدارة.') }}</small></div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">{{ __('كلمة المرور') }}</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-lock text-muted"></i></span>
                            <input type="password" name="password" class="form-control border-start-0 rounded-end-4 @error('password') is-invalid @enderror" required placeholder="********">
                        </div>
                    </div>

                </div>

                <div class="mt-4">
                    <button type="submit" class="wg-btn-primary w-100 py-3" style="font-size: 15px;">
                        <i class="fa-solid fa-user-check ms-2"></i>{{ __('تسجيل حساب جديد') }}</button>
                </div>

                <p class="small wg-muted text-center mt-3 mb-0">
                    بإنشاء الحساب أنت موافق على <a href="{{ route('terms') }}" target="_blank">{{ __('الشروط') }}</a>{{ __('و') }}<a href="{{ route('privacy') }}" target="_blank">{{ __('الخصوصية') }}</a>.
                </p>
                <div class="text-center mt-3">
                    <span class="wg-muted small">{{ __('لديك حساب بالفعل؟') }}</span>
                    <a href="{{ route('login.form') }}" class="small">{{ __('سجل دخولك الآن') }}</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const role = document.querySelector('[name="role"]');
        const fields = document.getElementById('driverFields');
        const requiredNames = ['national_id', 'driving_license', 'vehicle_details', 'id_front', 'id_back', 'license_document'];
        function toggleDriverFields() {
            const isDriver = role.value === 'driver';
            fields.style.display = isDriver ? 'flex' : 'none';
            requiredNames.forEach(name => { const input = document.querySelector(`[name="${name}"]`); input.required = isDriver; });
        }
        role.addEventListener('change', toggleDriverFields);
        toggleDriverFields();
    });
</script>
<script>
(function () {
    // Captain kind: city captains pick a vehicle type, station captains pick their station.
    var role = document.querySelector('[name="role"]'), kind = document.getElementById('captainKind');
    var vBox = document.getElementById('vehicleTypeBox'), sBox = document.getElementById('stationBox');
    var vSel = document.getElementById('vehicleType'), stSel = document.getElementById('homeStation');
    if (!role || !kind || !stSel) { return; }
    function sync() {
        var isDriver = role.value === 'driver', k = kind.value, station = k !== 'city';
        vBox.style.display = station ? 'none' : '';
        sBox.style.display = station ? '' : 'none';
        vSel.disabled = !isDriver || station;
        stSel.disabled = !isDriver || !station;
        stSel.required = isDriver && station;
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
{{-- Two steps: identity first, then the account itself (role, password, captain papers).
     Done in the browser on top of the existing single POST, so the server validation and
     the route stay exactly as they were; with JavaScript off the whole form still shows. --}}
<script>
(function () {
    var form = document.querySelector('form[action$="/register"]');
    if (!form) return;
    var row = form.querySelector('.row.g-3');
    if (!row) return;

    var step1Names = ['name', 'email', 'date_of_birth', 'role', 'phone', 'city'];
    var step1 = [], step2 = [];
    Array.prototype.forEach.call(row.children, function (col) {
        var field = col.querySelector('[name]');
        var name = field ? field.getAttribute('name') : '';
        (step1Names.indexOf(name) >= 0 ? step1 : step2).push(col);
    });
    var driver = form.querySelector('#driverFields');
    if (driver && step2.indexOf(driver) < 0) step2.push(driver);
    var terms = form.querySelector('#acceptedTerms');
    if (terms) step2.push(terms.closest('.form-check'));
    var submit = form.querySelector('button[type="submit"]');
    if (submit) step2.push(submit.parentElement);

    var bar = document.createElement('div');
    bar.className = 'wg-reg-bar mb-3';
    bar.innerHTML = '<span class="wg-reg-pill is-on">1 · بياناتك</span><span class="wg-reg-pill">2 · الحساب</span>';
    form.insertBefore(bar, row);

    var next = document.createElement('button');
    next.type = 'button';
    next.className = 'wg-btn-primary w-100 py-3 mt-3';
    next.textContent = 'التالي';
    row.parentElement.insertBefore(next, row.nextSibling);

    function show(step) {
        step1.forEach(function (el) { el.classList.toggle('d-none', step !== 1); });
        step2.forEach(function (el) { el.classList.toggle('d-none', step !== 2); });
        next.classList.toggle('d-none', step === 2);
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
