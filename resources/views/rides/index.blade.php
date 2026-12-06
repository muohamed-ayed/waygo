@extends('layouts.app')
@section('content')
<div class="row g-4">
    <div class="col-lg-5">
        <div class="wg-card p-4">
            <div class="d-flex align-items-center gap-2 mb-3">
                <span class="wg-pill" data-s="online"><i class="fa-solid fa-car-side"></i></span>
                <div>
                    <h1 class="wg-title h5 mb-0">{{ __('اطلب رحلة') }}</h1>
                    <p class="wg-sub mb-0">اكتب اسم المكان (محل، مطعم، مستشفى، فندق) أو اختار من الخريطة.</p>
                </div>
            </div>

            <form action="{{ route('rides.store') }}" method="POST" id="rideForm">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-bold">{{ __('المدينة') }}</label>
                    <select name="city" id="citySelect" class="form-select" required>
                        <option value="El Kharga">{{ __('الخارجة') }}</option>
                        <option value="Dakhla">{{ __('الداخلة') }}</option>
                        <option value="Farafra">{{ __('الفرافرة') }}</option>
                    </select>
                </div>

                <div class="mb-3 wg-field">
                    <label class="form-label fw-bold"><i class="fa-solid fa-location-crosshairs text-success"></i>{{ __('نقطة الانطلاق') }}</label>
                    <div class="d-flex gap-2">
                        <input type="text" name="pickup_point" id="pickup_point" class="form-control" required
                               placeholder="اكتب اسم المكان أو استخدم موقعك" value="">
                        <button type="button" class="wg-btn-soft" id="useMyLocation" title="استخدم موقعي الحالي">
                            <i class="fa-solid fa-crosshairs"></i>
                        </button>
                    </div>
                    <input type="hidden" name="pickup_lat" id="pickup_lat">
                    <input type="hidden" name="pickup_lng" id="pickup_lng">
                    <div class="wg-sub mt-1" id="pickupHint">لسه محددتش نقطة الانطلاق.</div>
                </div>

                <div class="mb-3 wg-field">
                    <label class="form-label fw-bold"><i class="fa-solid fa-map-pin text-danger"></i>{{ __('الوجهة') }}</label>
                    <input type="text" name="dropoff_point" id="dropoff_point" class="form-control" required
                           placeholder="مثال: هوى ورشي بروس، صيدلية، فندق...">
                    <input type="hidden" name="dropoff_lat" id="dropoff_lat">
                    <input type="hidden" name="dropoff_lng" id="dropoff_lng">
                    <div class="wg-sub mt-1" id="dropoffHint">اكتب الاسم واختار من النتائج، أو دوس على الخريطة.</div>
                </div>

                <div class="wg-quote" id="routeEstimateInfo" hidden></div>

                <button type="submit" class="wg-btn-primary w-100 mt-3" id="submitRide">
                    <i class="fa-solid fa-bolt"></i> اطلب الآن، وحساب الأجرة أوتوماتيك
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="wg-card p-2 h-100">
            <div id="map" style="width:100%;height:460px;border-radius:16px;overflow:hidden"></div>
            <div class="wg-sub p-2 mb-0">دوس على أي مكان على الخريطة، وهنجيب اسمه الحقيقي (لو معروف) ونحسب الأجرة.</div>
        </div>
    </div>
</div>

