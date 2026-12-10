<?php

namespace App\Http\Controllers;

use App\Models\Station;
use App\Models\User;
use App\Models\VehiclePhoto;
use App\Services\VehiclePhotoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Captain vehicle profile: type, capacity and the three vehicle photos.
 */
class CaptainProfileController extends Controller
{
    public function __construct(private VehiclePhotoService $photos)
    {
    }

    public function show(Request $request): View
    {
        $captain = $request->user()->load('vehiclePhotos', 'homeStation');

        return view('captain.vehicle', [
            'captain' => $captain,
            'photos' => $captain->vehiclePhotos->keyBy('side'),
            'stations' => Station::active()->where('kind', 'center')->orderBy('sort_order')->get(),
        ]);
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'vehicle_type' => ['required', 'in:car,scooter,motorcycle,microbus'],
            'vehicle_capacity' => ['required', 'integer', 'min:1', 'max:60'],
            'vehicle_plate' => ['nullable', 'string', 'max:24'],
            'home_station_id' => ['nullable', 'integer', 'exists:stations,id'],
        ]);

        $request->user()->update($data);

        return back()->with('success', 'تم حفظ بيانات المركبة.');
    }

    public function upload(Request $request, string $side)
    {
        $request->validate(['photo' => ['required', 'file', 'max:5120']]);

        $this->photos->store($request->user(), $side, $request->file('photo'));

        return back()->with('success', 'تم رفع صورة المركبة.');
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
