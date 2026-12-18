<?php

namespace App\Http\Controllers;

use App\Services\PlacesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Name search for the ride screen (places, not street addresses) + reverse lookup for a tapped point. */
class PlaceController extends Controller
{
    /** Wires the places service. */
    public function __construct(private PlacesService $places) {}

    /** Searches places by name. */
    public function search(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:80'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $out = $this->places->search(
            $data['q'],
            isset($data['lat']) ? (float) $data['lat'] : null,
            isset($data['lng']) ? (float) $data['lng'] : null,
        );

        return response()->json($out);
    }

    /** Names around the rider, so the picker has nearby places before a key is typed. */
    public function nearby(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        return response()->json($this->places->nearby(
            isset($data['lat']) ? (float) $data['lat'] : null,
            isset($data['lng']) ? (float) $data['lng'] : null,
        ));
    }

    /** The place at a point on the map. */
    public function reverse(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $place = $this->places->reverse((float) $data['lat'], (float) $data['lng']);

        // Same envelope as the other JSON endpoints; the flat fields stay on top for the
        // map JS that already reads name/subtitle straight off the response.
        return response()->json(['place' => $place] + (array) $place);
    }
}
