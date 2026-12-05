<?php

namespace App\Http\Controllers;

use App\Services\AssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssistantController extends Controller
{
    public function ask(Request $request, AssistantService $assistant): JsonResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['passenger', 'driver'], true), 403);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:600'],
            'history' => ['nullable', 'array', 'max:8'],
            'history.*.role' => ['required_with:history', 'in:user,assistant'],
            'history.*.text' => ['required_with:history', 'string', 'max:600'],
            'lat' => ['nullable', 'numeric', 'between:20,32'],
            'lng' => ['nullable', 'numeric', 'between:24,35'],
        ]);

        $out = $assistant->answer($user, $data['message'], $data['history'] ?? [], isset($data['lat'], $data['lng']) ? [(float) $data['lat'], (float) $data['lng']] : null);

        return response()->json($out);
    }
}
