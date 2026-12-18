<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use App\Models\PromoCode;
use App\Models\Ride;
use App\Models\User;
use App\Models\Zone;
use App\Notifications\RideEvent;
use App\Services\DemoWorld;
use App\Services\FareService;
use App\Services\Payments\PaymentService;
use App\Services\RoutingService;
use App\Support\Cities;
use App\Support\RideTrack;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RideController extends Controller
{
    /** Wires the services the ride pages use. */
    public function __construct(
        private FareService $fares,
        private RoutingService $router,
        private PaymentService $payments,
    ) {
    }

    /* ------------------------------------------------------------------ *
     |  Dashboards
     * ------------------------------------------------------------------ */

    public function index(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        $user = $request->user();

        if ($user->isStationCaptain()) {
            return redirect()->route('captain.trips');
        }

        if ($user->role === 'admin') {
            return $this->adminDashboard($request);
        }

        if ($user->role === 'driver') {
            return $this->driverDashboard($user);
        }

        // Demo rides belong to demo accounts only: a real rider never sees one in his list.
        $mine = fn () => Ride::with('driver')->where('user_id', $user->id)->where('is_demo', (bool) $user->is_demo);
        $rides = $mine()->latest()->paginate(10);
        $activeRide = $mine()->whereIn('status', ['pending', 'accepted'])->latest()->first();

        /* A rider with a ride in flight belongs on the tracking screen, not on the booking form:
           the booking map has nothing to say until this ride ends. */
        if ($activeRide) {
            return redirect()->route('rides.live', $activeRide);
        }

        // "Go there" from the Discover cards carries the destination through login:
        // /rides?dest=lat,lng,name is prefilled on the booking map instead of being dropped.
        $prefillDest = null;
        $dest = (string) $request->query('dest', '');
        if ($dest !== '') {
            $parts = explode(',', $dest);
            if (count($parts) >= 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
                $prefillDest = [
                    'lat' => (float) $parts[0],
                    'lng' => (float) $parts[1],
                    'name' => trim(implode(',', array_slice($parts, 2))) ?: null,
                ];
            }
        }

        // The assistant hands a place over with the tier he picked in the conversation, so the
        // booking screen opens on the same car he was quoted for.
        $type = (string) $request->query('type', '');
        $prefillType = array_key_exists($type, (array) config('waygo.ride_types', [])) ? $type : null;

        /* A ride that just ended in a cancellation left money questions behind: what the fee was,
           what came back and where. The notice lives with the ride list, for a day, and only until
           the rider has closed it: a receipt he already read must not sit on the booking screen. */
        $seenNoticeAt = $user->cancellation_notice_seen_at;
        $lastCancelled = $mine()->where('status', 'cancelled')
            ->where('cancelled_at', '>=', now()->subDay())
            ->when($seenNoticeAt, fn ($q) => $q->where('cancelled_at', '>', $seenNoticeAt))
            ->latest('cancelled_at')
            ->first();

        return view('passenger.dashboard', [
            'rides' => $rides,
            'activeRide' => $activeRide,
            'lastCancelled' => $lastCancelled,
            'pricing' => PlatformSetting::current(),
            'zones' => Zone::active()->get(),
            'prefillDest' => $prefillDest,
            'prefillType' => $prefillType,
        ]);
    }

    /** The admin dashboard. */
    private function adminDashboard(Request $request): View
    {
        $filters = $this->rideFilters($request);

        $demoOn = $this->demoOn();

        $rides = Ride::with(['user', 'driver'])
            ->when(! $demoOn, fn ($q) => $q->where('is_demo', false))
            ->filter($filters)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $drivers = User::where('role', 'driver')
            ->when(! $demoOn, fn ($q) => $q->where('is_demo', false))
            ->withCount('drivenRides')
            ->withAvg('drivenRides as rating_avg', 'driver_rating')
            ->withCount(['drivenRides as rating_count' => fn ($q) => $q->whereNotNull('driver_rating')])
            ->withSum('drivenRides as total_driver_earnings', 'driver_earnings_egp')
            ->latest()
            ->limit(200)
            ->get();

        $passengers = User::where('role', 'passenger')
            ->when(! $demoOn, fn ($q) => $q->where('is_demo', false))
            ->withCount('rides')->latest()->limit(200)->get();

        return view('admin.dashboard', [
            'rides' => $rides,
            'filters' => $filters,
            'drivers' => $drivers,
            'passengers' => $passengers,
            'settings' => PlatformSetting::current(),
            'promos' => PromoCode::latest()->get(),
            'zones' => Zone::active()->get(),
            'stats' => $this->opsStats(),
            'intercity' => $this->intercityStats(),
            'demoMode' => $demoOn,
            'statusCounts' => Ride::select('status', DB::raw('count(*) as total'))
                ->when(! $demoOn, fn ($q) => $q->where('is_demo', false))
                ->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    /** The numbers page behind the dashboard block: same query, more room. */
    public function intercityNumbers(\App\Services\IntercityStats $stats): View
    {
        return view('admin.intercity-numbers', [
            'ic' => $stats->summary(0),
            'settings' => PlatformSetting::current(),
        ]);
    }

    /** The intercity figures the admin dashboard shows. */
    private function intercityStats(): array
    {
        return app(\App\Services\IntercityStats::class)->summary(8);
    }

    /** The city captain's dashboard. */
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
            'todayEarnings' => Ride::where('driver_id', $user->id)->where('status', 'completed')->whereBetween('completed_at', \App\Support\Dates::todayRange())->sum('driver_earnings_egp'),
            /* What he owes the office at the end of the day: the commission on today's rides, and the
               cash he collected that he has to hand over. He settles both in one visit. */
            'todayCommission' => round((float) Ride::where('driver_id', $user->id)->where('status', 'completed')
                ->whereBetween('completed_at', \App\Support\Dates::todayRange())->sum('fare_egp') * ((float) $settings->commission_rate / 100), 2),
            'todayCash' => (float) Ride::where('driver_id', $user->id)->where('status', 'completed')
                ->where('payment_method', 'cash')
                ->whereBetween('completed_at', \App\Support\Dates::todayRange())->sum('fare_egp'),
            /* What he still has to hand over: everything completed since his last handover, not
               since midnight, so a shift that runs past midnight is not lost or counted twice. */
            'settleOpen' => $this->openSettlement($user),
            'activeRide' => Ride::with('user')->where('driver_id', $user->id)->where('status', 'accepted')->latest()->first(),
            'commission' => (float) $settings->commission_rate,
            'zone' => Zone::where('slug', Cities::zoneSlug($user->city))->first(),
        ]);
    }

    /** The rides a captain has not handed over yet, with the cash and the commission on them. */
    private function openSettlement(User $user): array
    {
        $last = \App\Models\DriverSettlement::where('user_id', $user->id)->latest('id')->first();
        $from = $last?->to_at ?? \App\Support\Dates::todayRange()[0];
        $settings = PlatformSetting::current();

        $rides = Ride::where('driver_id', $user->id)->where('status', 'completed')
            ->where('completed_at', '>=', $from)
            ->get(['fare_egp', 'payment_method', 'commission_rate', 'platform_fee_egp', 'completed_at']);

        $cash = (float) $rides->where('payment_method', 'cash')->sum('fare_egp');
        $commission = (float) $rides->sum(fn (Ride $r) => $r->platform_fee_egp !== null
            ? (float) $r->platform_fee_egp
            : round((float) $r->fare_egp * ((float) ($r->commission_rate ?? $settings->commission_rate) / 100), 2));

        return [
            'rides' => $rides->count(),
            'cash' => round($cash, 2),
            'commission' => round($commission, 2),
            /* He collected the cash himself, so what he hands over is the cash minus what the
               platform keeps, and what the wallet already paid him is not in his hand at all. */
            'net' => round($cash - $commission, 2),
            'from' => $from,
            'last' => $last,
        ];
    }

    /**
     * The office takes the handover: the captain walks in with the cash, the admin presses this, and
     * the commission comes out of the captain's wallet on the spot. His wallet may go negative, which
     * is the debt he still owes, and he keeps working until he clears it.
     */
    public function settleDriver(Request $request, int $id)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $driver = User::where('role', 'driver')->findOrFail($id);

        $open = $this->openSettlement($driver);
        abort_if($open['rides'] === 0, 409, 'مفيش رحلات مكتملة محتاجة تسليم للكابتن ده.');

        DB::transaction(function () use ($driver, $open) {
            $locked = User::whereKey($driver->id)->lockForUpdate()->firstOrFail();
            $locked->forceFill([
                'wallet_balance_egp' => round((float) $locked->wallet_balance_egp - (float) $open['commission'], 2),
            ])->save();

            \App\Models\DriverSettlement::create([
                'user_id' => $locked->id,
                'rides_count' => $open['rides'],
                'cash_egp' => $open['cash'],
                'commission_egp' => $open['commission'],
                'net_egp' => $open['net'],
                'from_at' => $open['from'],
                'to_at' => now(),
            ]);
        });

        $money = fn (float $v) => \App\Support\Digits::ar(number_format($v, 2));
        $trips = \App\Support\Arabic::count((int) $open['rides'], 'رحلة', 'رحلتين', 'رحلات', 'رحلة');
        $message = 'تم تسليم حساب ' . $driver->name . ': ' . $trips . '، كاش '
            . $money($open['cash']) . ' ج.م، عمولة ' . $money($open['commission']) . ' ج.م اتخصمت من محفظته.';

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'settlement' => $open]);
        }

        return back()->with('success', $message);
    }

    /** The filters the admin applied to the rides list. */
    private function rideFilters(Request $request): array
    {
        $pick = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : null;

        return [
            'status' => in_array($pick('status'), Ride::STATUSES, true) ? $pick('status') : null,
            'city' => in_array($pick('city'), Cities::keys(), true) ? $pick('city') : null,
            'q' => $pick('q') !== null ? mb_substr($pick('q'), 0, 80) : null,
        ];
    }

    /* ------------------------------------------------------------------ *
     |  Demo mode (admin switch): DemoWorld seeds the synthetic marketplace,
     |  keeps it moving, and deletes it again when switched off.
     * ------------------------------------------------------------------ */

    private function demoOn(): bool
    {
        return app(DemoWorld::class)->on();
    }

    /** Switches the demo data on or off. */
    public function toggleDemo(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);

        $world = app(DemoWorld::class);
        $next = ! $world->on();
        $world->set($next);

        if ($next) {
            $c = $world->seed();
            $msg = 'تم تشغيل وضع العرض التجريبي: ' . $c['captains'] . ' كابتن (منهم ' . $c['online'] . ' متصل الآن)، '
                . $c['riders'] . ' راكب، ' . $c['rides'] . ' رحلة، و' . $c['applications'] . ' طلب تقديم للمراجعة. الحركة شغالة لحظياً.';
        } else {
            $r = $world->purge();
            $msg = 'تم إيقاف وضع العرض التجريبي وحُذفت كل بياناته. باقي عندك ' . $r['users_left'] . ' حساب و'
                . $r['rides_left'] . ' رحلة حقيقية كما هي، بدون أي تغيير.';
        }

        return redirect()->route('rides.index')->with('success', $msg);
    }

    /** The operations numbers on the admin dashboard. */
    private function opsStats(): array
    {
        $demoOn = $this->demoOn();
        $rate = (float) PlatformSetting::current()->commission_rate;
        $real = fn ($q) => $demoOn ? $q : $q->where('is_demo', false);
        $users = fn (string $role) => $real(User::where('role', $role));
        $rides = fn () => $real(Ride::query());
        $completed = fn () => $real(Ride::where('status', 'completed'));

        // Demo rides may lack stored fee/earnings; derive them from the fare and the current commission.
        $feeSql = 'COALESCE(platform_fee_egp, ROUND(fare_egp * ? / 100, 2))';
        $earnSql = 'COALESCE(driver_earnings_egp, fare_egp - ROUND(fare_egp * ? / 100, 2))';

        return [
            'passengers' => $users('passenger')->count(),
            'captains' => $users('driver')->count(),
            'online' => $real(User::liveDrivers())->count(),
            'approved' => $users('driver')->where('verification_status', 'approved')->count(),
            'pending_verification' => $users('driver')->where('verification_status', 'pending')->count(),
            'pending_rides' => $rides()->where('status', 'pending')->count(),
            'active_rides' => $rides()->whereIn('status', ['pending', 'accepted'])->count(),
            'accepted_rides' => $rides()->where('status', 'accepted')->count(),
            'completed_rides' => $completed()->count(),
            'completed_today' => $completed()->whereBetween('completed_at', \App\Support\Dates::todayRange())->count(),
            'cancelled_rides' => $rides()->where('status', 'cancelled')->count(),
            'gross' => (float) $completed()->sum('fare_egp'),
            'platform_revenue' => (float) ($completed()->selectRaw("COALESCE(SUM($feeSql), 0) as t", [$rate])->value('t') ?? 0),
            'driver_payouts' => (float) ($completed()->selectRaw("COALESCE(SUM($earnSql), 0) as t", [$rate])->value('t') ?? 0),
            'demo_rides' => Ride::where('is_demo', true)->count(),
            'demo_captains' => User::where('role', 'driver')->where('is_demo', true)->count(),
        ];
    }

    /** The rides a captain can see right now. */
    private function availableRidesFor(User $user, ?PlatformSetting $settings = null): Collection
    {
        $settings ??= PlatformSetting::current();
        $share = 1 - ((float) $settings->commission_rate / 100);

        return Ride::with('user')
            ->where('city', $user->city)
            ->where('status', 'pending')
            ->where('is_demo', (bool) $user->is_demo)
            ->whereNull('driver_id')
            ->whereIn('ride_type', Ride::typesForVehicle($user->vehicle_type))
            ->latest()
            ->limit(30)
            ->get()
            ->map(function (Ride $ride) use ($user, $share) {
                $ride->pickup_distance_km = ($user->current_lat !== null && $user->current_lng !== null && $ride->pickup_lat !== null && $ride->pickup_lng !== null)
                    ? round(RoutingService::haversineMeters((float) $user->current_lat, (float) $user->current_lng, (float) $ride->pickup_lat, (float) $ride->pickup_lng) / 1000 * FareService::FALLBACK_FACTOR, 2)
                    : null;
                $ride->expected_earnings = round((float) $ride->fare_egp * $share, 2);
                $ride->intercity_label = $ride->is_intercity ? 'بين المراكز' : null;

                return $ride;
            })
            /* The offer widens with the ride's age: the captains standing nearest see it first, and
               the ring grows outward only after nobody close took it. A captain far away is not
               asked to drive twenty minutes for a request someone next to it can take. */
            ->filter(function (Ride $ride) {
                $km = $ride->pickup_distance_km;
                if ($km === null) {
                    return true;
                }
                $age = $ride->created_at ? $ride->created_at->diffInSeconds(now()) : 0;
                $ring = $age < 60 ? 3.0 : ($age < 180 ? 6.0 : null);

                return $ring === null || $km <= $ring;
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
            'promo_code' => ['nullable', 'string', 'max:32'],
            /* The class the rider picked: the quote and the lines under it are for that class. */
            'ride_type' => ['nullable', 'in:' . implode(',', array_keys(config('waygo.ride_types')))],
        ]);

        // A quote outside the governorate is refused before any routing call: the app cannot serve it.
        foreach ([['pickup_lat', 'pickup_lng', 'نقطة الانطلاق'], ['dropoff_lat', 'dropoff_lng', 'الوجهة']] as [$latKey, $lngKey, $label]) {
            if (! \App\Support\ServiceArea::contains((float) $data[$latKey], (float) $data[$lngKey])) {
                throw ValidationException::withMessages([$latKey => "{$label} خارج نطاق خدمة الوادي الجديد."]);
            }
        }

        $quote = $this->fares->quote(
            (float) $data['pickup_lat'], (float) $data['pickup_lng'],
            (float) $data['dropoff_lat'], (float) $data['dropoff_lng'],
            $data['ride_type'] ?? 'economy', $data['promo_code'] ?? null
        );

        /* The fare as the rider is charged, shown as the sum it is: what the meter opened at,
           the kilometres at that class's kilometre price, and the class minimum when it bites.
           Every number comes from the same rate card the total came from, so the lines under the
           fare can never disagree with the fare. */
        $fareBreakdowns = $quote['breakdowns'] ?? [];
        $fareBreakdown = $quote['breakdown'] ?? null;

        // 200 even when OSRM is down: the client still gets an honest approximate quote
        // (ok=false, geometry=null) and must NOT draw a road line.
        $pMarkaz = \App\Support\Markaz::of((float) $data['pickup_lat'], (float) $data['pickup_lng']);
        $dMarkaz = \App\Support\Markaz::of((float) $data['dropoff_lat'], (float) $data['dropoff_lng']);
        $sameMarkaz = ! $pMarkaz || ! $dMarkaz || $pMarkaz['slug'] === $dMarkaz['slug'];
        $settings = PlatformSetting::current();
        $interBase = (float) ($settings->intercity_base_egp ?? 150);
        $interKm = (float) ($settings->intercity_per_km_egp ?? 4.5);

        return response()->json([
            'ok' => $quote['road'],
            'provider' => $quote['provider'],
            'markaz' => ['pickup' => $pMarkaz, 'dropoff' => $dMarkaz, 'same' => $sameMarkaz],
            'intercity' => [
                'km' => $quote['distance_km'],
                'base_egp' => $interBase,
                'per_km_egp' => $interKm,
                'fare_egp' => round($interBase + $quote['distance_km'] * $interKm, 2),
            ],
            'distance_km' => $quote['distance_km'],
            'duration_min' => $quote['duration_min'],
            'fare_egp' => $quote['fare_egp'],
            'fares' => $quote['fares'],
            'original_fares' => $quote['original_fares'],
            'breakdown' => $fareBreakdown,
            'breakdowns' => $fareBreakdowns,
            'night' => $quote['night'],
            'night_pct' => $quote['night_pct'],
            'promo' => $quote['promo'],
            'promo_invalid' => $quote['promo_invalid'],
            'geometry' => $quote['geometry'],
            'message' => $quote['message'],
        ]);
    }

    /** Books a city ride. */
    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'passenger', 403);
        $this->assertNoUnpaidCancels($user);
        abort_if(Ride::where('user_id', $user->id)->whereIn('status', ['pending', 'accepted'])->exists(), 409, 'لديك رحلة نشطة بالفعل. انتظر انتهاءها أو ألغِ الطلب الحالي.');

        $validated = $request->validate([
            'city' => ['required', Cities::rule()],
            'pickup_point' => ['required', 'string', 'max:255'],
            'dropoff_point' => ['required', 'string', 'max:255'],
            'pickup_lat' => ['required', 'numeric', 'between:-90,90'],
            'pickup_lng' => ['required', 'numeric', 'between:-180,180'],
            'dropoff_lat' => ['required', 'numeric', 'between:-90,90'],
            'dropoff_lng' => ['required', 'numeric', 'between:-180,180'],
            'payment_method' => ['nullable', 'in:cash,wallet,' . implode(',', array_keys(config('payments.methods')))],
            'ride_type' => ['nullable', 'in:' . implode(',', array_keys(config('waygo.ride_types')))],
            'promo_code' => ['nullable', 'string', 'max:32'],
            /* The rider may haggle. He names his price, the captain accepts it or lets the
               offer pass, and the platform never goes under the floor of the quoted fare. */
            'offer_fare' => ['nullable', 'numeric', 'min:1', 'max:100000'],
        ]);
        $rideType = $validated['ride_type'] ?? 'economy';
        $payment = $validated['payment_method'] ?? 'cash';

        if ($user->city && $user->city !== $validated['city']) {
            throw ValidationException::withMessages(['city' => 'يمكنك طلب رحلة داخل مركزك المسجل فقط.']);
        }

        $this->assertInsideZone($validated['city'], (float) $validated['pickup_lat'], (float) $validated['pickup_lng'], 'pickup_lat', 'نقطة الانطلاق');
        $this->assertInsideZone($validated['city'], (float) $validated['dropoff_lat'], (float) $validated['dropoff_lng'], 'dropoff_lat', 'الوجهة');

        $quote = $this->fares->quote(
            (float) $validated['pickup_lat'], (float) $validated['pickup_lng'],
            (float) $validated['dropoff_lat'], (float) $validated['dropoff_lng'],
            $rideType, $validated['promo_code'] ?? null
        );
        if ($quote['promo_invalid']) {
            throw ValidationException::withMessages(['promo_code' => 'كود الخصم غير صالح أو منتهي.']);
        }

        $offerFare = null;
        if (isset($validated['offer_fare']) && $validated['offer_fare'] !== null) {
            $quoted = (float) $quote['fare_egp'];
            $floorPct = (float) PlatformSetting::current()->negotiation_floor_pct;
            $floor = round($quoted * $floorPct / 100, 2);
            if ((float) $validated['offer_fare'] < $floor) {
                throw ValidationException::withMessages([
                    'offer_fare' => 'أقل عرض ممكن للرحلة دي ' . \App\Support\Digits::ar(number_format($floor, 2)) . ' ج.م، '
                        . 'لأن الأجرة ' . \App\Support\Digits::ar(number_format($quoted, 2)) . ' ج.م والحد الأدنى للعرض '
                        . \App\Support\Digits::ar(number_format($floorPct, 0)) . '٪ منها.',
                ]);
            }
            $offerFare = min((float) $validated['offer_fare'], $quoted);
        }

        if ($payment === 'wallet' && (float) $user->wallet_balance_egp < (float) ($offerFare ?? $quote['fare_egp'])) {
            throw ValidationException::withMessages(['payment_method' => 'رصيد المحفظة لا يكفي لهذه الرحلة. اشحن المحفظة أو اختر الدفع كاش.']);
        }

        $ride = Ride::create([
            'ride_type' => $quote['ride_type'],
            'promo_code' => $quote['promo']['code'] ?? null,
            'discount_egp' => $quote['discount_egp'],
            'share_token' => Str::random(32),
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
            'offered_fare_egp' => $offerFare,
            'quoted_fare_egp' => $quote['fare_egp'],
            'offer_outcome' => $offerFare !== null ? 'pending' : null,
            'route_provider' => $quote['provider'],
            'payment_method' => $payment,
            'status' => 'pending',
        ]);

        if ($quote['promo']) {
            PromoCode::where('code', $quote['promo']['code'])->increment('used_count');
        }

        /* Only an online method opens a checkout. Cash is collected by the captain and the wallet
           is charged from the rider's balance, so neither of them has any business on a payment
           page — that page used to settle a wallet ride as if a card had been used. */
        $payUrl = null;
        if (! in_array($payment, ['cash', 'wallet'], true) && array_key_exists($payment, config('payments.methods'))) {
            $tx = $this->payments->create($user, 'ride', $payment, (float) $ride->fare_egp, $ride);
            $payUrl = route('pay.show', $tx->reference);
        }

        // Let live captains in the same city know (capped to keep the write small).
        User::liveDrivers()->where('city', $ride->city)->limit(25)->get()->each(
            fn (User $d) => $d->notify(new RideEvent('new_request', 'طلب رحلة جديد', "من {$ride->pickup_point} · {$ride->fare_egp} ج.م", $ride->id, 'New ride request', "From {$ride->pickup_point} · {$ride->fare_egp} EGP"))
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'تم إرسال طلب الرحلة، وجارٍ البحث عن كابتن متاح.',
                'pay_url' => $payUrl,
                'ride' => [
                    'id' => $ride->id,
                    'distance_km' => $ride->distance_km,
                    'fare_egp' => $ride->fare_egp,
                    'status' => $ride->status,
                    'route_provider' => $ride->route_provider,
                ],
            ], 201);
        }

        return redirect()->route('dashboard')->with('success', __('طلبك وصل، وبنشوف لك كابتن قريب.'));
    }

    /**
     * A ride between two markazs: explicit, warned, priced with its own base + per-km, and labelled
     * for captains as an intercity trip so they can choose to take it.
     */
    public function storeIntercity(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'passenger', 403);
        $this->assertNoUnpaidCancels($user);
        abort_if(Ride::where('user_id', $user->id)->whereIn('status', ['pending', 'accepted'])->exists(), 409, 'لديك رحلة نشطة بالفعل. انتظر انتهاءها أو ألغِ الطلب الحالي.');

        $data = $request->validate([
            'pickup_point' => ['required', 'string', 'max:255'],
            'dropoff_point' => ['required', 'string', 'max:255'],
            'pickup_lat' => ['required', 'numeric', 'between:-90,90'],
            'pickup_lng' => ['required', 'numeric', 'between:-180,180'],
            'dropoff_lat' => ['required', 'numeric', 'between:-90,90'],
            'dropoff_lng' => ['required', 'numeric', 'between:-180,180'],
            'payment_method' => ['nullable', 'in:cash,wallet'],
            'confirmed' => ['required', 'in:accepted,1,yes,on,true'],
        ]);

        $p = \App\Support\Markaz::of((float) $data['pickup_lat'], (float) $data['pickup_lng']);
        $d = \App\Support\Markaz::of((float) $data['dropoff_lat'], (float) $data['dropoff_lng']);

        // A point in no markaz at all (a desert gap) must never become an intercity ride by accident.
        if (! $p || ! $d || empty($p['inside']) || empty($d['inside'])) {
            throw ValidationException::withMessages(['dropoff_lat' => 'النقطة دي خارج حدود المراكز المعروفة، فمش ممكن نحدد مركزها. اختار مكان جوه مركز واضح.']);
        }

        if ($p['slug'] === $d['slug']) {
            throw ValidationException::withMessages(['dropoff_lat' => 'النقطتين في نفس المركز: دي رحلة عادية، اطلبها من الخريطة العادية.']);
        }

        $settings = PlatformSetting::current();
        $km = round(\App\Services\RoutingService::haversineMeters(
            (float) $data['pickup_lat'], (float) $data['pickup_lng'],
            (float) $data['dropoff_lat'], (float) $data['dropoff_lng']
        ) / 1000 * \App\Services\FareService::FALLBACK_FACTOR, 1);
        $base = (float) ($settings->intercity_base_egp ?? 150);
        $perKm = (float) ($settings->intercity_per_km_egp ?? 4.5);
        $fare = round($base + $km * $perKm, 2);

        $ride = Ride::create([
            'user_id' => $user->id,
            'city' => $p['city'] ?: 'El Kharga',
            'pickup_point' => $data['pickup_point'],
            'dropoff_point' => $data['dropoff_point'],
            'pickup_lat' => $data['pickup_lat'],
            'pickup_lng' => $data['pickup_lng'],
            'dropoff_lat' => $data['dropoff_lat'],
            'dropoff_lng' => $data['dropoff_lng'],
            'distance_km' => $km,
            'fare_egp' => $fare,
            'ride_type' => 'intercity',
            'is_intercity' => true,
            'route_provider' => 'estimate',
            'payment_method' => $data['payment_method'] ?? 'cash',
            'share_token' => \Illuminate\Support\Str::random(32),
            'status' => 'pending',
        ]);

        User::liveDrivers()->where('city', $ride->city)->limit(25)->get()->each(
            fn (User $d2) => $d2->notify(new \App\Notifications\RideEvent('new_request', 'رحلة بين المراكز', "من {$ride->pickup_point} إلى {$ride->dropoff_point} · {$ride->fare_egp} ج.م", $ride->id))
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'تم إرسال طلب الرحلة بين المراكز.',
                'ride' => [
                    'id' => $ride->id,
                    'distance_km' => $ride->distance_km,
                    'fare_egp' => $ride->fare_egp,
                    'is_intercity' => true,
                    'status' => $ride->status,
                ],
            ], 201);
        }

        return redirect()->route('rides.index')->with('success', __('تم إرسال طلب الرحلة بين المراكز.'));
    }

    /** Refuses a point outside the city's zone. */
    private function assertInsideZone(string $city, float $lat, float $lng, string $field, string $label): void
    {
        $zone = Zone::where('slug', Cities::zoneSlug($city))->where('is_active', true)->first();
        if (! $zone) {
            if (in_array($city, ['Paris', 'Balat'], true)) {
                throw ValidationException::withMessages([$field => 'نطاق '.Cities::label($city).' غير موثّق جغرافيًا بعد، ولا تُقبل رحلات داخله حتى يُستورد حد إداري حقيقي.']);
            }

            return;
        }

        if (! $zone->contains($lat, $lng)) {
            // Name the markaz the point actually falls in, so a tourist understands why the ride can't start.
            $there = \App\Support\Markaz::of($lat, $lng);
            if ($there && $there['slug'] && $there['slug'] !== $zone->slug && $there['inside']) {
                throw ValidationException::withMessages([$field =>
                    "{$label} دي في " . ($there['name'] ?: Cities::label((string) $there['city'])) . ' مش ' . Cities::label($city)
                    . '. الرحلات العادية داخل المركز الواحد بس. لو محتاج تسافر هناك استخدم «رحلة بين المراكز».']);
            }

            throw ValidationException::withMessages([$field => "{$label} خارج نطاق خدمة " . Cities::label($city) . '.']);
        }
    }

    /* ------------------------------------------------------------------ *
     |  Ride lifecycle
     * ------------------------------------------------------------------ */

    public function updateStatus(Request $request, Ride $ride)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:accepted,completed,cancelled'],
            'cancel_reason' => ['nullable', 'in:'.implode(',', array_keys(Ride::CANCEL_REASONS))],
            /* When the rider named a price, the captain answers that price: take it, or take the
               ride at the normal fare. Both answers are recorded so the rider's screen can say
               which one happened. */
            'accept_offer' => ['nullable', 'boolean'],
        ]);
        $user = $request->user();
        $event = null;
        $cancelNote = null;

        DB::transaction(function () use ($user, $ride, $validated, &$event, &$cancelNote) {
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
                    abort_unless(Ride::servedBy($locked->ride_type, $user->vehicle_type), 403, 'نوع مركبتك لا يخدم نوع الرحلة دي.');
                    abort_unless($locked->status === 'pending' && $locked->driver_id === null, 409, 'تم إسناد الرحلة إلى كابتن آخر بالفعل.');
                    abort_if(Ride::where('driver_id', $user->id)->where('status', 'accepted')->exists(), 409, 'لديك رحلة نشطة بالفعل. أنهِ الرحلة الحالية أولاً.');
                    /* A captain whose riders keep rating him badly stops taking work until the office
                       looks at him. Ten ratings before it counts, so one bad night is not a ban. */
                    $rated = Ride::where('driver_id', $user->id)->whereNotNull('driver_rating');
                    if ($rated->count() >= 10 && (float) $rated->avg('driver_rating') < 3.5) {
                        abort(403, __('تقييمك أقل من ٣.٥، فاستقبال الطلبات موقوف لحد ما الإدارة تراجع حسابك.'));
                    }
                    /* A haggled offer is a price the captain answers: he takes the rider's number,
                       or he takes the ride at the normal fare and the offer is declined. Either
                       way the rider is told which of the two happened. */
                    $hasOffer = $locked->offered_fare_egp !== null;
                    $takeOffer = $hasOffer && (bool) ($validated['accept_offer'] ?? true);
                    $locked->update(array_filter([
                        'status' => 'accepted',
                        'driver_id' => $user->id,
                        'accepted_at' => now(),
                        'fare_egp' => $takeOffer ? (float) $locked->offered_fare_egp : null,
                        'offer_outcome' => $hasOffer ? ($takeOffer ? 'accepted' : 'declined') : null,
                    ], fn ($v) => $v !== null));
                    $event = 'accepted';

                    return;
                }

                /* A captain who accepted and then walks away costs the rider his time: he pays the
                   cancellation fee out of his wallet, and the ride goes back on the board for the
                   next captain instead of dying with him. */
                if ($validated['status'] === 'cancelled') {
                    abort_unless($locked->status === 'accepted' && $locked->driver_id === $user->id, 403);
                    $fee = (float) PlatformSetting::current()->cancellation_fee_egp;
                    $captain = User::whereKey($user->id)->lockForUpdate()->first();
                    if ($captain && $fee > 0) {
                        $take = min($fee, max(0.0, (float) $captain->wallet_balance_egp));
                        $captain->forceFill(['wallet_balance_egp' => round((float) $captain->wallet_balance_egp - $take, 2)])->save();
                    }
                    $locked->update([
                        'status' => 'pending',
                        'driver_id' => null,
                        'accepted_at' => null,
                        'cancel_reason' => $validated['cancel_reason'] ?? null,
                    ]);
                    $event = 'captain_cancelled';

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
                if ($locked->payment_method === 'wallet' && ! $locked->wallet_paid) {
                    $payer = User::whereKey($locked->user_id)->lockForUpdate()->first();
                    $take = min($fare, max(0.0, (float) $payer->wallet_balance_egp));
                    $payer->forceFill(['wallet_balance_egp' => round((float) $payer->wallet_balance_egp - $take, 2)])->save();
                    /* What the wallet could not cover is owed to the captain, not written off. He
                       pays it before he can order another ride. */
                    $short = round($fare - $take, 2);
                    if ($short > 0) {
                        $payer->forceFill(['unpaid_fare_egp' => round((float) $payer->unpaid_fare_egp + $short, 2)])->save();
                    }
                    $locked->update(['wallet_paid' => $short <= 0]);
                }
                /* The captain's share lands in his wallet when the ride completes. It used to be
                   written on the ride only, so his wallet page and his earnings page showed two
                   different numbers for the same work. */
                if ($locked->driver_id !== null) {
                    $captain = User::whereKey($locked->driver_id)->lockForUpdate()->first();
                    if ($captain) {
                        $captain->forceFill([
                            'wallet_balance_egp' => round((float) $captain->wallet_balance_egp + (float) $locked->driver_earnings_egp, 2),
                        ])->save();
                    }
                }
                $event = 'completed';

                return;
            }

            abort_unless($user->role === 'passenger' && $locked->user_id === $user->id, 403);
            abort_unless($validated['status'] === 'cancelled' && in_array($locked->status, ['pending', 'accepted'], true), 403, 'لا يمكن إلغاء هذه الرحلة.');
            abort_if($locked->started_at !== null, 409, 'لا يمكن إلغاء الرحلة بعد بدئها. تواصل مع الدعم.');

            // Free while still waiting for a captain; a small fee once a captain has accepted.
            $fee = $locked->status === 'accepted' ? (float) PlatformSetting::current()->cancellation_fee_egp : 0.0;
            $locked->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_fee_egp' => $fee, 'cancel_reason' => $validated['cancel_reason'] ?? null]);
            /* Money paid online for this ride goes back to where it came from, with the
               cancellation fee already kept out of the refund. Charging the fee a second time
               from the wallet made a 100 EGP ride cost the rider 20 EGP in fees. The wallet is
               only charged here when nothing was paid online in the first place. */
            $refunded = $this->payments->refundRide($locked);
            if ($fee > 0 && ! $refunded) {
                $passenger = User::whereKey($user->id)->lockForUpdate()->first();
                $take = min($fee, (float) $passenger->wallet_balance_egp);
                if ($take > 0) {
                    $passenger->forceFill(['wallet_balance_egp' => round((float) $passenger->wallet_balance_egp - $take, 2)])->save();
                }
                /* Whatever the wallet could not cover is a debt, not a discount. Three of those
                   stop him ordering rides until he settles them. */
                $unpaid = round((float) $fee - (float) $take, 2);
                if ($unpaid > 0) {
                    $passenger->forceFill([
                        'unpaid_cancel_count' => (int) $passenger->unpaid_cancel_count + 1,
                        'unpaid_cancel_egp' => round((float) $passenger->unpaid_cancel_egp + $unpaid, 2),
                    ])->save();
                    $locked->update(['cancel_fee_unpaid_egp' => $unpaid]);
                    $left = max(0, 3 - (int) $passenger->unpaid_cancel_count);
                    $cancelNote = 'تم إلغاء الرحلة. عليك ' . \App\Support\Digits::ar(number_format($unpaid, 2)) . ' ج.م رسوم إلغاء مش مدفوعة.'
                        . ($left > 0
                            ? ' فاضل ' . \App\Support\Digits::ar((string) $left) . ' إلغاء قبل ما يتوقف حسابك عن طلب الرحلات.'
                            : ' وصلت ٣ إلغاءات مش مدفوعة، مش هتقدر تطلب رحلة تاني غير لما تسدد.');
                } else {
                    /* The rider has to hear what the cancellation cost him, not that a status changed. */
                    $cancelNote = 'تم إلغاء الرحلة. اتخصم ' . \App\Support\Digits::ar(number_format((float) $take, 2)) . ' ج.م رسوم إلغاء من محفظتك.';
                }
            } else {
                $cancelNote = 'تم إلغاء الرحلة. مفيش رسوم إلغاء عليك.';
            }
            /* The fee is the captain's: he had accepted and was on his way when the ride was
               called off. It lands in his wallet either way — kept out of an online refund, or
               taken from the rider's wallet — and the platform does not keep any of it. */
            if ($fee > 0 && $locked->driver_id !== null) {
                $driver = User::whereKey($locked->driver_id)->lockForUpdate()->first();
                if ($driver) {
                    $driver->forceFill(['wallet_balance_egp' => round((float) $driver->wallet_balance_egp + $fee, 2)])->save();
                }
            }

            if ($locked->driver_id !== null) {
                $event = 'cancelled_by_passenger';
            }
        });

        $ride->refresh()->load(['user', 'driver']);
        $this->notifyRide($ride, $event);

        return $this->lifecycleResponse($request, $ride, $cancelNote ?? 'تم تحديث حالة الرحلة بنجاح.');
    }

    /**
     * The rider closes the cancelled-ride notice.
     *
     * The notice asks for a decision once, not every visit: the refund line and the receipt are
     * kept in the ride history, so closing the notice loses nothing and the next cancellation
     * still gets its own. Stored on the account so a new device or a cleared browser agrees.
     */
    public function dismissCancellationNotice(Request $request, Ride $ride)
    {
        $user = $request->user();
        abort_unless($ride->user_id === $user->id && $ride->status === 'cancelled', 403);

        $user->forceFill(['cancellation_notice_seen_at' => now()])->save();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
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
        } elseif ($data['action'] === 'started' && $ride->started_at === null && $ride->start_requested_at === null) {
            /* The captain does not start the trip on his own. He says he is ready, the rider
               confirms from his phone, and only that turns the ride on. */
            $ride->update(['start_requested_at' => now(), 'arrived_at' => $ride->arrived_at ?? now()]);
            $event = 'start_requested';
        }

        $ride->refresh()->load(['user', 'driver']);
        $this->notifyRide($ride, $event);

        return $this->lifecycleResponse($request, $ride, $event === 'arrived' ? 'تم إخطار الراكب بوصولك.' : 'طلبنا من الراكب يأكد بدء الرحلة.');
    }

    /** The rider's half of starting: nothing runs until he says the captain has him. */
    public function confirmStart(Request $request, Ride $ride)
    {
        $user = $request->user();
        abort_unless($user->role === 'passenger' && $ride->user_id === $user->id, 403);
        abort_unless($ride->status === 'accepted' && $ride->started_at === null && $ride->start_requested_at !== null, 409, 'مفيش رحلة في انتظار تأكيدك.');

        $waitNote = '';
        DB::transaction(function () use ($ride, $user, &$waitNote) {
            $locked = Ride::whereKey($ride->id)->lockForUpdate()->firstOrFail();
            $settings = PlatformSetting::current();

            /* Waiting is the rider's time to lose: the first minutes are free, every minute after
               that is charged from his wallet and goes to the captain who sat there for him. */
            $minutes = $locked->arrived_at !== null ? (int) floor($locked->arrived_at->diffInSeconds(now()) / 60) : 0;
            $billable = max(0, $minutes - (int) $settings->wait_free_minutes);
            $waitFee = round($billable * (float) $settings->wait_fee_per_min_egp, 2);

            if ($waitFee > 0) {
                $rider = User::whereKey($locked->user_id)->lockForUpdate()->first();
                /* A wallet ride has already been checked against the fare. Waiting must not eat into
                   it, or the ride ends short and the captain is the one who loses. */
                $reserved = $locked->payment_method === 'wallet' ? (float) $locked->fare_egp : 0.0;
                $take = min($waitFee, max(0.0, round((float) $rider->wallet_balance_egp - $reserved, 2)));
                if ($take > 0) {
                    $rider->forceFill(['wallet_balance_egp' => round((float) $rider->wallet_balance_egp - $take, 2)])->save();
                }
                if ($locked->driver_id !== null) {
                    $captain = User::whereKey($locked->driver_id)->lockForUpdate()->first();
                    $captain?->forceFill(['wallet_balance_egp' => round((float) $captain->wallet_balance_egp + $take, 2)])->save();
                }
                $waitNote = ' اتحسب عليك ' . \App\Support\Digits::ar(number_format($take, 2)) . ' ج.م انتظار (' . \App\Support\Digits::ar((string) $billable) . ' دقيقة بعد الـ' . \App\Support\Digits::ar((string) (int) $settings->wait_free_minutes) . ' المجانية).';
                $locked->update(['wait_fee_egp' => $take, 'wait_minutes' => $billable]);
            }

            $locked->update(['started_at' => now(), 'arrived_at' => $locked->arrived_at ?? now()]);
        });

        $ride->refresh()->load(['user', 'driver']);
        $ride->driver?->notify(new RideEvent('started', 'الراكب أكد البدء', 'الرحلة بدأت. رحلة سعيدة!', $ride->id, 'Rider confirmed the start', 'The trip has started.'));
        $this->notifyRide($ride, 'started');

        return $this->lifecycleResponse($request, $ride, 'بدأت الرحلة.' . $waitNote);
    }

    /** A rider with three unpaid cancellation fees asks for another ride only after he settles them. */
    private function assertNoUnpaidCancels(User $user): void
    {
        $this->settleUnpaidCancels($user);

        if (round((float) $user->unpaid_fare_egp, 2) > 0) {
            $owed = \App\Support\Digits::ar(number_format((float) $user->unpaid_fare_egp, 2));
            throw ValidationException::withMessages([
                'payment_method' => 'عليك ' . $owed . ' ج.م من رحلة سابقة محفظتك مكفتش أجرةها. اشحن المحفظة تسددها وترجع تطلب.',
            ]);
        }

        if ((int) $user->unpaid_cancel_count >= 3) {
            $owed = \App\Support\Digits::ar(number_format((float) $user->unpaid_cancel_egp, 2));
            $times = \App\Support\Digits::ar((string) (int) $user->unpaid_cancel_count);
            throw ValidationException::withMessages([
                'payment_method' => 'عليك ' . $owed . ' ج.م رسوم إلغاء مش مدفوعة من ' . $times . ' مرات. اشحن المحفظة تسددها وترجع تطلب رحلات.',
            ]);
        }
    }

    /** Fees he still owes come out of a topped-up wallet by themselves, and the block lifts. */
    private function settleUnpaidCancels(User $user): void
    {
        $owed = round((float) $user->unpaid_cancel_egp + (float) $user->unpaid_fare_egp, 2);
        if ($owed <= 0) {
            return;
        }

        $balance = round((float) $user->wallet_balance_egp, 2);
        if ($balance < $owed) {
            return;
        }

        $user->forceFill([
            'wallet_balance_egp' => round($balance - $owed, 2),
            'unpaid_cancel_egp' => 0,
            'unpaid_cancel_count' => 0,
            'unpaid_fare_egp' => 0,
        ])->save();

        Ride::where('user_id', $user->id)->where('cancel_fee_unpaid_egp', '>', 0)->update(['cancel_fee_unpaid_egp' => 0]);
    }

    /** The answer after a ride changed state. */
    private function lifecycleResponse(Request $request, Ride $ride, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'ride' => $this->ridePayload($ride)]);
        }

        return back()->with('success', $message);
    }

    /** Tells the people on the ride that something changed. */
    private function notifyRide(Ride $ride, ?string $event): void
    {
        if ($event === null) {
            return;
        }

        $passenger = $ride->user;
        $driverName = $ride->driver?->name ?? 'الكابتن';
        $driverNameEn = $ride->driver?->name ?? 'Your captain';

        match ($event) {
            'accepted' => $passenger?->notify(new RideEvent('accepted', 'الكابتن قبل رحلتك', "{$driverName} في الطريق إليك.", $ride->id, 'Captain accepted your ride', "{$driverNameEn} is on the way to you.")),
            'arrived' => $passenger?->notify(new RideEvent('arrived', 'الكابتن وصل', "{$driverName} وصل نقطة الالتقاط.", $ride->id, 'Captain has arrived', "{$driverNameEn} is at the pickup point.")),
            'start_requested' => $passenger?->notify(new RideEvent('start_requested', 'الكابتن مستعد يبدأ', 'أكد بدء الرحلة من التطبيق عشان نتحرك.', $ride->id, 'Captain is ready to start', 'Confirm the start from your app so the trip begins.')),
            'started' => $passenger?->notify(new RideEvent('started', 'بدأت رحلتك', 'رحلة سعيدة! الوجهة: ' . $ride->dropoff_point, $ride->id, 'Your ride has started', 'Have a good trip! Destination: ' . $ride->dropoff_point)),
            'completed' => $passenger?->notify(new RideEvent('completed', 'اكتملت رحلتك', 'الأجرة ' . \App\Support\Digits::ar(number_format((float) $ride->fare_egp, 2)) . ' ج.م ' . ($ride->payment_method === 'wallet' ? 'من المحفظة' : 'كاش') . '. شاركنا تقييمك للكابتن.', $ride->id, 'Ride completed', 'Fare ' . number_format((float) $ride->fare_egp, 2) . ' EGP ' . ($ride->payment_method === 'wallet' ? 'from your wallet' : 'in cash') . '. Tell us how the captain did.')),
            'cancelled_by_passenger' => $ride->driver?->notify(new RideEvent('cancelled', 'ألغى الراكب الرحلة', "تم إلغاء الرحلة #WG-{$ride->id} من الراكب.", $ride->id, 'Passenger cancelled the ride', "Ride #WG-{$ride->id} was cancelled by the passenger.")),
            'cancelled_by_driver_noshow' => $ride->driver?->notify(new RideEvent('cancelled', 'اتقفلت كغياب راكب', 'الرحلة #WG-' . $ride->id . ' اتلغت كغياب راكب، ومفيش رسوم عليك.', $ride->id, 'Closed as a no-show', 'Ride #WG-' . $ride->id . ' was closed as a rider no-show. No fee on you.')),
            'cancelled_by_admin' => collect([$passenger, $ride->driver])->filter()->each(
                fn (User $u) => $u->notify(new RideEvent('cancelled', 'تم إلغاء الرحلة', "ألغت الإدارة الرحلة #WG-{$ride->id}.", $ride->id, 'Ride cancelled', "Ride #WG-{$ride->id} was cancelled by the admin."))
            ),
            default => null,
        };
    }

    /** The ride as the map and the pages read it. */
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

    /** Saves the rider's rating of the ride. */
    public function rate(Request $request, Ride $ride)
    {
        abort_unless($ride->status === 'completed', 422, 'يمكن تقييم الرحلات المكتملة فقط.');
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'comment' => ['nullable', 'string', 'max:500'], 'tip_egp' => ['nullable', 'numeric', 'min:0', 'max:200']]);
        $field = match ($request->user()->role) {
            'passenger' => $ride->user_id === $request->user()->id ? 'driver_rating' : abort(403),
            'driver' => $ride->driver_id === $request->user()->id ? 'rider_rating' : abort(403),
            default => abort(403),
        };
        abort_if($ride->{$field} !== null, 409, 'تم إرسال التقييم بالفعل.');
        $tip = $field === 'driver_rating' ? round((float) ($data['tip_egp'] ?? 0), 2) : 0.0;
        $tipNote = '';
        DB::transaction(function () use ($ride, $field, $data, $tip, &$tipNote) {
            $ride->update([$field => $data['rating'], 'rating_comment' => $data['comment'] ?? $ride->rating_comment]);
            if ($tip <= 0 || ! $ride->driver_id) {
                return;
            }
            if ($ride->payment_method === 'wallet') {
                $passenger = User::whereKey($ride->user_id)->lockForUpdate()->first();
                if ((float) $passenger->wallet_balance_egp < $tip) {
                    $tipNote = ' رصيد المحفظة لا يكفي للإكرامية.';

                    return;
                }
                $driver = User::whereKey($ride->driver_id)->lockForUpdate()->first();
                $passenger->forceFill(['wallet_balance_egp' => round((float) $passenger->wallet_balance_egp - $tip, 2)])->save();
                $driver->forceFill(['wallet_balance_egp' => round((float) $driver->wallet_balance_egp + $tip, 2)])->save();
            }
            $ride->update(['tip_egp' => $tip]);
            $tipNote = $ride->payment_method === 'wallet' ? ' اتحولت الإكرامية للكابتن من المحفظة.' : ' الإكرامية بتتدفع كاش للكابتن.';
        });

        return back()->with('success', __('شكراً، تقييمك اتسجل.').$tipNote);
    }

    /* ------------------------------------------------------------------ *
     |  Live data (JSON) — tracking, route leg, driver feed
     * ------------------------------------------------------------------ */

    /** The live tracking screen: the route on the map, the chip on it, and the sheet under it. */
    public function live(Request $request, Ride $ride): View
    {
        $this->authorizeParticipant($request->user(), $ride);

        if (! $ride->share_token) {
            $ride->update(['share_token' => Str::random(32)]);
        }

        $ride->load('driver');
        $zone = Zone::where('slug', Cities::zoneSlug($ride->city))->first();

        return view('rides.live', [
            'ride' => $ride,
            'track' => RideTrack::payload($ride),
            'trackUrl' => route('rides.tracking', $ride),
            'legUrl' => route('rides.leg', $ride),
            'shareUrl' => route('share.view', $ride->share_token),
            'driverRating' => $ride->driver_id
                ? Ride::where('driver_id', $ride->driver_id)->whereNotNull('driver_rating')->avg('driver_rating')
                : null,
            'mapStart' => [
                'center' => $zone
                    ? [(float) $zone->center_lat, (float) $zone->center_lng]
                    : [25.4411, 30.5428],
                'zoom' => $zone ? (int) $zone->default_zoom : 13,
            ],
        ]);
    }

    /** The live state of the ride, for the map. */
    public function tracking(Request $request, Ride $ride): JsonResponse
    {
        $this->authorizeParticipant($request->user(), $ride);

        return response()->json(array_merge(RideTrack::payload($ride), [
            'fare_egp' => (float) $ride->fare_egp,
            'pickup' => $ride->pickup_lat !== null ? ['lat' => (float) $ride->pickup_lat, 'lng' => (float) $ride->pickup_lng] : null,
            'dropoff' => $ride->dropoff_lat !== null ? ['lat' => (float) $ride->dropoff_lat, 'lng' => (float) $ride->dropoff_lng] : null,
        ]));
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
            'duration_min' => $result['duration_s'] !== null
                ? round($result['duration_s'] / 60, 1)
                : max(1.0, round($result['distance_m'] / 1000 * \App\Services\FareService::FALLBACK_FACTOR / \App\Services\FareService::FALLBACK_AVG_KMH * 60, 1)),
            'geometry' => $result['geometry'],
            'message' => $result['message'] ?? null,
        ]);
    }

    /**
     * The rider never came out. The captain leaves without paying anything, and the rider pays the
     * cancellation fee he would have paid had he cancelled himself.
     */
    public function noShow(Request $request, Ride $ride)
    {
        $user = $request->user();
        abort_unless($user->role === 'driver' && $ride->driver_id === $user->id, 403);
        abort_unless($ride->status === 'accepted' && $ride->started_at === null, 409, 'مفيش رحلة نشطة تعلن فيها غياب الراكب.');
        abort_if($ride->arrived_at === null, 409, 'سجّل وصولك لنقطة الالتقاط الأول.');
        $settings = PlatformSetting::current();
        $free = (int) $settings->wait_free_minutes;
        $waited = (int) floor($ride->arrived_at->diffInSeconds(now()) / 60);
        abort_if($waited < $free, 409, 'استنى ' . \App\Support\Digits::ar((string) $free) . ' دقايق من وصولك الأول، وبعدها تقدر تعلن إن الراكب مش موجود.');

        $note = '';
        DB::transaction(function () use ($ride, $user, $settings, &$note) {
            $locked = Ride::whereKey($ride->id)->lockForUpdate()->firstOrFail();
            $fee = (float) $settings->cancellation_fee_egp;

            $rider = User::whereKey($locked->user_id)->lockForUpdate()->first();
            $take = $fee > 0 ? min($fee, max(0.0, (float) $rider->wallet_balance_egp)) : 0.0;
            $unpaid = round($fee - $take, 2);

            if ($take > 0) {
                $rider->forceFill(['wallet_balance_egp' => round((float) $rider->wallet_balance_egp - $take, 2)])->save();
                $captain = User::whereKey($user->id)->lockForUpdate()->first();
                $captain?->forceFill(['wallet_balance_egp' => round((float) $captain->wallet_balance_egp + $take, 2)])->save();
            }

            /* The part his wallet could not cover is a debt, exactly like a cancellation he made himself. */
            if ($unpaid > 0) {
                $rider->forceFill([
                    'unpaid_cancel_count' => (int) $rider->unpaid_cancel_count + 1,
                    'unpaid_cancel_egp' => round((float) $rider->unpaid_cancel_egp + $unpaid, 2),
                ])->save();
            }

            $locked->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancel_fee_egp' => $take,
                'cancel_fee_unpaid_egp' => $unpaid,
                'cancel_reason' => 'other',
            ]);

            $note = $take > 0
                ? 'اتسجل غياب الراكب، واتحول لك ' . \App\Support\Digits::ar(number_format($take, 2)) . ' ج.م رسوم من محفظته.'
                : 'اتسجل غياب الراكب. محفظته مفيهاش رصيد، فاتحسب عليه دين لحد ما يسدد.';
        });

        $ride->refresh()->load(['user', 'driver']);
        $ride->user?->notify(new RideEvent('cancelled', 'اتلغت رحلتك', 'الكابتن استناك ومجتش، فاتلغت الرحلة واتحسبت رسوم الإلغاء.', $ride->id, 'Ride cancelled', 'The captain waited and you did not show, so the ride was cancelled with the fee.'));
        $this->notifyRide($ride, 'cancelled_by_driver_noshow');

        return $this->lifecycleResponse($request, $ride, $note);
    }

    /** Refuses a ride the user is not part of. */
    private function authorizeParticipant(User $user, Ride $ride): void
    {
        abort_unless($user->role === 'admin' || $ride->user_id === $user->id || $ride->driver_id === $user->id, 403);
    }

    public const OFFER_SECONDS = 45;

    /** The captain declines an offer; it stays hidden for this captain only. */
    public function declineOffer(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'driver' && $user->verification_status === 'approved', 403);
        Cache::put('declined:'.$id.':'.$user->id, 1, 900);

        return response()->json(['ok' => true]);
    }

    /** Polled by the captain dashboard: incoming requests + online state. */
    public function driverFeed(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'driver' && $user->verification_status === 'approved', 403);

        // Offer window is kept on the server per captain: first sight starts the clock, decline or expiry hides the ride.
        $now = now()->timestamp;
        $offers = $this->availableRidesFor($user)->map(function (Ride $r) use ($user, $now) {
            $key = 'offer:'.$r->id.':'.$user->id;
            if (Cache::has('declined:'.$r->id.':'.$user->id)) {
                return null;
            }
            // The offer window repeats: a captain who was away for a minute gets the next offer
            // instead of the ride going invisible to him for fifteen.
            Cache::add($key, $now, self::OFFER_SECONDS);
            $r->offer_left = max(0, self::OFFER_SECONDS - ($now - (int) Cache::get($key, $now)));

            return $r->offer_left > 0 ? $r : null;
        })->filter()->values();

        $requests = $offers->map(fn (Ride $r) => [
            'id' => $r->id,
            'offer_left' => $r->offer_left,
            'passenger' => $r->user?->name,
            /* How earlier captains rated this rider, so the captain knows who he is taking before he
               accepts. His phone number stays hidden until the ride is his. */
            'passenger_rating' => $r->user ? round((float) Ride::where('user_id', $r->user->id)->whereNotNull('rider_rating')->avg('rider_rating'), 1) : null,
            'pickup_point' => $r->pickup_point,
            'dropoff_point' => $r->dropoff_point,
            'pickup' => $r->pickup_lat !== null ? [(float) $r->pickup_lat, (float) $r->pickup_lng] : null,
            'dropoff' => $r->dropoff_lat !== null ? [(float) $r->dropoff_lat, (float) $r->dropoff_lng] : null,
            'distance_km' => (float) $r->distance_km,
            'fare_egp' => (float) $r->fare_egp,
            'offer_egp' => $r->offered_fare_egp !== null ? (float) $r->offered_fare_egp : null,
            'quoted_egp' => $r->offered_fare_egp !== null ? (float) $r->fare_egp : null,
            'earnings_egp' => $r->expected_earnings,
            'type' => config('waygo.ride_types')[$r->ride_type]['label'] ?? null,
            'payment' => $r->payment_method,
            'pickup_distance_km' => $r->pickup_distance_km,
            'created_at' => $r->created_at?->toIso8601String(),
            'age' => \App\Support\Digits::ago($r->created_at),
        ])->values();

        return response()->json([
            'online' => (bool) $user->is_online,
            'live' => $user->isLive(),
            'requests' => $requests,
        ]);
    }

    /** Saves the captain's live location. */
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

        /* A demo captain is a fixture, not a person: the seeded account has no uploaded photo, so
           a walkthrough that switched him off could never switch him back on. A real captain
           still has to show a face before he takes riders. */
        if ($data['online'] && ! $user->avatar_path && ! $user->is_demo) {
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

    /* A GET must not write. The demo world used to advance on every read of this payload, so
       opening the admin map moved rides and users around. It advances only when asked to. */
    private function fleetPayload(bool $advance = false): Collection
    {
        if ($advance && $this->demoOn() && ! app()->environment('production')) {
            app(DemoWorld::class)->tick();
        }

        $busy = Ride::where('status', 'accepted')->whereNotNull('driver_id')->pluck('driver_id')->flip();
        // The running trip of each busy captain: who rides, and from where to where.
        $running = Ride::with('user:id,name')->where('status', 'accepted')->whereNotNull('driver_id')
            ->orderBy('id')->get()->keyBy('driver_id');

        return User::where('role', 'driver')
            ->where('verification_status', 'approved')
            ->when(! $this->demoOn(), fn ($q) => $q->where('is_demo', false))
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
                'trip' => ($r = $running->get($d->id)) ? [
                    'rider' => $r->user?->name,
                    'stage_label' => $r->stage_label,
                    'from' => $r->pickup_point,
                    'to' => $r->dropoff_point,
                    'passengers' => 1,
                ] : null,
            ])->values();
    }

    /** The live position of every captain, for the admin map. */
    public function fleetLocations(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403);

        return response()->json($this->fleetPayload());
    }

    /** The demo world advances here and only here: an explicit POST from the admin screen. */
    public function demoTick(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403);

        return response()->json($this->fleetPayload(true));
    }

    /** One call for the live admin map: KPIs + fleet + latest incoming requests. */
    public function opsSnapshot(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403);

        $demoOn = $this->demoOn();
        $rate = (float) PlatformSetting::current()->commission_rate;
        $scope = fn ($q) => $demoOn ? $q : $q->where('is_demo', false);

        // Passengers currently waiting for / being picked up by a captain (shown as person markers).
        $waiting = $scope(Ride::with('user:id,name,current_lat,current_lng,location_updated_at')->whereIn('status', ['pending', 'accepted']))
            ->whereNotNull('pickup_lat')->latest()->limit(80)->get()
            ->map(function (Ride $r) {
                $u = $r->user;
                // A passenger who shares GPS during the trip is drawn at the live position; otherwise at the pickup point.
                $live = $u !== null && $u->current_lat !== null && (bool) $u->location_updated_at?->gt(now()->subMinutes(2));

                return [
                    'id' => $r->id,
                    'name' => $u?->name,
                    'lat' => $live ? (float) $u->current_lat : (float) $r->pickup_lat,
                    'lng' => $live ? (float) $u->current_lng : (float) $r->pickup_lng,
                    'live' => $live,
                    'stage' => $r->stage,
                    'stage_label' => $r->stage_label,
                    'pickup_point' => $r->pickup_point,
                    'dropoff_point' => $r->dropoff_point,
                ];
            })->values();

        // Road routes of active rides (pickup to drop-off), cached per ride. At most 3 new OSRM lookups per call.
        $budget = 3;
        $routes = $scope(Ride::whereIn('status', ['pending', 'accepted']))
            ->whereNotNull('pickup_lat')->whereNotNull('dropoff_lat')->latest()->limit(15)->get()
            ->map(function (Ride $r) use (&$budget) {
                $key = 'waygo.ride_geom.' . $r->id;
                $geometry = Cache::get($key);
                if ($geometry === null && $budget > 0) {
                    $budget--;
                    $route = $this->router->route((float) $r->pickup_lat, (float) $r->pickup_lng, (float) $r->dropoff_lat, (float) $r->dropoff_lng);
                    $geometry = $route['ok'] ? ($route['geometry'] ?? null) : null;
                    if ($geometry) {
                        Cache::put($key, $geometry, now()->addHours(12));
                    }
                }

                return $geometry ? ['id' => $r->id, 'stage' => $r->stage, 'geometry' => $geometry] : null;
            })->filter()->values();

        // Latest completed rides = money in (fare) and money out (captain share + platform fee).
        $money = $scope(Ride::with(['user:id,name', 'driver:id,name'])->where('status', 'completed'))
            ->latest('completed_at')->limit(8)->get()
            ->map(function (Ride $r) use ($rate) {
                $fare = (float) $r->fare_egp;
                $fee = $r->platform_fee_egp !== null ? (float) $r->platform_fee_egp : round($fare * $rate / 100, 2);
                $earn = $r->driver_earnings_egp !== null ? (float) $r->driver_earnings_egp : round($fare - $fee, 2);

                return [
                    'id' => $r->id,
                    'passenger' => $r->user?->name,
                    'driver' => $r->driver?->name,
                    'fare' => $fare,
                    'fee' => $fee,
                    'earnings' => $earn,
                    'at' => \App\Support\Digits::ago($r->completed_at ?? $r->updated_at),
                ];
            })->values();

        return response()->json([
            'demo_mode' => $demoOn,
            'stats' => $this->opsStats(),
            'fleet' => $this->fleetPayload(),
            'passengers' => $waiting,
            'routes' => $routes,
            'money' => $money,
            'incoming' => $scope(Ride::with('user:id,name')->where('status', 'pending'))->latest()->limit(6)->get()
                ->map(fn (Ride $r) => [
                    'id' => $r->id,
                    'city' => $r->city_label,
                    'passenger' => $r->user?->name,
                    'pickup_point' => $r->pickup_point,
                    'fare_egp' => (float) $r->fare_egp,
                    'age' => \App\Support\Digits::ago($r->created_at),
                ])->values(),
            'generated_at' => now()->toIso8601String(),
        ]);
    }

    /** Passenger map: live captains in the passenger's city (no private data, first name only). */
    public function nearbyCaptains(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'passenger', 403);

        /* Being a demo ACCOUNT is not the same as the demo world being on. A seeded rider used to
           see the whole demo fleet on an empty map while the admin toggle was off. */
        $showDemo = $this->demoOn();
        $busy = Ride::where('status', 'accepted')->whereNotNull('driver_id')->pluck('driver_id')->flip();

        $captains = User::liveDrivers()
            ->when($user->city, fn ($q) => $q->where('city', $user->city))
            ->when(! $showDemo, fn ($q) => $q->where('is_demo', false))
            ->whereNotNull('current_lat')->whereNotNull('current_lng')
            ->limit(150)
            ->get(['id', 'name', 'current_lat', 'current_lng', 'heading', 'vehicle_details', 'vehicle_type'])
            ->map(fn (User $d) => [
                'id' => $d->id,
                // The whole name, not its first word: "city captain" became "captain" on the map.
                'name' => trim((string) $d->name) ?: 'كابتن',
                'lat' => (float) $d->current_lat,
                'lng' => (float) $d->current_lng,
                'heading' => $d->heading,
                'vehicle' => $d->vehicle_details,
                'vehicle_type' => $d->vehicle_type,
                'online' => true,
                'busy' => $busy->has($d->id),
            ])->values();

        return response()->json($captains);
    }

    /** Saves the pricing settings. */
    public function updatePricing(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $types = array_keys((array) config('waygo.ride_types', []));
        $rules = [
            'commission_rate' => ['required', 'numeric', 'min:1', 'max:30'],
            'cancellation_fee_egp' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'intercity_base_egp' => ['sometimes', 'numeric', 'min:0', 'max:5000'],
            'intercity_per_km_egp' => ['sometimes', 'numeric', 'min:0', 'max:200'],
        ];
        foreach ($types as $type) {
            $rules["cards.$type.opening"] = ['required', 'numeric', 'min:0', 'max:500'];
            $rules["cards.$type.per_km"] = ['required', 'numeric', 'min:0', 'max:200'];
            $rules["cards.$type.minimum"] = ['required', 'numeric', 'min:0', 'max:1000'];
        }
        $data = $request->validate($rules);

        $settings = PlatformSetting::current();
        $cards = $settings->cards();
        foreach ($types as $type) {
            $cards[$type] = [
                'opening' => round((float) $data['cards'][$type]['opening'], 2),
                'per_km' => round((float) $data['cards'][$type]['per_km'], 2),
                'minimum' => round((float) $data['cards'][$type]['minimum'], 2),
            ];
        }
        unset($data['cards']);
        /* The three old columns stay in step with the economy card: older screens and reports
           read them, and they must never tell a different price from the one being charged. */
        $data['city_fare_cards'] = $cards;
        $data['base_fare_egp'] = $cards['economy']['opening'] ?? 0;
        $data['per_km_egp'] = $cards['economy']['per_km'] ?? 0;
        $data['minimum_fare_egp'] = $cards['economy']['minimum'] ?? 0;
        $settings->update($data);

        return back()->with('success', __('التسعير اتحدّث، وهيتطبق على الطلبات الجديدة.'));
    }

    /** Approves a captain's account. */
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
            return back()->withErrors(['approval' => 'مش هينفع نعتمد الكابتن. ناقص: ' . implode('، ', $missing) . '. يرجى مطالبة الكابتن بتحميل المستندات من صفحة الحساب.']);
        }

        $driver->forceFill(['verification_status' => 'approved'])->save();
        $driver->notify(new RideEvent('driver_approved', 'تم اعتماد حسابك', 'يمكنك الآن بدء استقبال الطلبات من لوحة الكابتن.', null, 'Your account is approved', 'You can start receiving requests from the captain console.'));

        return back()->with('success', __('تم اعتماد حساب الكابتن بنجاح.'));
    }

    /** Rejects a captain's documents. */
    public function rejectDriver(int $id)
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        $driver = User::where('role', 'driver')->findOrFail($id);
        $driver->forceFill(['verification_status' => 'rejected', 'is_online' => false])->save();
        $driver->notify(new RideEvent('driver_rejected', 'تعذر اعتماد حسابك', 'راجع بياناتك ومستنداتك من صفحة الحساب ثم تواصل مع الإدارة.', null, 'Your account was not approved', 'Check your details and documents on the account page, then contact support.'));

        return back()->with('success', __('تم رفض طلب الكابتن.'));
    }

    /** One of the captain's document pictures. */
    public function driverDocument(User $driver, string $side)
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        abort_unless($driver->role === 'driver', 404);
        $column = match ($side) {'front' => 'id_front_path', 'back' => 'id_back_path', 'license' => 'license_document_path', 'avatar' => 'avatar_path', default => abort(404)};
        $path = $driver->{$column};
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        // Inline so the admin can review the image in a tab; never publicly reachable.
        return Storage::disk('local')->response($path);
    }

    /** The active zones. */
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

            /* His payments log keeps the last week and nothing older: a week after a ride ends its
               row leaves the log on its own, so nothing has to be tidied up by hand. The ride and
               its receipt stay in the database — this is the log on the page, not the record. */
            $since = now()->subDays(7);

            return view('pages.wallet', [
                'mode' => 'passenger',
                'balance' => (float) $user->wallet_balance_egp,
                'history' => $user->rides()->whereIn('status', ['completed', 'cancelled'])
                    ->where(function ($q) use ($since) {
                        $q->where('completed_at', '>=', $since)
                            ->orWhere('cancelled_at', '>=', $since)
                            /* A row with neither stamp yet still belongs to the week it was made in. */
                            ->orWhere(fn ($q2) => $q2->whereNull('completed_at')->whereNull('cancelled_at')->where('created_at', '>=', $since));
                    })
                    ->latest()->take(30)->get(),
                'logSince' => $since,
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
                'rating_avg' => $user->drivenRides()->whereNotNull('driver_rating')->avg('driver_rating'),
                'rating_count' => $user->drivenRides()->whereNotNull('driver_rating')->count(),
                'history' => $user->drivenRides()->whereIn('status', ['completed', 'cancelled'])->latest()->take(30)->get(),
                'gross' => (clone $completed)->sum('fare_egp'),
                'commission' => (clone $completed)->sum('platform_fee_egp'),
                'net' => (clone $completed)->sum('driver_earnings_egp'),
                'trips' => (clone $completed)->latest('completed_at')->take(20)->get(),
            ]);
        }

        abort(403);
    }
}
