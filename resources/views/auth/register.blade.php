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
                        <label class="form-label">الاسم الكامل</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-user text-muted"></i></span>
                            <input type="text" name="name" class="form-control border-start-0 rounded-end-4 @error('name') is-invalid @enderror" value="{{ old('name') }}" required autofocus placeholder="اكتب اسمك الثلاثي">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">البريد الإلكتروني</label>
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
                        <label class="form-label">نوع الحساب</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-id-badge text-muted"></i></span>
                            <select name="role" class="form-select border-start-0 rounded-end-4 @error('role') is-invalid @enderror" required>
                                <option value="passenger" {{ old('role') == 'passenger' ? 'selected' : '' }}>راكب (مستخدم عادي)</option>
                                <option value="driver" {{ old('role') == 'driver' ? 'selected' : '' }}>كابتن / سائق (يتطلب موافقة الإدارة)</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">رقم الهاتف المحمول</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-phone text-muted"></i></span>
                            <input type="text" name="phone" class="form-control border-start-0 rounded-end-4 @error('phone') is-invalid @enderror" value="{{ old('phone') }}" required placeholder="010xxxxxxxx">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">مركز العمل / السكن</label>
                        <select name="city" class="form-select @error('city') is-invalid @enderror" required>
                            <option value="El Kharga" {{ old('city') === 'El Kharga' ? 'selected' : '' }}>الخارجة</option>
                            <option value="Dakhla" {{ old('city') === 'Dakhla' ? 'selected' : '' }}>الداخلة</option>
                            <option value="Farafra" {{ old('city') === 'Farafra' ? 'selected' : '' }}>الفرافرة</option>
                        </select>
                    </div>
                    <div id="driverFields" class="row g-3 mt-1" style="display: {{ old('role') === 'driver' ? 'flex' : 'none' }};">
                        <div class="col-md-6"><label class="form-label small fw-bold">الرقم القومي</label><input name="national_id" value="{{ old('national_id') }}" class="form-control" inputmode="numeric" maxlength="14"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">رقم رخصة القيادة</label><input name="driving_license" value="{{ old('driving_license') }}" class="form-control"></div>
                        <div class="col-12"><label class="form-label small fw-bold">بيانات المركبة</label><input name="vehicle_details" value="{{ old('vehicle_details') }}" class="form-control" placeholder="النوع والموديل ورقم اللوحة"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">صورة البطاقة (الأمام)</label><input type="file" name="id_front" accept="image/jpeg,image/png" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">صورة البطاقة (الخلف)</label><input type="file" name="id_back" accept="image/jpeg,image/png" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold">صورة رخصة القيادة</label><input type="file" name="license_document" accept="image/jpeg,image/png" class="form-control"></div>
                        <div class="col-12"><small class="text-muted">بيانات الكابتن لن تُفعّل إلا بعد مراجعة الإدارة.</small></div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">كلمة المرور</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-lock text-muted"></i></span>
                            <input type="password" name="password" class="form-control border-start-0 rounded-end-4 @error('password') is-invalid @enderror" required placeholder="********">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">تأكيد كلمة المرور</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-solid fa-lock-open text-muted"></i></span>
                            <input type="password" name="password_confirmation" class="form-control border-start-0 rounded-end-4" required placeholder="********">
                        </div>
                    </div>
                </div>

                <div class="form-check mt-3">
                    <input class="form-check-input" type="checkbox" name="accepted_terms" value="1" id="acceptedTerms" required {{ old('accepted_terms') ? 'checked' : '' }}>
                    <label class="form-check-label small" for="acceptedTerms">أوافق على <a href="{{ route('terms') }}" target="_blank">شروط الاستخدام</a> و<a href="{{ route('privacy') }}" target="_blank">سياسة الخصوصية</a>.</label>
                </div>

                <div class="mt-4">
                    <button type="submit" class="wg-btn-primary w-100 py-3" style="font-size: 15px;">
                        <i class="fa-solid fa-user-check ms-2"></i> تسجيل حساب جديد
                    </button>
                </div>

                <div class="text-center mt-4">
                    <span class="wg-muted small">لديك حساب بالفعل؟ </span>
                    <a href="{{ route('login') }}" class="small">سجل دخولك الآن</a>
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
@endsection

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
