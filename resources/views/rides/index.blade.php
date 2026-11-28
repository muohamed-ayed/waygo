@extends('layouts.app')
@section('content')
<div class="row g-4">
    <div class="col-md-5">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-dark text-white py-3">
                <h5 class="mb-0 fw-bold"><i class="fa-solid fa-car text-info ms-2"></i> اطلب رحلتك الآن</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('rides.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-bold">المدينة</label>
                        <select name="city" class="form-select" required>
                            <option value="El Kharga">الخارجة</option>
                            <option value="Dakhla">الداخلة</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">نقطة الانطلاق (من الخريطة)</label>
                        <input type="text" name="pickup_point" id="pickup_input" class="form-control" required placeholder="انقر على الخريطة لتحديد الموقع...">
                        <input type="hidden" name="pickup_lat" id="pickup_lat" required>
                        <input type="hidden" name="pickup_lng" id="pickup_lng" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">الوجهة النهائية (انقر مرة أخرى على الخريطة)</label>
                        <input type="text" name="dropoff_point" id="dropoff_input" class="form-control" required placeholder="إلى أين تريد الذهاب؟">
                        <input type="hidden" name="dropoff_lat" id="dropoff_lat" required>
                        <input type="hidden" name="dropoff_lng" id="dropoff_lng" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">تأكيد طلب الرحلة (حساب الأجرة أوتوماتيك)</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body p-2">
                <div id="map" style="width: 100%; height: 420px; border-radius: 0.5rem;" class="border"></div>
            </div>
        </div>
    </div>
</div>
<div class="card shadow-sm border-0 mt-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0 fw-bold">سجل رحلاتك</h5>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>المدينة</th>
                    <th>خط السير</th>
                    <th>المسافة والأجرة</th>
                    <th>الحالة</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rides as $ride)
                <tr>
                    <td>{{ $ride->city == 'El Kharga' ? 'الخارجة' : 'الداخلة' }}</td>
                    <td>{{ $ride->pickup_point }} -> {{ $ride->dropoff_point }}</td>
                    <td>{{ $ride->distance_km }} كم | <span class="text-success fw-bold">{{ $ride->fare_egp }} ج.م</span></td>
                    <td><span class="badge bg-warning text-dark">{{ $ride->status }}</span></td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center py-4 text-muted">لا توجد رحلات سابقة.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener("DOMContentLoaded", function() {
    const map = L.map('map').setView([25.4411, 30.5428], 13);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        attribution: 'Tiles &copy; Esri — Source: Esri, Maxar, Earthstar Geographics, and the GIS User Community'
    }).addTo(map);

    let pickupMarker = L.marker([25.4411, 30.5428], {draggable: true}).addTo(map);
    let dropoffMarker = null;
    let clickCount = 0;

    const updatePickup = (latlng) => {
        document.getElementById('pickup_input').value = `إحداثيات: ${latlng.lat.toFixed(4)}, ${latlng.lng.toFixed(4)}`;
        document.getElementById('pickup_lat').value = latlng.lat;
        document.getElementById('pickup_lng').value = latlng.lng;
    };

    const updateDropoff = (latlng) => {
        document.getElementById('dropoff_input').value = `إحداثيات: ${latlng.lat.toFixed(4)}, ${latlng.lng.toFixed(4)}`;
        document.getElementById('dropoff_lat').value = latlng.lat;
        document.getElementById('dropoff_lng').value = latlng.lng;
    };

    updatePickup(pickupMarker.getLatLng());

    pickupMarker.on('dragend', function(event) {
        updatePickup(pickupMarker.getLatLng());
    });

    map.on('click', function(e) {
        clickCount++;
        if (clickCount % 2 === 1) {
            pickupMarker.setLatLng(e.latlng);
            updatePickup(e.latlng);
        } else {
            if (dropoffMarker) {
                map.removeLayer(dropoffMarker);
            }
            dropoffMarker = L.marker(e.latlng, {
                draggable: true,
                icon: L.icon({
                    iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
                    shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
                    iconSize: [25, 41],
                    iconAnchor: [12, 41],
                    popupAnchor: [1, -34],
                    shadowSize: [41, 41]
                })
            }).addTo(map);
            updateDropoff(e.latlng);

            dropoffMarker.on('dragend', function() {
                updateDropoff(dropoffMarker.getLatLng());
            });
        }
    });
});
</script>
@endsection
