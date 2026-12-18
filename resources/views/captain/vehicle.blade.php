{{-- The captain's vehicle page: the class, the plate and the photos. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('مركبتي'))
@section('content')
{{-- Vehicle profile and the four photos the admin reviews before approving a captain. --}}
<div class="wg-eyebrow"><bdi>WAYGO</bdi> / <bdi>{{ __('بيانات المركبة') }}</bdi></div>
<h1 class="wg-title h3 mb-1">{{ __('مركبتي وصورها') }}</h1>
<p class="wg-muted mb-3">{{ __('الصور بتتحول وتتصغر على السيرفر، ومحدش يقدر يفتحها غيرك انت والإدارة.') }}</p>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="wg-card p-4">
      <h2 class="h6 mb-3">{{ __('بيانات المركبة') }}</h2>
      <form method="POST" action="{{ route('captain.vehicle.save') }}">@csrf
        @if($captain->isStationCaptain())
          {{-- The station car is turbo or regular, and the seats come with it: 15 or 14, never typed. --}}
          <div class="mb-2"><label class="small wg-muted" for="vehClass">{{ __('نوع العربية') }}</label>
            <select class="form-select" name="vehicle_class" id="vehClass">
              @foreach(\App\Support\VehicleClass::options() as $classValue => $classLabel)
                <option value="{{ $classValue }}" @selected($captain->vehicleClass() === $classValue)>{{ $classLabel }} · {{ \App\Support\Digits::ar((string) \App\Support\VehicleClass::seats($classValue)) }} {{ __('مقعد') }}</option>
              @endforeach
            </select>
            <div class="small wg-muted mt-1">{{ __('المقاعد بتتبع نوع العربية: التيربو ١٥ مقعد والعادي ١٤.') }}</div>
          </div>
          {{-- The plate is required: without it the administration cannot tell which car runs the line. --}}
          <div class="mb-2"><label class="small wg-muted" for="vehPlate">{{ __('رقم اللوحة') }} <span class="text-danger">*</span></label>
            <input class="form-control" id="vehPlate" name="vehicle_plate" maxlength="24" value="{{ $captain->vehicle_plate }}" placeholder="{{ __('مثال: ١٢٣٤ أ ب ج') }}" required>
          </div>
        @else
          <div class="mb-2"><label class="small wg-muted">{{ __('نوع المركبة') }}</label>
            <select class="form-select" name="vehicle_type">
              @foreach(['car' => __('سيارة'), 'scooter' => __('سكوتر'), 'motorcycle' => __('سكوتر'), 'microbus' => __('ميكروباص')] as $value => $label)
                <option value="{{ $value }}" @selected($captain->vehicle_type === $value)>{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div class="row g-2 mb-2">
            <div class="col-6"><label class="small wg-muted">{{ __('عدد المقاعد') }}</label>
              <input class="form-control" type="number" name="vehicle_capacity" min="1" max="20" value="{{ $captain->vehicle_capacity ?: 4 }}" required>
            </div>
            <div class="col-6"><label class="small wg-muted" for="vehPlate">{{ __('رقم اللوحة') }} <span class="text-danger">*</span></label>
              <input class="form-control" id="vehPlate" name="vehicle_plate" maxlength="24" value="{{ $captain->vehicle_plate }}" placeholder="{{ __('مثال: ١٢٣٤ أ ب ج') }}" required>
            </div>
          </div>
        @endif
        {{-- The home stand is required: it is how the administration knows where the captain works from. --}}
        <div class="mb-3"><label class="small wg-muted" for="vehStation">{{ __('الموقف الأساسي') }} <span class="text-danger">*</span></label>
          <select class="form-select" name="home_station_id" id="vehStation" required>
            <option value="" disabled @selected(! $captain->home_station_id)>{{ __('اختار الموقف') }}</option>
            @foreach($stations as $station)
              <option value="{{ $station->id }}" @selected((int) $captain->home_station_id === (int) $station->id)>{{ app()->getLocale() === 'en' && $station->name_en ? $station->name_en : $station->name_ar }}</option>
            @endforeach
          </select>
        </div>
        <button class="wg-btn-primary w-100">{{ __('حفظ') }}</button>
      </form>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="wg-card p-4">
      <h2 class="h6 mb-3">{{ __('صور المركبة (أمامي / جانبي / خلفي / داخلي)') }}</h2>
      <div class="row g-3">
        @foreach(['front' => __('أمامي'), 'side' => __('جانبي'), 'back' => __('خلفي'), 'interior' => __('داخلي')] as $side => $label)
          <div class="col-12">
            <div class="wg-inset p-3 d-flex align-items-center gap-3">
              <div style="width:84px;height:64px;border-radius:10px;overflow:hidden;background:rgba(255,255,255,.05);display:flex;align-items:center;justify-content:center">
                @if(isset($photos[$side]))
                  <img src="{{ route('vehicle.photo', $photos[$side]) }}" alt="{{ $label }}" style="width:100%;height:100%;object-fit:cover">
                @else
                  <i class="fa-regular fa-image wg-muted"></i>
                @endif
              </div>
              {{-- min-width:0 lets the text column shrink inside the row; without it the upload
                   label and its file name keep their intrinsic width and push the row off the card
                   on a 360 px phone. --}}
              <div class="flex-fill" style="min-width:0">
                <b>{{ $label }}</b>
                <form method="POST" action="{{ route('captain.vehicle.photo', $side) }}" enctype="multipart/form-data" class="d-flex flex-wrap align-items-center gap-2 mt-1" style="min-width:0">@csrf
                  <label class="wg-upload">
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required>
                    <span class="wg-btn-soft btn-sm"><i class="fa-solid fa-arrow-up-from-bracket ms-1"></i>{{ __('رفع') }}</span>
                  </label>
                  <span class="wg-upload-name"></span>
                </form>
                <div class="small wg-muted mt-1">{{ __('JPG أو PNG أو WebP، أقصى 5 ميجا.') }}</div>
                {{-- The chosen picture appears under the field before upload, so he sees what he picked. --}}
                <img class="wg-pick-preview" alt="" hidden style="max-width:100%;max-height:200px;border-radius:10px;margin-top:.5rem;display:block;object-fit:cover">
              </div>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </div>
</div>
<script>
(function () {
  var MAX = 5 * 1024 * 1024;
  document.querySelectorAll('.wg-upload input[type=file]').forEach(function (input) {
    input.addEventListener('change', function () {
      var box = input.closest('.wg-upload');
      var row = box ? box.closest('.wg-inset') : null;
      var out = row ? row.querySelector('.wg-upload-name') : null;
      var prev = row ? row.querySelector('.wg-pick-preview') : null;
      var file = input.files && input.files[0];

      if (prev) { prev.hidden = true; prev.removeAttribute('src'); }
      if (!file) { if (out) { out.textContent = ''; out.classList.remove('text-danger'); } return; }

      /* 5 MB is the server's limit too; the file is stopped here early instead of being rejected after upload. */
      if (file.size > MAX) {
        input.value = '';
        if (out) {
          out.textContent = '{{ __("الصورة أكبر من 5 ميجا، اختار صورة أصغر.") }}';
          out.classList.add('text-danger');
        }
        return;
      }

      if (out) {
        out.textContent = file.name;
        out.classList.remove('text-danger');
      }
      if (prev) {
        prev.src = URL.createObjectURL(file);
        prev.hidden = false;
      }
    });
  });
})();
</script>
@endsection
