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
            $tickets = SupportTicket::with('user')->when($status !== 'all', fn ($q) => $q->where('status', $status))->latest()->paginate(15)->withQueryString();

            return view('pages.support-admin', ['tickets' => $tickets, 'status' => $status, 'openCount' => SupportTicket::where('status', 'open')->count()]);
        }

        return view('pages.support', [
            'tickets' => SupportTicket::where('user_id', $user->id)->latest()->take(30)->get(),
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
        ]);
        if (! empty($data['ride_id'])) {
            $mine = Ride::whereKey($data['ride_id'])->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('driver_id', $user->id))->exists();
            abort_unless($mine, 403);
        }
        abort_if(SupportTicket::where('user_id', $user->id)->where('status', 'open')->count() >= 5, 429, 'عندك 5 بلاغات مفتوحة، استنى الرد عليها الأول.');
        SupportTicket::create($data + ['user_id' => $user->id]);

        return redirect()->route('support.index')->with('success', 'وصلنا بلاغك، هنرد عليك هنا وفي الإشعارات.');
    }

    public function supportReply(Request $request, SupportTicket $ticket)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate(['admin_reply' => ['required', 'string', 'max:2000'], 'status' => ['required', 'in:open,resolved']]);
        $ticket->update($data + ['replied_at' => now()]);
        $ticket->user?->notify(new RideEvent('support', 'رد على بلاغك', 'رد الدعم على بلاغك: '.$ticket->subject, $ticket->ride_id));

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
            $d = now()->subDays($i)->startOfDay();

            return ['label' => $d->format('m/d'), 'total' => $sum($done()->whereBetween('completed_at', [$d, $d->copy()->endOfDay()])), 'trips' => $done()->whereBetween('completed_at', [$d, $d->copy()->endOfDay()])->count()];
        });
        $rated = $done()->whereNotNull('driver_rating');

        return view('pages.earnings', [
            'today' => $sum($done()->whereDate('completed_at', today())),
            'week' => $sum($done()->where('completed_at', '>=', now()->subDays(7))),
            'month' => $sum($done()->where('completed_at', '>=', now()->subDays(30))),
            'all' => $sum($done()),
            'trips' => $done()->count(),
            'tips' => (float) $done()->sum('tip_egp'),
            'rating' => $rated->count() ? round((float) $rated->avg('driver_rating'), 2) : null,
            'ratingCount' => $rated->count(),
            'days' => $days,
            'zones' => $this->demandZones(),
        ]);
    }

    public function demand(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'driver', 403);

        return response()->json(['zones' => $this->demandZones()]);
    }

    /** Busy pickup areas in the last 3 hours (0.01 degree cells, about 1 km), strongest first. */
    private function demandZones(): array
    {
        return Ride::where('created_at', '>=', now()->subHours(3))->whereNotNull('pickup_lat')
            ->get(['pickup_lat', 'pickup_lng', 'pickup_point', 'status'])
            ->groupBy(fn ($r) => round((float) $r->pickup_lat, 2).','.round((float) $r->pickup_lng, 2))
            ->map(fn ($g, $k) => ['lat' => (float) explode(',', $k)[0], 'lng' => (float) explode(',', $k)[1], 'count' => $g->count(), 'name' => (string) $g->first()->pickup_point])
            ->sortByDesc('count')->take(5)->values()->all();
    }

    /* ---------------------------------------------------------- admin reports */

    public function reports(Request $request): View|StreamedResponse|\Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date'], 'format' => ['nullable', 'in:csv,xlsx']]);
        $from = \Illuminate\Support\Carbon::parse($data['from'] ?? now()->subDays(29))->startOfDay();
        $to = \Illuminate\Support\Carbon::parse($data['to'] ?? now())->endOfDay();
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
                    fputcsv($out, array_map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d H:i') : (preg_match('/^[=+\-@]/', (string) $v) ? "'".$v : $v), $line($r)));
                }
                fclose($out);
            }, 'waygo-rides-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $all = (clone $rides)->get();
        $completed = $all->where('status', 'completed');

        $series = $all->groupBy(fn ($r) => $r->created_at->format('Y-m-d'))->map(fn ($g) => ['rides' => $g->count(), 'revenue' => (float) $g->where('status', 'completed')->sum('fare_egp')])->sortKeys();

        return view('pages.reports', [
            'from' => $from, 'to' => $to, 'series' => $series,
            'total' => $all->count(), 'completed' => $completed->count(), 'cancelled' => $all->where('status', 'cancelled')->count(),
            'revenue' => (float) $completed->sum('fare_egp'), 'tips' => (float) $completed->sum('tip_egp'),
            'byType' => $completed->groupBy('ride_type')->map(fn ($g) => ['n' => $g->count(), 'sum' => (float) $g->sum('fare_egp')]),
            'reasons' => $all->where('status', 'cancelled')->whereNotNull('cancel_reason')->groupBy('cancel_reason')->map->count(),
            'top' => $completed->groupBy('driver_id')->map(fn ($g) => ['name' => $g->first()->driver?->name ?? '—', 'n' => $g->count(), 'sum' => (float) $g->sum('fare_egp')])->sortByDesc('n')->take(5)->values(),
        ]);
    }
}
