<?php

namespace App\Http\Controllers;

use App\Models\Station;
use App\Models\User;
use App\Models\VehiclePhoto;
use App\Services\VehiclePhotoService;
use App\Support\VehicleClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Captain vehicle profile: type, capacity and the three vehicle photos.
 */
class CaptainProfileController extends Controller
{
    /** Wires the vehicle photo service. */
    public function __construct(private VehiclePhotoService $photos)
    {
    }

    /** The captain's vehicle page. */
    public function show(Request $request): View
    {
        $captain = $request->user()->load('vehiclePhotos', 'homeStation');

        return view('captain.vehicle', [
            'captain' => $captain,
            'photos' => $captain->vehiclePhotos->keyBy('side'),
            'stations' => Station::active()->where('kind', 'center')->orderBy('sort_order')->get(),
        ]);
    }

    /** Saves the captain's vehicle: its class, its plate and its home stand. */
    public function save(Request $request)
    {
        $captain = $request->user();

        /* A station captain picks turbo or regular, and the seats follow the class: 15 or 14.
           The seat count is not a field on this page any more. */
        if ($captain->isStationCaptain()) {
            $data = $request->validate([
                'vehicle_class' => ['required', 'in:regular,turbo'],
                'vehicle_plate' => ['required', 'string', 'max:24'],
                'home_station_id' => ['required', 'integer', 'exists:stations,id'],
            ], [
                'vehicle_plate.required' => 'اكتب رقم اللوحة، مطلوب.',
                'home_station_id.required' => 'اختار الموقف الأساسي، مطلوب.',
                'home_station_id.exists' => 'الموقف اللي اختارته مش موجود.',
            ]);

            $class = VehicleClass::normalize($data['vehicle_class']);

            $captain->update([
                'vehicle_class' => $class,
                'vehicle_type' => 'microbus',
                'vehicle_capacity' => VehicleClass::seats($class),
                'vehicle_plate' => $data['vehicle_plate'],
                'home_station_id' => $data['home_station_id'],
            ]);

            /* A car that is still loading is the car on his account: switching from regular to turbo
               while the stand is open has to move the open trip with it, or the rider's page keeps
               selling 14 seats on a 15-seat car. Never below the seats already sold. */
            $seats = VehicleClass::seats($class);
            \App\Models\Trip::where('captain_id', $captain->id)
                ->where('status', 'boarding')
                ->where('seats_taken', '<=', $seats)
                ->update(['vehicle_type' => $class, 'capacity' => $seats]);

            return back()->with('success', __('تم حفظ بيانات المركبة.'));
        }

        $data = $request->validate([
            'vehicle_type' => ['required', 'in:car,scooter,motorcycle,microbus'],
            'vehicle_capacity' => ['required', 'integer', 'min:1', 'max:60'],
            'vehicle_plate' => ['required', 'string', 'max:24'],
            'home_station_id' => ['required', 'integer', 'exists:stations,id'],
        ], [
            'vehicle_plate.required' => 'اكتب رقم اللوحة، مطلوب.',
            'home_station_id.required' => 'اختار الموقف الأساسي، مطلوب.',
            'home_station_id.exists' => 'الموقف اللي اختارته مش موجود.',
        ]);

        $captain->update($data);

        return back()->with('success', __('تم حفظ بيانات المركبة.'));
    }

    /** Stores one vehicle photo (front, back, side or inside). */
    public function upload(Request $request, string $side)
    {
        $request->validate(['photo' => ['required', 'file', 'max:5120']], [
            'photo.max' => 'الصورة أكبر من 5 ميجا، اختار صورة أصغر.',
            'photo.required' => 'اختار صورة الأول.',
        ]);

        $this->photos->store($request->user(), $side, $request->file('photo'));

        return back()->with('success', __('تم رفع صورة المركبة.'));
    }

    /** Serve a vehicle photo to its owner or an admin only. */
    public function photo(Request $request, VehiclePhoto $photo)
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || (int) $photo->user_id === (int) $user->id, 403);

        abort_unless(Storage::disk('local')->exists($photo->path), 404);

        return response()->file(Storage::disk('local')->path($photo->path), [
            'Content-Type' => $photo->mime_type,
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
