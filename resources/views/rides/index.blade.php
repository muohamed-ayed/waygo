{{-- The rider's city rides. --}}
@extends('layouts.app')
@section('title', 'WAYGO | ' . __('اطلب رحلة'))
@section('content')
{{-- The map is the screen and the sheet floats above it: the place card holds the icon, the name,
     one line of distance and time, and the one action. Nothing else competes with the map. --}}
<div class="ds-ride">
    <div id="map" class="ds-ride-map" data-map="google"></div>

    <div class="ds-sheet" id="rideSheet">
        <div class="ds-grab"></div>

        <div id="sheetSearch">
            <form action="{{ route('rides.store') }}" method="POST" id="rideForm">
                @csrf
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <h1 class="ds-pname" style="font-size:15px">{{ __('اطلب رحلة') }}</h1>
                    <select name="city" id="citySelect" class="form-select" style="max-width:150px;height:38px;font-size:12.5px;border-radius:12px" required>
                        <option value="El Kharga">{{ __('الخارجة') }}</option>
                        <option value="Dakhla">{{ __('الداخلة') }}</option>
                        <option value="Farafra">{{ __('الفرافرة') }}</option>
                    </select>
                </div>

                <div class="mb-2">
                    <label class="ds-lbl" for="pickup_point">{{ __('نقطة الانطلاق') }}</label>
                    <div class="d-flex gap-2">
                        <input type="text" name="pickup_point" id="pickup_point" class="form-control" required
                               placeholder="{{ __('اكتب اسم المكان أو استخدم موقعك') }}" value="">
                        <button type="button" class="wg-btn-soft" id="useMyLocation" title="{{ __('استخدم موقعي الحالي') }}">
                            <i class="fa-solid fa-crosshairs"></i>
                        </button>
                    </div>
                    <input type="hidden" name="pickup_lat" id="pickup_lat">
                    <input type="hidden" name="pickup_lng" id="pickup_lng">
                    <div class="ds-pmeta" id="pickupHint">{{ __('لسه محددتش نقطة الانطلاق.') }}</div>
                </div>

                <div>
                    <label class="ds-lbl" for="dropoff_point">{{ __('الوجهة') }}</label>
                    <input type="text" name="dropoff_point" id="dropoff_point" class="form-control" required
                           placeholder="{{ __('مثال: هوى ورشي بروس، صيدلية، فندق...') }}">
                    <input type="hidden" name="dropoff_lat" id="dropoff_lat">
                    <input type="hidden" name="dropoff_lng" id="dropoff_lng">
                    <div class="ds-pmeta" id="dropoffHint">{{ __('اكتب الاسم واختار من النتائج، أو دوس على الخريطة.') }}</div>
                </div>
            </form>
        </div>

        <div id="sheetPlace" hidden>
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                <span class="ds-lbl" style="margin:0">{{ __('الوجهة') }}</span>
                <button type="button" class="x" id="changePlace" style="background:none;border:0;color:var(--ds-muted);font-size:12px;font-weight:600">{{ __('تغيير') }}</button>
            </div>
            <div class="ds-placecard">
                <div class="ds-pico">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-6.1 7-11a7 7 0 1 0-14 0c0 4.9 7 11 7 11z"/><circle cx="12" cy="10" r="2.6"/></svg>
                </div>
                <div style="min-width:0">
                    <div class="ds-pname" id="placeName">—</div>
                    <div class="ds-pmeta" id="placeMeta">—</div>
                </div>
            </div>
            <button type="submit" form="rideForm" class="ds-cta" id="submitRide">
                <i class="fa-solid fa-bolt"></i> {{ __('اطلب الرحلة') }}
            </button>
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
                    <td class="text-truncate" style="max-width:280px">{{ $ride->pickup_point }} <i class="fa-solid fa-arrow-left text-muted mx-1"></i> {{ $ride->dropoff_point }}<small class="d-block wg-muted">{{ $ride->city == 'El Kharga' ? 'الخارجة' : ($ride->city == 'Dakhla' ? 'الداخلة' : 'الفرافرة') }}</small></td>
                    <td>{{ \App\Support\Digits::ar($ride->distance_km) }} كم | <b class="text-success">{{ \App\Support\Digits::ar(number_format((float) $ride->fare_egp, 2)) }} ج.م</b></td>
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
        if (!state.pickup || !state.dropoff) return;
        const placeName = $('placeName'), placeMeta = $('placeMeta');
        if (placeMeta) placeMeta.textContent = 'بنحسب المسار…';
        if (placeName) placeName.textContent = state.dropoff.name || @json(__('الوجهة'));
        $('sheetSearch').hidden = true;
        $('sheetPlace').hidden = false;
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
            if (d.geometry) { routeLayer = WG.route.draw(map, d.geometry); WG.route.fit(map, routeLayer, { pad: 0.06, maxZoom: 16 }); }
            const km = d.distance_km != null ? WG.fmt.digits(Number(d.distance_km).toFixed(1)) : '—';
            const mins = d.duration_min != null ? WG.fmt.digits(String(Math.round(d.duration_min))) : '—';
            /* One line under the name: how far and how long. The price is quoted on the next
               screen, where the ride is actually requested. */
            if (placeMeta) placeMeta.textContent = km + ' كم · حوالي ' + mins + ' دقيقة';
            if (placeName) placeName.textContent = state.dropoff.name || @json(__('الوجهة'));
        } catch (e) {
            if (placeMeta) placeMeta.textContent = 'تعذر حساب المسار دلوقتي، جرّب تاني.';
        }
    };

    document.getElementById('changePlace')?.addEventListener('click', () => {
        $('sheetPlace').hidden = true;
        $('sheetSearch').hidden = false;
        $('dropoff_point').focus();
    });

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