<div class="wg-card mt-4">
    <div class="wg-section-head p-3 mb-0"><h2 class="wg-title h6 mb-0">{{ __('سجل رحلاتك') }}</h2></div>
    <div class="table-scroll">
        <table class="table mb-0 align-middle">
            <thead>
                <tr><th>{{ __('المدينة') }}</th><th>{{ __('خط السير') }}</th><th>المسافة والأجرة</th><th>{{ __('الحالة') }}</th></tr>
            </thead>
            <tbody>
                @forelse($rides as $ride)
                <tr>
                    <td>{{ $ride->city == 'El Kharga' ? 'الخارجة' : ($ride->city == 'Dakhla' ? 'الداخلة' : 'الفرافرة') }}</td>
                    <td class="text-truncate" style="max-width:280px">{{ $ride->pickup_point }} <i class="fa-solid fa-arrow-left text-muted mx-1"></i> {{ $ride->dropoff_point }}</td>
                    <td>{{ $ride->distance_km }} كم | <b class="text-success">{{ $ride->fare_egp }} ج.م</b></td>
                    <td><span class="wg-pill" data-s="{{ $ride->status }}">{{ $ride->status }}</span></td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center py-4 wg-sub">لا توجد رحلات مسجلة.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.WG) return;
    WG.routes.placesSearch = @json(route('places.search'));
    WG.routes.placesReverse = @json(route('places.reverse'));

    const $ = (id) => document.getElementById(id);
    const map = WG.map.create('map', { center: [25.4420, 30.5480], zoom: 13, places: false });
    const state = { pickup: null, dropoff: null, active: 'dropoff' };
    let pickupPin = null, dropoffPin = null, routeLayer = null;

    const centre = () => (state.pickup ? { lat: state.pickup.lat, lng: state.pickup.lng } : { lat: map.getCenter().lat, lng: map.getCenter().lng });

    const drawRoute = async () => {
        const box = $('routeEstimateInfo');
        if (!state.pickup || !state.dropoff) return;
        box.hidden = false;
        box.innerHTML = '<span class="wg-spin"></span> بنحسب المسار والأجرة…';
        try {
            const r = await fetch(@json(route('rides.route')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    pickup_lat: state.pickup.lat, pickup_lng: state.pickup.lng,
                    dropoff_lat: state.dropoff.lat, dropoff_lng: state.dropoff.lng
                })
            });
            const d = await r.json();
            if (routeLayer) { map.removeLayer(routeLayer); routeLayer = null; }
            if (d.geometry) routeLayer = WG.route.draw(map, d.geometry);
            const km = d.distance_km != null ? Number(d.distance_km).toFixed(1) : '—';
            const fare = d.fare_egp != null ? Number(d.fare_egp).toFixed(0) : '—';
            box.innerHTML = '<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">'
                + '<span><i class="fa-solid fa-route"></i> ' + km + ' كم · حوالي ' + Math.round(d.duration_min || 0) + ' دقيقة</span>'
                + '<b class="wg-fare">' + fare + ' ج.م</b></div>'
                + '<small class="wg-sub">' + (d.provider === 'osrm' ? 'مسار طريقي حقيقي' : 'تقدير تقريبي للمسافة') + '</small>';
        } catch (e) {
            box.innerHTML = 'تعذر حساب المسار دلوقتي، جرّب تاني.';
        }
    };

    const setPin = (which, lat, lng, name) => {
        state[which] = { lat: Number(lat), lng: Number(lng), name: name || '' };
        const isPickup = which === 'pickup';
        const icon = WG.map.pin(isPickup ? 'pickup' : 'dropoff', isPickup ? 'A' : 'B');
        let pin = isPickup ? pickupPin : dropoffPin;
        if (!pin) {
            pin = L.marker([lat, lng], { icon, draggable: true }).addTo(map);
            pin.on('dragend', async (e) => {
                const ll = e.target.getLatLng();
                const rev = await WG.places.reverse(ll.lat, ll.lng);
                setPin(which, ll.lat, ll.lng, rev.name || (isPickup ? @json(__('نقطة الانطلاق')) : @json(__('الوجهة'))));
                $(isPickup ? 'pickup_point' : 'dropoff_point').value = state[which].name;
                if (isPickup) $('pickup_lat').value = ll.lat, $('pickup_lng').value = ll.lng;
                else $('dropoff_lat').value = ll.lat, $('dropoff_lng').value = ll.lng;
                drawRoute();
            });
            if (isPickup) pickupPin = pin; else dropoffPin = pin;
        } else {
            pin.setLatLng([lat, lng]);
            pin.setIcon(icon);
        }
        pin.bindPopup(name || (isPickup ? @json(__('نقطة الانطلاق')) : @json(__('الوجهة')))).openPopup();
        $(isPickup ? 'pickup_point' : 'dropoff_point').value = name || '';
        $(isPickup ? 'pickup_lat' : 'dropoff_lat').value = lat;
        $(isPickup ? 'pickup_lng' : 'dropoff_lng').value = lng;
        $(isPickup ? 'pickupHint' : 'dropoffHint').textContent = name ? 'تم تحديد: ' + name : 'تم تحديد الموقع على الخريطة.';
        drawRoute();
    };

    // --- autocomplete on both fields ---
    WG.placePicker($('pickup_point'), {
        bias: centre,
        onPick: (p) => { state.active = 'pickup'; setPin('pickup', p.lat, p.lng, p.name); map.setView([p.lat, p.lng], 15); }
    });
    WG.placePicker($('dropoff_point'), {
        bias: centre,
        onPick: (p) => { state.active = 'dropoff'; setPin('dropoff', p.lat, p.lng, p.name); map.setView([p.lat, p.lng], 15); }
    });
    $('pickup_point').addEventListener('focus', () => { state.active = 'pickup'; });
    $('dropoff_point').addEventListener('focus', () => { state.active = 'dropoff'; });

    // --- tap the map: name of the nearest known place, not a street ---
    map.on('click', async (e) => {
        const which = state.active === 'pickup' ? 'pickup' : 'dropoff';
        const { lat, lng } = e.latlng;
        const hint = $(which === 'pickup' ? 'pickupHint' : 'dropoffHint');
        hint.innerHTML = '<span class="wg-spin"></span> بندور على اسم المكان…';
        const rev = await WG.places.reverse(lat, lng);
        const name = rev.name || (which === 'pickup' ? 'نقطة على الخريطة' : 'وجهة على الخريطة');
        setPin(which, lat, lng, name);
        if (which === 'pickup') state.active = 'dropoff';
    });

    // --- my location ---
    $('useMyLocation').addEventListener('click', () => {
        if (!navigator.geolocation) { WG.toast('الموقع غير متاح', 'المتصفح لا يدعم تحديد الموقع.', 'warn'); return; }
        const btn = $('useMyLocation');
        btn.disabled = true;
        navigator.geolocation.getCurrentPosition(async (pos) => {
            const { latitude: lat, longitude: lng } = pos.coords;
            const rev = await WG.places.reverse(lat, lng);
            setPin('pickup', lat, lng, rev.name || @json(__('موقعي الحالي')));
            map.setView([lat, lng], 16);
            state.active = 'dropoff';
            btn.disabled = false;
        }, () => {
            btn.disabled = false;
            WG.toast('الموقع غير مسموح', 'اسمح بالوصول للموقع، أو اكتب اسم المكان أو دوس على الخريطة.', 'warn', 8000);
        }, { enableHighAccuracy: true, timeout: 12000 });
    });

    // --- prefill pickup from GPS on open (never blocks typing) ---
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(async (pos) => {
            if (state.pickup) return;
            const { latitude: lat, longitude: lng } = pos.coords;
            const rev = await WG.places.reverse(lat, lng);
            setPin('pickup', lat, lng, rev.name || @json(__('موقعي الحالي')));
            map.setView([lat, lng], 15);
        }, () => {}, { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 });
    }

    // --- submit guard: both points must be real coordinates ---
    $('rideForm').addEventListener('submit', (e) => {
        if (!state.pickup || !state.dropoff) {
            e.preventDefault();
            WG.toast('ناقص مكان', 'حدد نقطة الانطلاق والوجهة (اكتب الاسم أو دوس على الخريطة).', 'warn', 7000);
        }
    });
});
</script>
@endsection
