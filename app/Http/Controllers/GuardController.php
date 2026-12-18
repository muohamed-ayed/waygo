<?php
/** The desert-road guard screens: planning a shared journey, its checkpoints and its live state. */

namespace App\Http\Controllers;

use App\Models\DesertJourney;
use App\Models\User;
use App\Services\GuardService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuardController extends Controller
{
    /** Wires the guard service. */
    public function __construct(private GuardService $guard)
    {
    }

    /** The journeys this user is allowed to see. */
    private function scoped(User $user)
    {
        $q = DesertJourney::with(['user:id,name', 'driver:id,name', 'checkpoints'])->latest('id');
        if ($user->role === 'driver') {
            return $q->where('driver_id', $user->id);
        }
        if ($user->role === 'passenger') {
            return $q->where('user_id', $user->id);
        }
        if (! app(\App\Services\DemoWorld::class)->on()) {
            $q->where('is_demo', false);
        }

        return $q;
    }

    /** The guard page. */
    public function index(Request $request): View
    {
        $user = $request->user();
        $plans = [];
        foreach (array_keys(config('oasis_guard.corridors')) as $slug) {
            $p = $this->guard->plan($slug);
            if ($p) {
                $plans[$slug] = ['distance_km' => round($p['distance_m'] / 1000), 'duration_min' => (int) round($p['duration_s'] / 60), 'stops' => count($p['points']), 'route_ok' => $p['route_ok'], 'coords' => $p['coords'], 'points' => $p['points']];
            }
        }
        $journeys = $this->scoped($user)->limit(30)->get();
        $captains = $user->role === 'admin'
            ? User::where('role', 'driver')->where('verification_status', 'approved')->where('is_demo', false)->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('guard.index', ['corridors' => config('oasis_guard.corridors'), 'plans' => $plans, 'journeys' => $journeys, 'captains' => $captains, 'user' => $user]);
    }

    /** The journeys as JSON, for the live refresh. */
    public function data(Request $request): JsonResponse
    {
        $out = $this->scoped($request->user())->limit(30)->get()->map(fn ($j) => $this->guard->payload($j))->values();
        if ($request->user()->role === 'admin') {
            $this->guard->tickDemo();
        }

        return response()->json(['journeys' => $out]);
    }

    /** Starts a new desert journey. */
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'passenger', 403);
        $data = $request->validate([
            'corridor' => ['required', 'in:' . implode(',', array_keys(config('oasis_guard.corridors')))],
            'depart_at' => ['required', 'date'],
        ]);
        $this->guard->create($request->user(), $data['corridor'], Carbon::parse($data['depart_at'], 'Africa/Cairo')->utc());

        return redirect()->route('guard.index')->with('guard_ok', __('وصل طلب الرحلة الصحراوية. بعد تعيين كابتن تقدر تشارك الرابط مع أهلك.'));
    }

    /** Checks a journey in, or closes it. */
    public function update(Request $request, DesertJourney $journey): RedirectResponse
    {
        $user = $request->user();
        $action = $request->validate(['action' => ['required', 'in:assign,start,checkin,cancel,stall,resume']])['action'];

        if ($action === 'cancel') {
            abort_unless(($user->role === 'passenger' && $journey->user_id === $user->id) || $user->role === 'admin', 403);
            abort_unless($journey->status === 'requested', 422);
            $journey->update(['status' => 'cancelled']);

            return back();
        }
        if ($action === 'assign') {
            abort_unless($user->role === 'admin', 403);
            $data = $request->validate(['driver_id' => ['required', 'integer']]);
            abort_unless(User::where('id', $data['driver_id'])->where('role', 'driver')->where('verification_status', 'approved')->exists(), 422);
            $journey->update(['driver_id' => $data['driver_id']]);

            return back();
        }
        abort_unless(($user->role === 'driver' && $journey->driver_id === $user->id) || $user->role === 'admin', 403);
        if ($action === 'start') {
            abort_unless($journey->status === 'requested' && $journey->driver_id, 422);
            $this->guard->start($journey);
        } elseif ($action === 'checkin') {
            abort_unless($journey->status === 'active', 422);
            $this->guard->checkIn($journey);
            $journey->update(['stalled' => false]);
        } elseif ($action === 'stall' || $action === 'resume') {
            abort_unless($user->role === 'admin' && $journey->is_demo && $journey->status === 'active', 403);
            $journey->update(['stalled' => $action === 'stall']);
        }

        return back();
    }

    /** The public page of a shared journey. */
    public function share(string $token): View
    {
        DesertJourney::where('token', $token)->firstOrFail();

        return view('guard.share', ['token' => $token]);
    }

    /** The shared journey as JSON. */
    public function shareData(string $token): JsonResponse
    {
        $j = DesertJourney::where('token', $token)->firstOrFail();
        $p = $this->guard->payload($j);
        unset($p['id'], $p['token']);

        return response()->json($p);
    }
}
