<?php

namespace App\Http\Controllers;

use App\Models\AssistantMessage;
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

        /* The record holds real turns only: a suggested chip or a plain greeting is not something the
           rider asked, and filling the log with them would bury what he did ask. */
        if (($out['record'] ?? true) !== false && trim((string) ($out['reply'] ?? '')) !== '') {
            AssistantMessage::record($user->id, 'user', $data['message']);
            AssistantMessage::record($user->id, 'assistant', (string) $out['reply'], $out['places'] ?? null, $out['source'] ?? null);
        }

        return response()->json($out);
    }

    /** The conversation so far, oldest first, so the panel opens where it left off. */
    public function history(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['passenger', 'driver'], true), 403);

        $rows = AssistantMessage::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subDays(AssistantMessage::KEEP_DAYS))
            ->orderBy('id')
            ->get(['role', 'text', 'places', 'created_at'])
            ->map(fn ($m) => [
                'role' => $m->role,
                'text' => $m->text,
                'places' => $m->places ?: [],
                'at' => optional($m->created_at)->toIso8601String(),
            ]);

        return response()->json(['messages' => $rows]);
    }
}
