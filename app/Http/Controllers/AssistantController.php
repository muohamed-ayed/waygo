<?php

namespace App\Http\Controllers;

use App\Models\AssistantMessage;
use App\Models\Ride;
use App\Models\SupportTicket;
use App\Support\Digits;
use App\Services\AssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AssistantController extends Controller
{
    /** Answers one question from the WAYGO assistant. */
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

        /* A dead end is a door, not a wall: the panel turns this flag into one button that opens
           the Support form with his question already in it. */
        if (! isset($out['no_answer']) && $assistant->isNoAnswer((string) ($out['reply'] ?? ''))) {
            $out['no_answer'] = true;
        }

        /* The record holds real turns only: a suggested chip or a plain greeting is not something the
           rider asked, and filling the log with them would bury what he did ask. */
        if (($out['record'] ?? true) !== false && trim((string) ($out['reply'] ?? '')) !== '') {
            AssistantMessage::record($user->id, 'user', $data['message']);
            AssistantMessage::record($user->id, 'assistant', (string) $out['reply'], $out['places'] ?? null, $out['source'] ?? null);
        }

        return response()->json($out);
    }

    /**
     * A voice note when the device cannot turn speech into text: the recording is kept with the
     * conversation and handed back to the panel so he can play it, and the reply says plainly
     * that it was not transcribed rather than pretending it was understood.
     */
    public function voice(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['passenger', 'driver'], true), 403);

        $data = $request->validate([
            'audio' => ['required', 'file', 'mimes:webm,ogg,oga,mp3,m4a,mp4,wav', 'max:5120'],
            'seconds' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        $file = $data['audio'];
        $name = Str::random(40) . '.' . ($file->getClientOriginalExtension() ?: 'webm');
        $file->storeAs('assistant-voice/' . $user->id, $name, 'local');

        $secs = (int) ($data['seconds'] ?? 0);
        $shown = Digits::ar($secs);
        $reply = app()->getLocale() === 'en'
            ? 'I got your voice note' . ($secs ? ' (' . $shown . ' seconds)' : '') . ' and kept it with this conversation. Turning speech into text is not available on this device right now, so type your question and I will answer it.'
            : 'وصلتني رسالتك الصوتية' . ($secs ? ' (' . $shown . ' ثانية)' : '') . ' وحفظتها مع المحادثة. تحويل الصوت لنص مش متاح على الجهاز ده دلوقتي، فاكتب سؤالك وأنا أجاوبك.';

        $url = route('assistant.voice.file', ['name' => $name]);
        AssistantMessage::record($user->id, 'user', app()->getLocale() === 'en'
            ? 'Voice note' . ($secs ? ' · ' . $shown . 's' : '')
            : 'رسالة صوتية' . ($secs ? ' · ' . $shown . ' ثانية' : ''), null, 'voice', $url, 'audio');
        AssistantMessage::record($user->id, 'assistant', $reply, null, 'voice');

        return response()->json([
            'reply' => $reply,
            'audio' => ['url' => route('assistant.voice.file', ['name' => $name]), 'seconds' => $secs],
        ]);
    }

    /**
     * A photo from the camera or the gallery, kept with the conversation. Nothing here pretends to
     * understand the picture; it is stored, shown back to him, and the reply says where a photo of
     * a real problem actually gets looked at.
     */
    public function photo(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['passenger', 'driver'], true), 403);

        $data = $request->validate([
            'photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp,heic,heif', 'max:8192'],
        ]);

        $file = $data['photo'];
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $name = Str::random(40) . '.' . $ext;
        $file->storeAs('assistant-photo/' . $user->id, $name, 'local');

        $reply = app()->getLocale() === 'en'
            ? 'I got the photo and kept it with this conversation. I cannot read pictures, so if it shows a problem with a ride, a car or a payment, write the problem here and I will file the report with this photo attached.'
            : 'وصلتني الصورة وحفظتها مع المحادثة. أنا مش بقدر أشوف الصور، فلو اللي فيها مشكلة في رحلة أو عربية أو دفع، اكتب المشكلة هنا وأنا هسجّل البلاغ بالصورة دي معاه.';

        $url = route('assistant.photo.file', ['name' => $name]);
        AssistantMessage::record($user->id, 'user', app()->getLocale() === 'en' ? 'Photo' : 'صورة', null, 'photo', $url, 'photo');
        AssistantMessage::record($user->id, 'assistant', $reply, null, 'photo');

        return response()->json([
            'reply' => $reply,
            'photo' => ['url' => route('assistant.photo.file', ['name' => $name])],
        ]);
    }

    /**
     * A complaint filed from the conversation. The assistant keeps the rider's own words and the
     * photo he already sent, and binds the report to the ride that is running so admin opens a
     * report with a trip and a captain on it. With no ride to prove, it files without one.
     */
    public function complaint(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['passenger', 'driver'], true), 403);

        $data = $request->validate([
            'message' => ['required', 'string', 'min:3', 'max:2000'],
            'category' => ['nullable', 'in:'.implode(',', array_keys(SupportTicket::CATEGORIES))],
            'ride_id' => ['nullable', 'integer'],
            'photo' => ['nullable', 'string', 'max:160'],
        ]);

        $rideId = null;
        $captain = null;
        if (! empty($data['ride_id'])) {
            $ride = Ride::whereKey($data['ride_id'])->where('user_id', $user->id)->first();
            if ($ride) {
                $rideId = $ride->id;
                $captain = optional($ride->driver)->name;
            }
        }

        abort_if(SupportTicket::where('user_id', $user->id)->where('status', 'open')->count() >= 5, 429, 'عندك 5 بلاغات مفتوحة، استنى الرد عليها الأول.');

        $message = trim($data['message']);
        $ticket = SupportTicket::create([
            'user_id' => $user->id,
            'ride_id' => $rideId,
            'category' => $data['category'] ?? 'other',
            'subject' => mb_substr($message, 0, 110),
            'message' => $message,
        ]);

        /* The photo he sent into the conversation travels with the report: admin sees what he saw. */
        $name = basename((string) ($data['photo'] ?? ''));
        if ($name !== '' && $name !== '.' && $name !== '..') {
            $from = 'assistant-photo/'.$user->id.'/'.$name;
            $to = 'support-photo/'.$user->id.'/'.$name;
            if (Storage::disk('local')->exists($from)) {
                Storage::disk('local')->copy($from, $to);
                $ticket->update(['photo_path' => $to]);
            }
        }

        return response()->json([
            'ok' => true,
            'number' => $ticket->id,
            'ride' => (bool) $rideId,
            'captain' => $captain,
            'photo' => (bool) $ticket->photo_path,
        ]);
    }

    /** Show a photo back. Only its owner can fetch it: the path is built from his own id. */
    public function photoFile(Request $request, string $name)
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['passenger', 'driver'], true), 403);
        abort_unless(preg_match('/^[A-Za-z0-9]{40}\.[a-z]{3,4}$/', $name) === 1, 404);

        $path = 'assistant-photo/' . $user->id . '/' . $name;
        abort_unless(Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path));
    }

    /** Play a voice note back. Only its owner can fetch it: the path is built from his own id. */
    public function voiceFile(Request $request, string $name)
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['passenger', 'driver'], true), 403);
        abort_unless(preg_match('/^[A-Za-z0-9]{40}\.[a-z0-9]{2,4}$/', $name) === 1, 404);

        $path = 'assistant-voice/' . $user->id . '/' . $name;
        abort_unless(Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path));
    }

    /** The conversation so far, oldest first, so the panel opens where it left off. */
    public function history(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['passenger', 'driver'], true), 403);

        $rows = AssistantMessage::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subDays(AssistantMessage::KEEP_DAYS))
            ->orderBy('id')
            ->get(['role', 'text', 'media_url', 'media_kind', 'places', 'created_at'])
            ->map(fn ($m) => [
                'role' => $m->role,
                'text' => $m->text,
                'media' => $m->media_url ? ['kind' => $m->media_kind, 'url' => $m->media_url] : null,
                'places' => $m->places ?: [],
                'at' => optional($m->created_at)->toIso8601String(),
            ]);

        return response()->json(['messages' => $rows]);
    }
}
