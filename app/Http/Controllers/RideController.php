<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use App\Models\Ride;
use App\Models\User;
use App\Models\Zone;
use App\Notifications\RideEvent;
use App\Services\FareService;
use App\Services\RoutingService;
use App\Support\Cities;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RideController extends Controller
{
    public function __construct(
        private FareService $fares,
        private RoutingService $router,
    ) {
    }

    /* ------------------------------------------------------------------ *
     |  Dashboards
     * ------------------------------------------------------------------ */

    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->role === 'admin') {
            return $this->adminDashboard($request);
        }

        if ($user->role === 'driver') {
            return $this->driverDashboard($user);
        }

        $rides = Ride::with('driver')->where('user_id', $user->id)->latest()->paginate(10);
        $activeRide = Ride::with('driver')->where('user_id', $user->id)->whereIn('status', ['pending', 'accepted'])->latest()->first();

        return view('passenger.dashboard', [
            'rides' => $rides,
            'activeRide' => $activeRide,
            'pricing' => PlatformSetting::current(),
            'zones' => Zone::active()->get(),
        ]);
    }

    private function adminDashboard(Request $request): View
    {
        $filters = $this->rideFilters($request);

        $rides = Ride::with(['user', 'driver'])
            ->filter($filters)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $drivers = User::where('role', 'driver')
            ->withCount('drivenRides')
            ->withSum('drivenRides as total_driver_earnings', 'driver_earnings_egp')
            ->latest()
            ->limit(200)
            ->get();

        $passengers = User::where('role', 'passenger')->withCount('rides')->latest()->limit(200)->get();

        return view('admin.dashboard', [
            'rides' => $rides,
            'filters' => $filters,
            'drivers' => $drivers,
            'passengers' => $passengers,
            'settings' => PlatformSetting::current(),
            'zones' => Zone::active()->get(),
            'stats' => $this->opsStats(),
            'statusCounts' => Ride::select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    private function driverDashboard(User $user): View
    {
        $approved = $user->verification_status === 'approved';
        $settings = PlatformSetting::current();

        return view('driver.dashboard', [
            'verificationStatus' => $user->verification_status,
            'verificationPending' => ! $approved,
            'availableRides' => $approved ? $this->availableRidesFor($user, $settings) : collect(),
            'myRides' => $approved
                ? Ride::with('user')->where('driver_id', $user->id)->whereIn('status', ['completed', 'cancelled'])->latest()->paginate(10)
                : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10),
            'driverEarnings' => Ride::where('driver_id', $user->id)->where('status', 'completed')->sum('driver_earnings_egp'),
            'driverTrips' => Ride::where('driver_id', $user->id)->where('status', 'completed')->count(),
            'todayEarnings' => Ride::where('driver_id', $user->id)->where('status', 'completed')->whereDate('completed_at', today())->sum('driver_earnings_egp'),
            'activeRide' => Ride::with('user')->where('driver_id', $user->id)->where('status', 'accepted')->latest()->first(),
            'commission' => (float) $settings->commission_rate,
            'zone' => Zone::where('slug', Cities::zoneSlug($user->city))->first(),
        ]);
    }

    private function rideFilters(Request $request): array
    {
        $pick = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : null;

        return [
            'status' => in_array($pick('status'), Ride::STATUSES, true) ? $pick('status') : null,
            'city' => in_array($pick('city'), Cities::keys(), true) ? $pick('city') : null,
            'q' => $pick('q') !== null ? mb_substr($pick('q'), 0, 80) : null,
        ];
    }

    private function opsStats(): array
    {
        $completed = Ride::where('status', 'completed')->where('is_demo', false);

        return [
            'passengers' => User::where('role', 'passenger')->where('is_demo', false)->count(),
            'captains' => User::where('role', 'driver')->where('is_demo', false)->count(),
            'online' => User::liveDrivers()->where('is_demo', false)->count(),
            'approved' => User::where('role', 'driver')->where('is_demo', false)->where('verification_status', 'approved')->count(),
            'pending_verification' => User::where('role', 'driver')->where('is_demo', false)->where('verification_status', 'pending')->count(),
            'pending_rides' => Ride::where('status', 'pending')->where('is_demo', false)->count(),
            'active_rides' => Ride::whereIn('status', ['pending', 'accepted'])->where('is_demo', false)->count(),
            'accepted_rides' => Ride::where('status', 'accepted')->where('is_demo', false)->count(),
            'completed_rides' => (clone $completed)->count(),
            'completed_today' => (clone $completed)->whereDate('completed_at', today())->count(),
            'cancelled_rides' => Ride::where('status', 'cancelled')->where('is_demo', false)->count(),
            'gross' => (float) (clone $completed)->sum('fare_egp'),
            'platform_revenue' => (float) (clone $completed)->sum('platform_fee_egp'),
            'driver_payouts' => (float) (clone $completed)->sum('driver_earnings_egp'),
            'demo_rides' => Ride::where('is_demo', true)->count(),
            'demo_captains' => User::where('role', 'driver')->where('is_demo', true)->count(),
        ];
    }

    private function availableRidesFor(User $user, ?PlatformSetting $settings = null): Collection
    {
        $settings ??= PlatformSetting::current();
        $share = 1 - ((float) $settings->commission_rate / 100);

        return Ride::with('user')
            ->where('city', $user->city)
            ->where('status', 'pending')
            ->where('is_demo', (bool) $user->is_demo)
            ->whereNull('driver_id')
            ->latest()
            ->limit(30)
            ->get()
            ->map(function (Ride $ride) use ($user, $share) {
                $ride->pickup_distance_km = ($user->current_lat !== null && $user->current_lng !== null && $ride->pickup_lat !== null && $ride->pickup_lng !== null)
                    ? round(RoutingService::haversineMeters((float) $user->current_lat, (float) $user->current_lng, (float) $ride->pickup_lat, (float) $ride->pickup_lng) / 1000 * FareService::FALLBACK_FACTOR, 2)
                    : null;
                $ride->expected_earnings = round((float) $ride->fare_egp * $share, 2);

                return $ride;
            })
            ->sortBy(fn (Ride $ride) => $ride->pickup_distance_km ?? 999999)
            ->values();
    }

    /* ------------------------------------------------------------------ *
     |  Passenger: quote + request
     * ------------------------------------------------------------------ */

    public function routeEstimate(Request $request): JsonResponse
    {
        abort_unless(in_array($request->user()->role, ['admin', 'passenger', 'driver'], true), 403);

        $data = $request->validate([
            'pickup_lat' => ['required', 'numeric', 'between:-90,90'],
            'pickup_lng' => ['required', 'numeric', 'between:-180,180'],
            'dropoff_lat' => ['required', 'numeric', 'between:-90,90'],
            'dropoff_lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $quote = $this->fares->quote(
            (float) $data['pickup_lat'], (float) $data['pickup_lng'],
            (float) $data['dropoff_lat'], (float) $data['dropoff_lng']
        );

        // 200 even when OSRM is down: the client still gets an honest approximate quote
        // (ok=false, geometry=null) and must NOT draw a road line.
        return response()->json([
            'ok' => $quote['road'],
            'provider' => $quote['provider'],
            'distance_km' => $quote['distance_km'],
            'duration_min' => $quote['duration_min'],
            'fare_egp' => $quote['fare_egp'],
            'geometry' => $quote['geometry'],
            'message' => $quote['message'],
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'passenger', 403);
        abort_if(Ride::where('user_id', $user->id)->whereIn('status', ['pending', 'accepted'])->exists(), 409, 'لديك رحلة نشطة بالفعل. انتظر انتهاءها أو ألغِ الطلب الحالي.');

        $validated = $request->validate([
            'city' => ['required', Cities::rule()],
            'pickup_point' => ['required', 'string', 'max:255'],
            'dropoff_point' => ['required', 'string', 'max:255'],
            'pickup_lat' => ['required', 'numeric', 'between:-90,90'],
            'pickup_lng' => ['required', 'numeric', 'between:-180,180'],
            'dropoff_lat' => ['required', 'numeric', 'between:-90,90'],
            'dropoff_lng' => ['required', 'numeric', 'between:-180,180'],
            'payment_method' => ['nullable', 'in:cash'],
        ]);

        if ($user->city && $user->city !== $validated['city']) {
            throw ValidationException::withMessages(['city' => 'يمكنك طلب رحلة داخل مركزك المسجل فقط.']);
        }

        $this->assertInsideZone($validated['city'], (float) $validated['pickup_lat'], (float) $validated['pickup_lng'], 'pickup_lat', 'نقطة الانطلاق');
        $this->assertInsideZone($validated['city'], (float) $validated['dropoff_lat'], (float) $validated['dropoff_lng'], 'dropoff_lat', 'الوجهة');

        $quote = $this->fares->quote(
            (float) $validated['pickup_lat'], (float) $validated['pickup_lng'],
            (float) $validated['dropoff_lat'], (float) $validated['dropoff_lng']
        );

        $ride = Ride::create([
            'user_id' => $user->id,
            'city' => $validated['city'],
            'pickup_point' => $validated['pickup_point'],
            'dropoff_point' => $validated['dropoff_point'],
            'pickup_lat' => $validated['pickup_lat'],
            'pickup_lng' => $validated['pickup_lng'],
            'dropoff_lat' => $validated['dropoff_lat'],
            'dropoff_lng' => $validated['dropoff_lng'],
            'distance_km' => $quote['distance_km'],
            'fare_egp' => $quote['fare_egp'],
            'route_provider' => $quote['provider'],
            'payment_method' => 'cash',
            'status' => 'pending',
        ]);

        // Let live captains in the same city know (capped to keep the write small).
        User::liveDrivers()->where('city', $ride->city)->limit(25)->get()->each(
            fn (User $d) => $d->notify(new RideEvent('new_request', 'طلب رحلة جديد', "من {$ride->pickup_point} · {$ride->fare_egp} ج.م", $ride->id))
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'تم إرسال طلب الرحلة، وجارٍ البحث عن كابتن متاح.',
                'ride' => [
                    'id' => $ride->id,
                    'distance_km' => $ride->distance_km,
                    'fare_egp' => $ride->fare_egp,
                    'status' => $ride->status,
                    'route_provider' => $ride->route_provider,
                ],
            ], 201);
        }

        return redirect()->route('dashboard')->with('success', 'تم إرسال طلب الرحلة بنجاح، وجارٍ البحث عن كابتن.');
    }

    private function assertInsideZone(string $city, float $lat, float $lng, string $field, string $label): void
    {
        $zone = Zone::where('slug', Cities::zoneSlug($city))->where('is_active', true)->first();
        if (! $zone) {
            if (in_array($city, ['Paris', 'Balat'], true)) {
                throw ValidationException::withMessages([$field => 'نطاق '.Cities::label($city).' غير موثّق جغرافيًا بعد، ولا تُقبل رحلات داخله حتى يُستورد حد إداري حقيقي.']);
            }

            return;
        }

        $inside = $lat <= (float) $zone->bbox_north && $lat >= (float) $zone->bbox_south
            && $lng <= (float) $zone->bbox_east && $lng >= (float) $zone->bbox_west;

        if (! $inside) {
            throw ValidationException::withMessages([$field => "{$label} خارج نطاق خدمة " . Cities::label($city) . '.']);
        }
    }

    /* ------------------------------------------------------------------ *
     |  Ride lifecycle
     * ------------------------------------------------------------------ */

    public function updateStatus(Request $request, Ride $ride)
    {
        $validated = $request->validate(['status' => ['required', 'in:accepted,completed,cancelled']]);
        $user = $request->user();
        $event = null;

        DB::transaction(function () use ($user, $ride, $validated, &$event) {
            $locked = Ride::whereKey($ride->id)->lockForUpdate()->firstOrFail();

            if ($user->role === 'admin') {
                abort_unless($validated['status'] === 'cancelled', 422, 'الإدارة تستطيع إلغاء الرحلة فقط؛ القبول والإنهاء من حساب الكابتن.');
                abort_if(in_array($locked->status, ['completed', 'cancelled'], true), 409, 'الرحلة منتهية بالفعل.');
                $locked->update(['status' => 'cancelled', 'cancelled_at' => now()]);
                $event = 'cancelled_by_admin';

                return;
            }

            if ($user->role === 'driver') {
                abort_unless($user->verification_status === 'approved' && $user->city === $locked->city, 403);

                if ($validated['status'] === 'accepted') {
                    abort_unless($user->isLive(), 403, 'فعّل حالة الاتصال ومشاركة موقعك الحالي أولاً.');
                    abort_unless($locked->status === 'pending' && $locked->driver_id === null, 409, 'تم إسناد الرحلة إلى كابتن آخر بالفعل.');
                    abort_if(Ride::where('driver_id', $user->id)->where('status', 'accepted')->exists(), 409, 'لديك رحلة نشطة بالفعل. أنهِ الرحلة الحالية أولاً.');
                    $locked->update(['status' => 'accepted', 'driver_id' => $user->id, 'accepted_at' => now()]);
                    $event = 'accepted';

                    return;
                }

                abort_unless($validated['status'] === 'completed' && $locked->status === 'accepted' && $locked->driver_id === $user->id, 403);
                $settings = PlatformSetting::current();
                $fare = (float) $locked->fare_egp;
                $commission = round($fare * ((float) $settings->commission_rate / 100), 2);
                $locked->update([
                    'status' => 'completed',
                    'commission_rate' => $settings->commission_rate,
                    'platform_fee_egp' => $commission,
                    'driver_earnings_egp' => round($fare - $commission, 2),
                    'completed_at' => now(),
                ]);
                $event = 'completed';

                return;
            }

            abort_unless($user->role === 'passenger' && $locked->user_id === $user->id, 403);
            abort_unless($validated['status'] === 'cancelled' && $locked->status === 'pending', 403, 'لا يمكن إلغاء الرحلة بعد قبول الكابتن لها.');
            $locked->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        });

        $ride->refresh()->load(['user', 'driver']);
        $this->notifyRide($ride, $event);

        return $this->lifecycleResponse($request, $ride, 'تم تحديث حالة الرحلة بنجاح.');
    }

    /** Driver milestones that don't change `status`: arrived at pickup / trip started. */
    public function updateStage(Request $request, Ride $ride)
    {
        $user = $request->user();
        $data = $request->validate(['action' => ['required', 'in:arrived,started']]);

        abort_unless($user->role === 'driver' && $ride->driver_id === $user->id, 403);
        abort_unless($ride->status === 'accepted', 409, 'لا يمكن تحديث مرحلة رحلة غير نشطة.');

        $event = null;
        if ($data['action'] === 'arrived' && $ride->arrived_at === null && $ride->started_at === null) {
            $ride->update(['arrived_at' => now()]);
            $event = 'arrived';
        } elseif ($data['action'] === 'started' && $ride->started_at === null) {
            $ride->update(['started_at' => now(), 'arrived_at' => $ride->arrived_at ?? now()]);
            $event = 'started';
        }

        $ride->refresh()->load(['user', 'driver']);
        $this->notifyRide($ride, $event);

        return $this->lifecycleResponse($request, $ride, $event === 'arrived' ? 'تم إخطار الراكب بوصولك.' : 'بدأت الرحلة.');
    }

    private function lifecycleResponse(Request $request, Ride $ride, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'ride' => $this->ridePayload($ride)]);
        }

        return back()->with('success', $message);
    }

    private function notifyRide(Ride $ride, ?string $event): void
    {
        if ($event === null) {
            return;
        }

        $passenger = $ride->user;
        $driverName = $ride->driver?->name ?? 'الكابتن';

        match ($event) {
            'accepted' => $passenger?->notify(new RideEvent('accepted', 'الكابتن قبل رحلتك', "{$driverName} في الطريق إليك.", $ride->id)),
            'arrived' => $passenger?->notify(new RideEvent('arrived', 'الكابتن وصل', "{$driverName} وصل نقطة الالتقاط.", $ride->id)),
            'started' => $passenger?->notify(new RideEvent('started', 'بدأت رحلتك', 'رحلة سعيدة! الوجهة: ' . $ride->dropoff_point, $ride->id)),
            'completed' => $passenger?->notify(new RideEvent('completed', 'اكتملت رحلتك', 'الأجرة ' . number_format((float) $ride->fare_egp, 2) . ' ج.م كاش. شاركنا تقييمك للكابتن.', $ride->id)),
            'cancelled_by_admin' => collect([$passenger, $ride->driver])->filter()->each(
                fn (User $u) => $u->notify(new RideEvent('cancelled', 'تم إلغاء الرحلة', "ألغت الإدارة الرحلة #WG-{$ride->id}.", $ride->id))
            ),
            default => null,
        };
    }

    private function ridePayload(Ride $ride): array
    {
        return [
            'id' => $ride->id,
            'status' => $ride->status,
            'stage' => $ride->stage,
            'stage_label' => $ride->stage_label,
            'fare_egp' => (float) $ride->fare_egp,
        ];
    }

    public function rate(Request $request, Ride $ride)
    {
        abort_unless($ride->status === 'completed', 422, 'يمكن تقييم الرحلات المكتملة فقط.');
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'comment' => ['nullable', 'string', 'max:500']]);
        $field = match ($request->user()->role) {
            'passenger' => $ride->user_id === $request->user()->id ? 'driver_rating' : abort(403),
            'driver' => $ride->driver_id === $request->user()->id ? 'rider_rating' : abort(403),
            default => abort(403),
        };
        abort_if($ride->{$field} !== null, 409, 'تم إرسال التقييم بالفعل.');
        $ride->update([$field => $data['rating'], 'rating_comment' => $data['comment'] ?? $ride->rating_comment]);

        return back()->with('success', 'شكراً لك، تم تسجيل تقييمك.');
    }

    /* ------------------------------------------------------------------ *
     |  Live data (JSON) — tracking, route leg, driver feed
     * ------------------------------------------------------------------ */

    public function tracking(Request $request, Ride $ride): JsonResponse
    {
        $this->authorizeParticipant($request->user(), $ride);
        $driver = $ride->driver;

        return response()->json([
            'status' => $ride->status,
            'stage' => $ride->stage,
            'stage_label' => $ride->stage_label,
            'fare_egp' => (float) $ride->fare_egp,
            'pickup' => $ride->pickup_lat !== null ? ['lat' => (float) $ride->pickup_lat, 'lng' => (float) $ride->pickup_lng] : null,
            'dropoff' => $ride->dropoff_lat !== null ? ['lat' => (float) $ride->dropoff_lat, 'lng' => (float) $ride->dropoff_lng] : null,
            'timeline' => [
                'created_at' => $ride->created_at?->toIso8601String(),
                'accepted_at' => $ride->accepted_at?->toIso8601String(),
                'arrived_at' => $ride->arrived_at?->toIso8601String(),
                'started_at' => $ride->started_at?->toIso8601String(),
                'completed_at' => $ride->completed_at?->toIso8601String(),
                'cancelled_at' => $ride->cancelled_at?->toIso8601String(),
            ],
            'driver' => $driver ? [
                'name' => $driver->name,
                'phone' => $driver->phone,
                'vehicle' => $driver->vehicle_details,
                'lat' => $driver->current_lat !== null ? (float) $driver->current_lat : null,
                'lng' => $driver->current_lng !== null ? (float) $driver->current_lng : null,
                'heading' => $driver->heading,
                'live' => $driver->isLive(),
                'updated_at' => $driver->location_updated_at?->toIso8601String(),
            ] : null,
        ]);
    }

    /**
     * The road leg that matters right now: driver→pickup before the trip starts,
     * driver→dropoff while it runs, pickup→dropoff otherwise. Geometry always comes
     * from OSRM; if OSRM is down, `geometry` is null and the client draws nothing.
     */
    public function routeLeg(Request $request, Ride $ride): JsonResponse
    {
        $this->authorizeParticipant($request->user(), $ride);

        if ($ride->pickup_lat === null || $ride->dropoff_lat === null) {
            return response()->json(['ok' => false, 'message' => 'إحداثيات الرحلة غير متوفرة.'], 422);
        }

        $driver = $ride->driver;
        $hasDriverFix = $driver && $driver->current_lat !== null && $driver->current_lng !== null;

        if ($ride->status === 'accepted' && $hasDriverFix && $ride->started_at === null) {
            $leg = 'to_pickup';
            $from = [(float) $driver->current_lat, (float) $driver->current_lng];
            $to = [(float) $ride->pickup_lat, (float) $ride->pickup_lng];
        } elseif ($ride->status === 'accepted' && $hasDriverFix) {
            $leg = 'to_dropoff';
            $from = [(float) $driver->current_lat, (float) $driver->current_lng];
            $to = [(float) $ride->dropoff_lat, (float) $ride->dropoff_lng];
        } else {
            $leg = 'trip';
            $from = [(float) $ride->pickup_lat, (float) $ride->pickup_lng];
            $to = [(float) $ride->dropoff_lat, (float) $ride->dropoff_lng];
        }

        $result = $this->router->route($from[0], $from[1], $to[0], $to[1]);

        return response()->json([
            'ok' => $result['ok'],
            'leg' => $leg,
            'distance_km' => round($result['distance_m'] / 1000, 2),
            'duration_min' => $result['duration_s'] !== null ? round($result['duration_s'] / 60, 1) : null,
            'geometry' => $result['geometry'],
            'message' => $result['message'] ?? null,
        ]);
    }

    private function authorizeParticipant(User $user, Ride $ride): void
    {
        abort_unless($user->role === 'admin' || $ride->user_id === $user->id || $ride->driver_id === $user->id, 403);
    }

    /** Polled by the captain dashboard: incoming requests + online state. */
    public function driverFeed(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'driver' && $user->verification_status === 'approved', 403);

        $requests = $this->availableRidesFor($user)->map(fn (Ride $r) => [
            'id' => $r->id,
            'passenger' => $r->user?->name,
            'pickup_point' => $r->pickup_point,
            'dropoff_point' => $r->dropoff_point,
            'pickup' => $r->pickup_lat !== null ? [(float) $r->pickup_lat, (float) $r->pickup_lng] : null,
            'dropoff' => $r->dropoff_lat !== null ? [(float) $r->dropoff_lat, (float) $r->dropoff_lng] : null,
            'distance_km' => (float) $r->distance_km,
            'fare_egp' => (float) $r->fare_egp,
            'earnings_egp' => $r->expected_earnings,
            'pickup_distance_km' => $r->pickup_distance_km,
            'created_at' => $r->created_at?->toIso8601String(),
            'age' => $r->created_at?->diffForHumans(),
        ])->values();

        return response()->json([
            'online' => (bool) $user->is_online,
            'live' => $user->isLive(),
            'requests' => $requests,
        ]);
    }

    public function updateDriverLocation(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'driver' && $request->user()->verification_status === 'approved', 403);
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'heading' => ['nullable', 'numeric', 'between:0,360'],
            'online' => ['sometimes', 'boolean'],
        ]);

        $update = [
            'current_lat' => $data['lat'],
            'current_lng' => $data['lng'],
            'location_updated_at' => now(),
            'is_online' => $data['online'] ?? true,
        ];
        if (isset($data['heading'])) {
            $update['heading'] = (int) round(fmod((float) $data['heading'], 360));
        }

        $request->user()->update($update);

        return response()->json(['ok' => true, 'online' => (bool) $update['is_online']]);
    }

    /** Go offline (or flag online) without needing a GPS fix. */
    public function setDriverOnline(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'driver' && $user->verification_status === 'approved', 403);
        $data = $request->validate(['online' => ['required', 'boolean']]);

        if ($data['online'] && ! $user->avatar_path) {
            return response()->json(['ok' => false, 'message' => 'ارفع صورة شخصية من صفحة الحساب قبل استقبال الطلبات.'], 422);
        }

        if (! $data['online']) {
            abort_if(Ride::where('driver_id', $user->id)->where('status', 'accepted')->exists(), 409, 'لديك رحلة نشطة. أنهِها قبل إيقاف استقبال الطلبات.');
        }

        $user->update(['is_online' => (bool) $data['online']]);

        return response()->json(['ok' => true, 'online' => (bool) $user->is_online]);
    }

    /* ------------------------------------------------------------------ *
     |  Admin
     * ------------------------------------------------------------------ */

    private function fleetPayload(): Collection
    {
        $busy = Ride::where('status', 'accepted')->whereNotNull('driver_id')->pluck('driver_id')->flip();

        return User::where('role', 'driver')
            ->where('verification_status', 'approved')
            ->whereNotNull('current_lat')->whereNotNull('current_lng')
            ->where('location_updated_at', '>=', now()->subMinutes(30)) // offline captains stay visible, greyed
            ->get(['id', 'name', 'current_lat', 'current_lng', 'heading', 'city', 'is_online', 'location_updated_at', 'vehicle_details'])
            ->map(fn (User $d) => [
                'id' => $d->id,
                'name' => $d->name,
                'lat' => (float) $d->current_lat,
                'lng' => (float) $d->current_lng,
                'heading' => $d->heading,
                'city' => $d->city,
                'zone' => Cities::zoneSlug($d->city),
                'online' => $d->isLive(),
                'busy' => $busy->has($d->id),
                'vehicle' => $d->vehicle_details,
                'updated_at' => $d->location_updated_at?->toIso8601String(),
            ])->values();
    }

    public function fleetLocations(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403);

        return response()->json($this->fleetPayload());
    }

    /** One call for the live admin map: KPIs + fleet + latest incoming requests. */
    public function opsSnapshot(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403);

        return response()->json([
            'stats' => $this->opsStats(),
            'fleet' => $this->fleetPayload(),
            'incoming' => Ride::with('user:id,name')->where('status', 'pending')->latest()->limit(6)->get()
                ->map(fn (Ride $r) => [
                    'id' => $r->id,
                    'city' => $r->city_label,
                    'passenger' => $r->user?->name,
                    'pickup_point' => $r->pickup_point,
                    'fare_egp' => (float) $r->fare_egp,
                    'age' => $r->created_at?->diffForHumans(),
                ])->values(),
            'generated_at' => now()->toIso8601String(),
        ]);
    }

    public function updatePricing(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate([
            'base_fare_egp' => ['required', 'numeric', 'min:0', 'max:500'],
            'per_km_egp' => ['required', 'numeric', 'min:1', 'max:200'],
            'minimum_fare_egp' => ['required', 'numeric', 'min:1', 'max:1000'],
            'commission_rate' => ['required', 'numeric', 'min:1', 'max:30'],
        ]);
        PlatformSetting::current()->update($data);

        return back()->with('success', 'تم تحديث التسعير ونسبة المنصة. ستُطبق القيم الجديدة على الطلبات القادمة.');
    }

    public function approveDriver(int $id)
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        $driver = User::where('role', 'driver')->findOrFail($id);

        $missing = [];
        if (! $driver->date_of_birth) {
            $missing[] = 'تاريخ الميلاد';
        } elseif ($driver->date_of_birth->age < 18) {
            $missing[] = 'السن الأدنى (18 سنة)';
        }
        if (! $driver->id_front_path) {
            $missing[] = 'صورة البطاقة الأمامية';
        }
        if (! $driver->id_back_path) {
            $missing[] = 'صورة البطاقة الخلفية';
        }
        if (! $driver->license_document_path) {
            $missing[] = 'رخصة القيادة';
        }
        if (! $driver->avatar_path) {
            $missing[] = 'صورة شخصية للكابتن';
        }

        if (! empty($missing)) {
            return back()->withErrors(['approval' => 'لا يمكن اعتماد الكابتن. البيانات المفقودة: ' . implode('، ', $missing) . '. يرجى مطالبة الكابتن بتحميل المستندات من صفحة الحساب.']);
        }

        $driver->update(['verification_status' => 'approved']);
        $driver->notify(new RideEvent('driver_approved', 'تم اعتماد حسابك', 'يمكنك الآن بدء استقبال الطلبات من لوحة الكابتن.'));

        return back()->with('success', 'تم اعتماد حساب الكابتن بنجاح.');
    }

    public function rejectDriver(int $id)
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        $driver = User::where('role', 'driver')->findOrFail($id);
        $driver->update(['verification_status' => 'rejected', 'is_online' => false]);
        $driver->notify(new RideEvent('driver_rejected', 'تعذر اعتماد حسابك', 'راجع بياناتك ومستنداتك من صفحة الحساب ثم تواصل مع الإدارة.'));

        return back()->with('success', 'تم رفض طلب الكابتن.');
    }

    public function driverDocument(User $driver, string $side)
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        abort_unless($driver->role === 'driver', 404);
        $column = match ($side) {'front' => 'id_front_path', 'back' => 'id_back_path', 'license' => 'license_document_path', default => abort(404)};
        $path = $driver->{$column};
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        // Inline so the admin can review the image in a tab; never publicly reachable.
        return Storage::disk('local')->response($path);
    }

    public function zones(Request $request): JsonResponse
    {
        abort_unless(in_array($request->user()?->role, ['admin', 'passenger', 'driver'], true), 403);

        $zones = Zone::active()->get()->map(fn (Zone $z) => [
            'id' => $z->id,
            'slug' => $z->slug,
            'name_ar' => $z->name_ar,
            'name_en' => $z->name_en,
            'center' => [(float) $z->center_lat, (float) $z->center_lng],
            'zoom' => $z->default_zoom,
            'bounds' => [
                [(float) $z->bbox_south, (float) $z->bbox_west],
                [(float) $z->bbox_north, (float) $z->bbox_east],
            ],
            'geojson' => $z->geojson,
            'description' => $z->description,
        ]);

        return response()->json(['zones' => $zones]);
    }

    /* ------------------------------------------------------------------ *
     |  Wallet
     * ------------------------------------------------------------------ */

    public function wallet(Request $request): View
    {
        $user = $request->user();

        if ($user->role === 'passenger') {
            $completed = $user->rides()->where('status', 'completed');

            return view('pages.wallet', [
                'mode' => 'passenger',
                'gross' => (clone $completed)->sum('fare_egp'),
                'commission' => null,
                'net' => null,
                'trips' => (clone $completed)->latest('completed_at')->take(20)->get(),
            ]);
        }

        if ($user->role === 'driver') {
            $completed = $user->drivenRides()->where('status', 'completed');

            return view('pages.wallet', [
                'mode' => 'driver',
                'gross' => (clone $completed)->sum('fare_egp'),
                'commission' => (clone $completed)->sum('platform_fee_egp'),
                'net' => (clone $completed)->sum('driver_earnings_egp'),
                'trips' => (clone $completed)->latest('completed_at')->take(20)->get(),
            ]);
        }

        abort(403);
    }
}
