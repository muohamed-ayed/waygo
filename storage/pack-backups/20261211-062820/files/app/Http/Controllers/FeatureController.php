<?php

namespace App\Http\Controllers;

use App\Models\Ride;
use App\Models\SavedPlace;
use App\Models\SupportTicket;
use App\Notifications\RideEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FeatureController extends Controller
{
    /* ---------------------------------------------------------- saved places */

    public function placesIndex(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'passenger', 403);

        return response()->json(['places' => SavedPlace::where('user_id', $request->user()->id)->orderBy('id')->get(['id', 'label', 'icon', 'address', 'lat', 'lng'])]);
    }

    public function placesStore(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'passenger', 403);
        $data = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'icon' => ['nullable', 'in:fa-house,fa-briefcase,fa-star,fa-heart,fa-location-dot,fa-graduation-cap,fa-mosque'],
            'address' => ['nullable', 'string', 'max:190'],
            'lat' => ['required', 'numeric', 'between:20,32'],
            'lng' => ['required', 'numeric', 'between:24,35'],
        ]);
        abort_if(SavedPlace::where('user_id', $request->user()->id)->count() >= 12, 422, 'الحد الأقصى 12 مكان محفوظ.');
        $place = SavedPlace::create($data + ['user_id' => $request->user()->id, 'icon' => $data['icon'] ?? 'fa-location-dot']);

        return response()->json(['ok' => true, 'place' => $place->only(['id', 'label', 'icon', 'address', 'lat', 'lng'])], 201);
    }

    public function placesDestroy(Request $request, SavedPlace $place): JsonResponse
    {
        abort_unless($place->user_id === $request->user()->id, 403);
        $place->delete();

        return response()->json(['ok' => true]);
    }

    /* ---------------------------------------------------------- support */

    public function supportIndex(Request $request): View
    {
        $user = $request->user();
        if ($user->role === 'admin') {
            $status = $request->query('status', 'open');
            $tickets = SupportTicket::with(['user', 'replies'])->when($status !== 'all', fn ($q) => $q->where('status', $status))->latest()->paginate(15)->withQueryString();

            return view('pages.support-admin', ['tickets' => $tickets, 'status' => $status, 'openCount' => SupportTicket::where('status', 'open')->count()]);
        }

        return view('pages.support', [
            'tickets' => SupportTicket::with('replies')->where('user_id', $user->id)->latest()->take(30)->get(),
            'rides' => Ride::where(fn ($q) => $q->where('user_id', $user->id)->orWhere('driver_id', $user->id))->latest()->take(15)->get(['id', 'pickup_point', 'dropoff_point', 'created_at']),
        ]);
    }

    public function supportStore(Request $request)
    {
        $user = $request->user();
        abort_if($user->role === 'admin', 403);
        $data = $request->validate([
            'category' => ['required', 'in:'.implode(',', array_keys(SupportTicket::CATEGORIES))],
            'subject' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'min:5', 'max:2000'],
            'ride_id' => ['nullable', 'integer'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        $photo = $request->file('photo');
        unset($data['photo']);
        if (! empty($data['ride_id'])) {
            $mine = Ride::whereKey($data['ride_id'])->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('driver_id', $user->id))->exists();
            abort_unless($mine, 403);
        }
        abort_if(SupportTicket::where('user_id', $user->id)->where('status', 'open')->count() >= 5, 429, 'عندك ٥ بلاغات مفتوحة، استنى الرد عليها الأول.');
        $ticket = SupportTicket::create($data + ['user_id' => $user->id]);

        /* The picture goes with the report, so a human sees what he saw instead of reading a
           description of it. */
        if ($photo) {
            $ext = strtolower($photo->getClientOriginalExtension() ?: 'jpg');
            $name = \Illuminate\Support\Str::random(40) . '.' . $ext;
            $photo->storeAs('support-photo/' . $user->id, $name, 'local');
            $ticket->update(['photo_path' => 'support-photo/' . $user->id . '/' . $name]);
        }

        return redirect()->route('support.index')->with('success', 'وصلنا بلاغك، هنرد عليك هنا وفي الإشعارات.');
    }

    /** The picture on a report: the rider who sent it, or an admin, and nobody else. */
    public function supportPhoto(Request $request, SupportTicket $ticket)
    {
        $user = $request->user();
        $mine = (int) $ticket->user_id === (int) $user->id;
        abort_unless($mine || $user->role === 'admin', 403);
        abort_unless($ticket->photo_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($ticket->photo_path), 404);

        return response()->file(\Illuminate\Support\Facades\Storage::disk('local')->path($ticket->photo_path));
    }

    /** The rider writes back on his own ticket; the thread keeps both sides. */
    public function supportRiderReply(Request $request, SupportTicket $ticket)
    {
        $user = $request->user();
        abort_unless((int) $ticket->user_id === (int) $user->id, 403);

        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:2000'],
            'reply_media' => ['nullable', 'file', 'max:8192', 'mimes:jpg,jpeg,png,webp,webm,ogg,oga,mp3,m4a,mp4,wav'],
        ]);

        $media = $request->file('reply_media');
        $body = trim((string) ($data['body'] ?? ''));
        if ($body === '' && ! $media) {
            throw \Illuminate\Validation\ValidationException::withMessages(['body' => 'اكتب رسالة أو ارفق صورة أو تسجيل.']);
        }

        $this->addReply($ticket, $user, 'rider', $body, $media);

        return back()->with('success', 'وصلت رسالتك، هنرد عليك هنا.');
    }

    /** One turn of the thread, with its own media file, so nothing overwrites what came before. */
    private function addReply(SupportTicket $ticket, $user, string $role, string $body, $media): void
    {
        $path = null;
        $kind = null;
        if ($media) {
            $ext = strtolower($media->getClientOriginalExtension() ?: 'jpg');
            $kind = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) ? 'image' : 'audio';
            $name = \Illuminate\Support\Str::random(40) . '.' . $ext;
            $media->storeAs('support-reply/' . $ticket->id, $name, 'local');
            $path = 'support-reply/' . $ticket->id . '/' . $name;
        }

        $ticket->replies()->create([
            'author_id' => $user?->id,
            'role' => $role,
            'body' => $body !== '' ? $body : null,
            'media_path' => $path,
            'media_kind' => $kind,
        ]);
    }

    /** One reply's picture or voice note: the rider on that ticket, or an admin. */
    public function supportReplyMedia(Request $request, \App\Models\SupportReply $reply)
    {
        $user = $request->user();
        $ticket = $reply->ticket;
        abort_unless($ticket && ((int) $ticket->user_id === (int) $user->id || $user->role === 'admin'), 403);
        abort_unless($reply->media_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($reply->media_path), 404);

        return response()->file(\Illuminate\Support\Facades\Storage::disk('local')->path($reply->media_path));
    }

    public function supportReply(Request $request, SupportTicket $ticket)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'in:open,resolved'],
            'reply_media' => ['nullable', 'file', 'max:8192', 'mimes:jpg,jpeg,png,webp,webm,ogg,oga,mp3,m4a,mp4,wav'],
        ]);

        $media = $request->file('reply_media');
        $body = trim((string) ($data['body'] ?? ''));
        if ($body === '' && ! $media) {
            throw \Illuminate\Validation\ValidationException::withMessages(['body' => 'اكتب رد أو ارفق صورة أو تسجيل.']);
        }

        $this->addReply($ticket, $request->user(), 'admin', $body, $media);
        $ticket->update([
            'status' => $data['status'],
            'replied_at' => now(),
            'admin_reply' => $body !== '' ? $body : $ticket->admin_reply,
        ]);
        $ticket->user?->notify(new RideEvent('support', 'رد على بلاغك', 'رد الدعم على بلاغك: '.$ticket->subject, $ticket->ride_id, 'Reply to your report', 'Support replied to your report: '.$ticket->subject));

        return back()->with('success', 'تم إرسال الرد.');
    }

    /* ---------------------------------------------------------- captain */

    public function earnings(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->role === 'driver', 403);
        $done = fn () => Ride::where('driver_id', $user->id)->where('status', 'completed');
        $sum = fn ($q) => (float) $q->sum(DB::raw('COALESCE(driver_earnings_egp, 0) + COALESCE(tip_egp, 0)'));
        $days = collect(range(6, 0))->map(function ($i) use ($done, $sum) {
            // A day on this chart is a Cairo day, so the query window is that day in UTC.
            $d = now(\App\Support\Dates::TZ)->subDays($i)->startOfDay();
            $from = $d->copy()->utc();
            $to = $d->copy()->endOfDay()->utc();

            return ['label' => \App\Support\Digits::ar($d->format('j/n')), 'total' => $sum($done()->whereBetween('completed_at', [$from, $to])), 'trips' => $done()->whereBetween('completed_at', [$from, $to])->count()];
        });
        $rated = $done()->whereNotNull('driver_rating');

        return view('pages.earnings', [
            'today' => $sum($done()->whereBetween('completed_at', \App\Support\Dates::todayRange())),
            'week' => $sum($done()->where('completed_at', '>=', now()->subDays(7))),
            'month' => $sum($done()->where('completed_at', '>=', now()->subDays(30))),
            'all' => $sum($done()),
            'trips' => $done()->count(),
            'tips' => (float) $done()->sum('tip_egp'),
            'rating' => $rated->count() ? round((float) $rated->avg('driver_rating'), 2) : null,
            'ratingCount' => $rated->count(),
            'days' => $days,
        ]);
    }

    /* ---------------------------------------------------------- admin reports */

    /** The date fields print day/month/year in Arabic-Indic, so they are read the same way back. */
    private function reportDate(?string $value, $fallback): \Illuminate\Support\Carbon
    {
        $value = trim((string) $value);
        $value = str_replace(['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'], ['0','1','2','3','4','5','6','7','8','9'], $value);

        foreach (['d/m/Y', 'Y-m-d', 'd-m-Y'] as $format) {
            try {
                return \Illuminate\Support\Carbon::createFromFormat($format, $value) ?: \Illuminate\Support\Carbon::parse($fallback);
            } catch (\Throwable) {
                continue;
            }
        }

        return \Illuminate\Support\Carbon::parse($fallback);
    }

    public function reports(Request $request): View|StreamedResponse|\Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate(['from' => ['nullable', 'string', 'max:20'], 'to' => ['nullable', 'string', 'max:20'], 'format' => ['nullable', 'in:csv,xlsx']]);
        // The admin picks Cairo days; the rows are stored in UTC.
        $from = $this->reportDate($data['from'] ?? null, now(\App\Support\Dates::TZ)->subDays(29))->startOfDay()->utc();
        $to = $this->reportDate($data['to'] ?? null, now(\App\Support\Dates::TZ))->endOfDay()->utc();
        $rides = Ride::with(['user:id,name', 'driver:id,name'])->whereBetween('created_at', [$from, $to])->orderBy('id');

        $head = ['رقم الرحلة', 'التاريخ والوقت', 'الحالة', 'النوع', 'الراكب', 'الكابتن', 'من', 'إلى', 'الأجرة (ج.م)', 'البقشيش (ج.م)', 'سبب الإلغاء'];
        $line = function ($r) {
            return [
                (int) $r->id, $r->created_at, \App\Models\Ride::STATUS_LABELS[$r->status] ?? $r->status,
                config('waygo.ride_types.'.$r->ride_type.'.label', $r->ride_type), $r->user?->name ?? '', $r->driver?->name ?? '',
                $r->pickup_point ?? '', $r->dropoff_point ?? '', (float) $r->fare_egp, (float) $r->tip_egp, $r->cancel_reason ?? '',
            ];
        };

        if (($data['format'] ?? null) === 'xlsx' && \App\Support\XlsxWriter::available()) {
            $tmp = tempnam(sys_get_temp_dir(), 'wgx');
            $rows = [];
            foreach ((clone $rides)->cursor() as $r) {
                $rows[] = $line($r);
            }
            \App\Support\XlsxWriter::build($tmp, 'الرحلات', $head, $rows, [8, 9]);

            return response()->download($tmp, 'waygo-rides-'.$from->format('Ymd').'-'.$to->format('Ymd').'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend(true);
        }

        if (in_array($data['format'] ?? null, ['csv', 'xlsx'], true)) {
            return response()->streamDownload(function () use ($rides, $head, $line) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, $head);
                foreach ($rides->cursor() as $r) {
                    fputcsv($out, array_map(fn ($v) => $v instanceof \DateTimeInterface ? $v->copy()->setTimezone(\App\Support\Dates::TZ)->format('Y-m-d H:i') : (preg_match('/^[=+\-@]/', (string) $v) ? "'".$v : $v), $line($r)));
                }
                fclose($out);
            }, 'waygo-rides-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $all = (clone $rides)->get();
        $completed = $all->where('status', 'completed');

        return view('pages.reports', [
            'from' => $from, 'to' => $to,
            'total' => $all->count(), 'completed' => $completed->count(), 'cancelled' => $all->where('status', 'cancelled')->count(),
            'revenue' => (float) $completed->sum('fare_egp'), 'tips' => (float) $completed->sum('tip_egp'),
            'byType' => $completed->groupBy('ride_type')->map(fn ($g) => ['n' => $g->count(), 'sum' => (float) $g->sum('fare_egp')]),
            'reasons' => $all->where('status', 'cancelled')->whereNotNull('cancel_reason')->groupBy('cancel_reason')->map->count(),
            'top' => $completed->groupBy('driver_id')->map(fn ($g) => ['name' => $g->first()->driver?->name ?? '—', 'n' => $g->count(), 'sum' => (float) $g->sum('fare_egp')])->sortByDesc('n')->take(5)->values(),
        ]);
    }
}
