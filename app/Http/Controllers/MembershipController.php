<?php

namespace App\Http\Controllers;

use App\Models\MembershipCard;
use App\Models\PlatformSetting;
use App\Services\MembershipService;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Annual membership card: join (simulated payment), see stamps and the fee discount. */
class MembershipController extends Controller
{
    public function __construct(private MembershipService $membership, private PaymentService $payments)
    {
    }

    public function show(Request $request): View
    {
        $card = MembershipCard::where('user_id', $request->user()->id)->first();

        return view('membership.card', [
            'card' => $card,
            'active' => $card?->isActive() ?? false,
            'settings' => PlatformSetting::current(),
            'stampsNeeded' => MembershipService::STAMPS_FOR_FREE_RIDE,
        ]);
    }

    /**
     * Buying a ride package goes through the same simulated payment line as a ride or a wallet top-up:
     * the checkout is simulated, the receipt is real, and nothing is deducted from the rider.
     */
    public function buyPackage(Request $request, string $key)
    {
        $packages = config('waygo.packages', []);
        abort_unless(isset($packages[$key]), 404);

        $method = (string) $request->input('method', 'card');
        abort_unless(array_key_exists($method, config('payments.methods')), 422);

        $tx = $this->payments->create($request->user(), 'package', $method, (float) $packages[$key]['price']);

        return redirect()->route('pay.show', $tx->reference);
    }

    public function join(Request $request)
    {
        $settings = PlatformSetting::current();
        $price = (float) ($settings->membership_price_egp ?? 150);

        $tx = $this->payments->create($request->user(), 'membership', 'card', $price);

        return redirect()->route('pay.show', $tx->reference);
    }
}
