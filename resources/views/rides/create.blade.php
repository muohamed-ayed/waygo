{{-- Book a city ride: the pickup, the destination and the map. --}}
@extends('layouts.app')
@section('content')
<div class="row g-4">
    <div class="col-md-5">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-dark text-white py-3">
                <h5 class="mb-0 fw-bold"><i class="fa-solid fa-car text-info ms-2"></i> حجز رحلة ذكية (أوبر ستايل)</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('rides.store') }}" method="POST" id="rideForm">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-bold">{{ __('المدينة') }}</label>
                        <select name="city" class="form-select" required>
                            <option value="El Kharga">{{ __('الخارجة') }}</option>
                            <option value="Dakhla">{{ __('الداخلة') }}</option>
                            <option value="Farafra">{{ __('الفرافرة') }}</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold"><i class="fa-solid fa-location-crosshairs text-success"></i> نقطة الانطلاق (موقعك الحالي)</label>
                        <input type="text" name="pickup_point" id="pickup_point" class="form-control bg-light" readonly required value="جاري تحديد موقعك عبر الـ GPS...">
                        <input type="hidden" name="pickup_lat" id="pickup_lat">
                        <div id="geoNote" class="small wg-muted mt-1" role="status"></div>
                        <input type="hidden" name="pickup_lng" id="pickup_lng">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold"><i class="fa-solid fa-map-pin text-danger"></i> الوجهة النهائية (انقر على الخريطة لتحديدها)</label>
                        <input type="text" name="dropoff_point" id="dropoff_point" class="form-control" required placeholder="اختر وجهتك من الخريطة...">
                        <input type="hidden" name="dropoff_lat" id="dropoff_lat">
                        <input type="hidden" name="dropoff_lng" id="dropoff_lng">
                    <div class="mt-2 small text-muted" id="routeEstimateInfo"></div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">اطلب الآن (حساب الأجرة أوتوماتيك)</button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body p-2">
                <div id="map" style="width: 100%; height: 440px; border-radius: 0.5rem;" class="border"></div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 mt-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0 fw-bold">سجل رحلاتك النشطة والسابقة</h5>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>{{ __('المدينة') }}</th>
                    <th>{{ __('خط السير') }}</th>
                    <th>المسافة والأجرة</th>
                    <th>{{ __('الحالة') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rides as $ride)
                <tr>
                    <td>{{ $ride->city == 'El Kharga' ? 'الخارجة' : 'الداخلة' }}</td>
                    <td>{{ __('موقعك الحالي') }}<i class="fa-solid fa-arrow-left text-muted mx-1"></i> {{ $ride->dropoff_point }}</td>
                    <td>{{ \App\Support\Digits::ar($ride->distance_km) }} كم | <span class="text-success fw-bold">{{ \App\Support\Digits::ar(number_format((float) $ride->fare_egp, 2)) }} ج.م</span></td>
                    <td><span class="badge bg-warning text-dark">{{ $ride->status }}</span></td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center py-4 text-muted">لا توجد رحلات مسجلة.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function() {
// default centre in Kharga
        var map = L.map('map').setView([25.4411, 30.5428], 14);
        L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: 'Tiles &copy; Esri — Source: Esri, Maxar, Earthstar Geographics, and the GIS User Community'
        }).addTo(map);

        var pickupMarker = null;
        var dropoffMarker = null;

// follow the rider's location automatically (GPS)
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(position) {
                var lat = position.coords.latitude;
                var lng = position.coords.longitude;
                
                map.setView([lat, lng], 15);
                
                pickupMarker = L.marker([lat, lng], {
                    title: "موقعك الحالي"
                }).addTo(map).bindPopup("أنت هنا (موقع الانطلاق)").openPopup();

                document.getElementById('pickup_point').value = "الإحداثيات الحالية: " + lat.toFixed(4) + ", " + lng.toFixed(4);
                document.getElementById('pickup_lat').value = lat;
                document.getElementById('pickup_lng').value = lng;
            }, function(error) {
                // No browser dialog: the note sits under the field, in the page.
                var note = document.getElementById('geoNote');
                if (note) {
                    note.className = 'small text-warning mt-1';
                    note.textContent = 'يرجى السماح بتتبع الموقع (GPS) لتعمل ميزة تحديد نقطة الانطلاق بدقة.';
                }
            });
        }

// tapping the map to set the "destination"
        map.on('click', function(e) {
            var lat = e.latlng.lat;
            var lng = e.latlng.lng;

            if (dropoffMarker) {
                dropoffMarker.setLatLng(e.latlng);
            } else {
                dropoffMarker = L.marker(e.latlng, {draggable: true}).addTo(map);
            }

            dropoffMarker.bindPopup("الوجهة المطلوبة").openPopup();

            document.getElementById('dropoff_point').value = "وجهة محددة على الخريطة (" + lat.toFixed(4) + ", " + lng.toFixed(4) + ")";
            document.getElementById('dropoff_lat').value = lat;
            document.getElementById('dropoff_lng').value = lng;

            // Request road route estimate via OSRM
            const plat = document.getElementById('pickup_lat').value;
            const plng = document.getElementById('pickup_lng').value;
            if (plat && plng && window._waygoRouteLayer) {
                map.removeLayer(window._waygoRouteLayer);
                window._waygoRouteLayer = null;
            }
            if (plat && plng) {
                const infoEl = document.getElementById('routeEstimateInfo');
                if (infoEl) infoEl.textContent = 'جاري حساب المسار الطريقي…';
                fetch(@json(route('rides.route')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        pickup_lat: parseFloat(plat),
                        pickup_lng: parseFloat(plng),
                        dropoff_lat: lat,
                        dropoff_lng: lng
                    })
                }).then(r => r.json()).then(data => {
                    if (data.ok && data.geometry) {
                        window._waygoRouteLayer = L.geoJSON(data.geometry, {
                            style: { color: '#2563eb', weight: 5, opacity: 0.85 }
                        }).addTo(map);
                        if (infoEl) infoEl.textContent = `مسار طريقي: ${WG.fmt.digits(data.distance_km)} كم · حوالي ${WG.fmt.digits(String(Math.round(data.duration_min)))} دقيقة`;
                    } else {
                        if (infoEl) infoEl.textContent = data.message || 'تعذر الحصول على مسار طريقي';
                    }
                }).catch(() => {
                    if (infoEl) infoEl.textContent = 'تعذر الاتصال بخدمة التوجيه';
                });
            }

        });
    });
</script>
@endsection
