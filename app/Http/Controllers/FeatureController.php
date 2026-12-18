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

    /** Saves a place the rider uses often. */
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

    /** Deletes one of the rider's saved places. */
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
            /* A cancelled ride is not something to complain about any more: he was offered one he
               had cancelled himself, so the picker leaves them out. */
            'rides' => Ride::where(fn ($q) => $q->where('user_id', $user->id)->orWhere('driver_id', $user->id))
                ->where('status', '!=', 'cancelled')
                ->latest()->take(15)->get(['id', 'pickup_point', 'dropoff_point', 'created_at']),
        ]);
    }

    /** Opens a support ticket. */
    public function supportStore(Request $request)
    {
        $user = $request->user();
        abort_if($user->role === 'admin', 403);
        $data = $request->validate([
            'category' => ['required', 'in:'.implode(',', array_keys(SupportTicket::CATEGORIES))],
            'message' => ['required', 'string', 'min:5', 'max:2000'],
            'ride_id' => ['nullable', 'integer'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ], [
            'category.required' => 'اختار نوع المشكلة.',
            'message.required' => 'اكتب التفاصيل، مطلوبة.',
            'message.min' => 'اكتب التفاصيل شوية أوضح.',
        ]);

        /* The title field was removed from the form: the type and the details say everything. The
           column still needs a value, so it takes the first part of the details as a title the admin
           reads in the list. */
        $headline = trim((string) preg_replace('/\s+/u', ' ', (string) $data['message']));
        $data['subject'] = mb_substr($headline, 0, 70) ?: SupportTicket::labelFor($data['category']);

        $photo = $request->file('photo');
        unset($data['photo']);
        if (! empty($data['ride_id'])) {
            $mine = Ride::whereKey($data['ride_id'])->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('driver_id', $user->id))->exists();
            abort_unless($mine, 403);
        }
        abort_if(SupportTicket::where('user_id', $user->id)->where('status', 'open')->count() >= 5, 429, 'عندك 5 بلاغات مفتوحة، استنى الرد عليها الأول.');
        $ticket = SupportTicket::create($data + ['user_id' => $user->id]);

        /* The picture goes with the report, so a human sees what he saw instead of reading a
           description of it. */
        if ($photo) {
            $ext = strtolower($photo->getClientOriginalExtension() ?: 'jpg');
            $name = \Illuminate\Support\Str::random(40) . '.' . $ext;
            $photo->storeAs('support-photo/' . $user->id, $name, 'local');
            $ticket->update(['photo_path' => 'support-photo/' . $user->id . '/' . $name]);
        }

        return redirect()->route('support.index')->with('success', __('وصلنا بلاغك، هنرد عليك هنا وفي الإشعارات.'));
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

        return back()->with('success', __('وصلت رسالتك، هنرد عليك هنا.'));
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

    /** The admin's reply on a ticket. */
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

        return back()->with('success', __('تم إرسال الرد.'));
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
            /* The wallet used to be a second menu item next to this page. It is one subject, so the
               balance he would have gone there for sits at the top of this screen. */
            'balance' => (float) $user->wallet_balance_egp,
        ]);
    }

    /* ---------------------------------------------------------- admin reports */

    /** The date fields print day/month/year in Arabic-Indic, so they are read the same way back. */
    private function reportDate(?string $value, $fallback): \Illuminate\Support\Carbon
    {
        $value = trim((string) $value);
        $value = str_replace(['0','1','2','3','4','5','6','7','8','9'], ['0','1','2','3','4','5','6','7','8','9'], $value);

        foreach (['d/m/Y', 'Y-m-d', 'd-m-Y'] as $format) {
            try {
                return \Illuminate\Support\Carbon::createFromFormat($format, $value, \App\Support\Dates::TZ)
                    ?: \Illuminate\Support\Carbon::parse($fallback, \App\Support\Dates::TZ);
            } catch (\Throwable) {
                continue;
            }
        }

        return \Illuminate\Support\Carbon::parse($fallback, \App\Support\Dates::TZ);
    }

    /** The admin reports, shown or exported as a file. */
    public function reports(Request $request): View|StreamedResponse|\Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate(['from' => ['nullable', 'string', 'max:20'], 'to' => ['nullable', 'string', 'max:20'], 'format' => ['nullable', 'in:csv,xlsx']]);
        // The admin picks Cairo days and the rows are stored in UTC, so the window is the two
        // Cairo days' own bounds: 00:00 on the first, 23:59:59 on the last, both included.
        $tz = \App\Support\Dates::TZ;
        $fromDay = $this->reportDate($data['from'] ?? null, now($tz)->subDays(29))->startOfDay();
        $toDay = $this->reportDate($data['to'] ?? null, now($tz))->startOfDay();
        if ($toDay->lt($fromDay)) {
            [$fromDay, $toDay] = [$toDay, $fromDay];
        }
        $from = $fromDay->copy()->utc();
        $to = $toDay->copy()->endOfDay()->utc();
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
                // Same wall clock as the CSV: the admin's Cairo time, not the UTC the row is stored in.
                $rows[] = array_map(fn ($v) => $v instanceof \DateTimeInterface ? \Illuminate\Support\Carbon::instance($v)->setTimezone(\App\Support\Dates::TZ) : $v, $line($r));
            }
            \App\Support\XlsxWriter::build($tmp, 'الرحلات', $head, $rows, [8, 9]);

            return response()->download($tmp, 'waygo-rides-'.$fromDay->format('Ymd').'-'.$toDay->format('Ymd').'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend(true);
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
            }, 'waygo-rides-'.$fromDay->format('Ymd').'-'.$toDay->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        // ---- Aggregated in SQL -------------------------------------------------
        // This page used to load every ride, booking and payment in the window into PHP and
        // add them up in memory: 20k rides meant seconds of work for a screenful of numbers.
        // The rows are now grouped by hour in the database (a month is at most 744 buckets)
        // and PHP only folds the hours into the admin's Cairo days. An hour bucket always
        // belongs to exactly one Cairo day, so a daylight-saving change stays exact.
        $hourExpr = fn (string $column) => DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m-%d %H:00:00', {$column})"
            : "DATE_FORMAT({$column}, '%Y-%m-%d %H:00:00')";
        $liveStatus = ['held', 'confirmed', 'boarded'];
        $live = fn ($b) => in_array($b->status, $liveStatus, true);
        $dayKey = fn ($bucket) => $bucket
            ? \Illuminate\Support\Carbon::parse($bucket, 'UTC')->setTimezone($tz)->format('Y-m-d')
            : null;

        // One bucket per Cairo day in the window, so the chart always shows every day.
        $series = [];
        for ($day = $fromDay->copy(); $day->lte($toDay); $day->addDay()) {
            $series[$day->format('Y-m-d')] = ['rides' => 0, 'revenue' => 0.0, 'bookings' => 0, 'seats' => 0, 'seatValue' => 0.0, 'collected' => 0.0];
        }
        $add = function ($day, array $values) use (&$series) {
            if ($day === null || ! isset($series[$day])) {
                return;
            }
            foreach ($values as $key => $value) {
                $series[$day][$key] += $value;
            }
        };

        $rideBuckets = DB::table('rides')
            ->whereBetween('created_at', [$from, $to])
            ->groupBy('bucket')
            ->selectRaw($hourExpr('created_at').' as bucket')
            ->selectRaw('count(*) as n')
            ->selectRaw("sum(case when status = 'completed' then 1 else 0 end) as done")
            ->selectRaw("sum(case when status = 'cancelled' then 1 else 0 end) as cancelled")
            ->selectRaw("sum(case when status = 'completed' then coalesce(fare_egp, 0) else 0 end) as fare")
            ->selectRaw("sum(case when status = 'completed' then coalesce(tip_egp, 0) else 0 end) as tip")
            ->get();

        $total = 0;
        $completedCount = 0;
        $cancelledCount = 0;
        $revenue = 0.0;
        $tips = 0.0;
        foreach ($rideBuckets as $row) {
            $total += (int) $row->n;
            $completedCount += (int) $row->done;
            $cancelledCount += (int) $row->cancelled;
            $revenue += (float) $row->fare;
            $tips += (float) $row->tip;
            $add($dayKey($row->bucket), ['rides' => (int) $row->n, 'revenue' => (float) $row->fare + (float) $row->tip]);
        }

        $byType = DB::table('rides')->whereBetween('created_at', [$from, $to])->where('status', 'completed')
            ->groupBy('ride_type')
            ->selectRaw("coalesce(ride_type, '') as k, count(*) as n, sum(coalesce(fare_egp, 0)) as s")
            ->get()
            ->mapWithKeys(fn ($r) => [$r->k => ['n' => (int) $r->n, 'sum' => (float) $r->s]]);

        $reasons = DB::table('rides')->whereBetween('created_at', [$from, $to])
            ->where('status', 'cancelled')->whereNotNull('cancel_reason')
            ->groupBy('cancel_reason')
            ->selectRaw('cancel_reason as k, count(*) as n')
            ->pluck('n', 'k')->map(fn ($n) => (int) $n);

        $top = DB::table('rides as r')->whereBetween('r.created_at', [$from, $to])
            ->where('r.status', 'completed')->whereNotNull('r.driver_id')
            ->leftJoin('users as u', 'u.id', '=', 'r.driver_id')
            ->groupBy('r.driver_id', 'u.name')
            ->selectRaw("coalesce(u.name, '—') as name, count(*) as n, sum(coalesce(r.fare_egp, 0)) as s")
            ->orderByDesc('n')->limit(5)->get()
            ->map(fn ($r) => ['name' => $r->name, 'n' => (int) $r->n, 'sum' => (float) $r->s])->values();

        $statusCounts = DB::table('rides')->whereBetween('created_at', [$from, $to])
            ->groupBy('status')->selectRaw('status, count(*) as n')
            ->pluck('n', 'status')->map(fn ($n) => (int) $n);

        $statusChart = collect([
            'completed' => ['#2f9d7f', __('مكتملة')],
            'accepted' => ['#7aa7c7', __('جارية')],
            'pending' => ['#c08a2a', __('منتظرة')],
            'cancelled' => ['#c85a4f', __('ملغية')],
        ])->map(fn ($meta, $key) => ['label' => $meta[1], 'n' => (int) ($statusCounts[$key] ?? 0), 'color' => $meta[0]])
            ->merge($statusCounts->filter(fn ($n, $k) => ! in_array($k, ['completed', 'accepted', 'pending', 'cancelled'], true))
                ->map(fn ($n, $k) => ['label' => \App\Models\Ride::STATUS_LABELS[$k] ?? $k, 'n' => (int) $n, 'color' => '#8c8c8c']))
            ->filter(fn ($row) => $row['n'] > 0)->values();

        // Cities: the row's own city, or "not set" when the ride never got one.
        $byCity = DB::table('rides')->whereBetween('created_at', [$from, $to])
            ->groupBy('city')
            ->selectRaw("city as k, count(*) as n")
            ->selectRaw("sum(case when status = 'completed' then 1 else 0 end) as done")
            ->selectRaw("sum(case when status = 'completed' then coalesce(fare_egp, 0) + coalesce(tip_egp, 0) else 0 end) as s")
            ->get()
            ->mapWithKeys(fn ($r) => [(trim((string) $r->k) === '' ? __('غير محدد') : trim((string) $r->k)) => ['n' => (int) $r->n, 'done' => (int) $r->done, 'sum' => (float) $r->s]])
            ->sortByDesc('n');

        $shortName = function ($name, $city) {
            if (preg_match('/^\s*(ال)?(موقف|محطة)/u', (string) $name)) {
                return \App\Support\Cities::label($city) ?: $name;
            }

            return $name;
        };

        // The station desk writes seat_bookings: one row per seat. intercity_bookings is the
        // retired table and stays empty, so the report reads the rows the desk actually writes.
        $bookingBuckets = DB::table('seat_bookings as b')
            ->join('trips as t', 't.id', '=', 'b.trip_id')
            ->join('intercity_routes as r', 'r.id', '=', 't.route_id')
            ->leftJoin('stations as fs', 'fs.id', '=', 'r.from_station_id')
            ->leftJoin('stations as ts', 'ts.id', '=', 'r.to_station_id')
            ->whereBetween('b.created_at', [$from, $to])
            ->groupBy('bucket', 'b.status', 'r.line_type', 'fs.name_ar', 'fs.city', 'ts.name_ar', 'ts.city')
            ->selectRaw($hourExpr('b.created_at').' as bucket')
            ->selectRaw('b.status as status, r.line_type as line_type')
            ->selectRaw('fs.name_ar as from_ar, fs.city as from_city, ts.name_ar as to_ar, ts.city as to_city')
            ->selectRaw('count(*) as n')
            ->selectRaw('sum(coalesce(b.seat_price_egp, 0) + coalesce(b.fee_egp, 0) - coalesce(b.discount_egp, 0)) as value')
            ->get();

        $bookingLabel = fn ($k) => [
            'held' => __('محجوز'), 'confirmed' => __('مؤكد'), 'boarded' => __('ركب'),
            'cancelled' => __('ملغي'), 'expired' => __('انتهى'),
        ][$k] ?? ($k ?: __('غير محدد'));

        $bookingsTotal = 0;
        $seatsTotal = 0;
        $bookingRevenue = 0.0;
        $bookingStatus = [];
        $lines = [];
        foreach ($bookingBuckets as $row) {
            $n = (int) $row->n;
            $bookingsTotal += $n;
            $label = $bookingLabel($row->status);
            $bookingStatus[$label] = ($bookingStatus[$label] ?? 0) + $n;
            $add($dayKey($row->bucket), ['bookings' => $n]);

            $line = ($row->from_ar ? $shortName($row->from_ar, $row->from_city) : '—')
                .' ← '.($row->to_ar ? $shortName($row->to_ar, $row->to_city) : '—');
            $lines[$line] ??= ['n' => 0, 'seats' => 0, 'sum' => 0.0];
            $lines[$line]['n'] += $n;

            if ($live($row)) {
                $seatsTotal += $n;
                $bookingRevenue += (float) $row->value;
                $lines[$line]['seats'] += $n;
                $lines[$line]['sum'] += (float) $row->value;
                $add($dayKey($row->bucket), ['seats' => $n, 'seatValue' => (float) $row->value]);
            }
        }
        $bookingStatus = collect($bookingStatus)->sortByDesc(fn ($n) => $n);
        $byLine = collect($lines)->sortByDesc('n')->take(8);

        $methodName = fn ($m) => [
            'wallet' => __('المحفظة'), 'card' => __('بطاقة'), 'cash' => __('كاش'),
            'vodafone_cash' => __('فودافون كاش'), 'instapay' => __('إنستاباي'),
        ][$m] ?? ($m ?: __('غير محدد'));

        $payBuckets = DB::table('payment_transactions')
            ->whereBetween('created_at', [$from, $to])
            ->groupBy('bucket', 'status', 'method')
            ->selectRaw($hourExpr('created_at').' as bucket')
            ->selectRaw('status, method, count(*) as n, sum(coalesce(amount_egp, 0)) as total')
            ->get();

        $collected = 0.0;
        $refunded = 0.0;
        $methods = [];
        $payStatuses = [];
        foreach ($payBuckets as $row) {
            $sum = (float) $row->total;
            $n = (int) $row->n;
            if ($row->status === 'paid') {
                $collected += $sum;
                $add($dayKey($row->bucket), ['collected' => $sum]);
                $m = $methodName($row->method);
                $methods[$m] ??= ['n' => 0, 'sum' => 0.0];
                $methods[$m]['n'] += $n;
                $methods[$m]['sum'] += $sum;
            }
            if (in_array($row->status, ['refunded', 'cancelled'], true)) {
                $refunded += $sum;
            }
            $st = $row->status ?: __('غير محدد');
            $payStatuses[$st] ??= ['n' => 0, 'sum' => 0.0];
            $payStatuses[$st]['n'] += $n;
            $payStatuses[$st]['sum'] += $sum;
        }
        $payByMethod = collect($methods)->sortByDesc('sum');
        $payByStatus = collect($payStatuses);

        return view('pages.reports', [
            'from' => $from, 'to' => $to,
            'total' => $total, 'completed' => $completedCount, 'cancelled' => $cancelledCount,
            'revenue' => $revenue, 'tips' => $tips,
            'byType' => $byType,
            'reasons' => $reasons,
            'top' => $top,
            'series' => $series,
            'statusChart' => $statusChart,
            'byCity' => $byCity,
            'byLine' => $byLine,
            'bookingStatus' => $bookingStatus,
            'bookingsTotal' => $bookingsTotal,
            'seatsTotal' => $seatsTotal,
            'bookingRevenue' => $bookingRevenue,
            'payByMethod' => $payByMethod,
            'payByStatus' => $payByStatus,
            'collected' => $collected,
            'refunded' => $refunded,
        ]);
    }
}
