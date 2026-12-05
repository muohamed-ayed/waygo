<?php

namespace App\Http\Controllers;

use App\Models\MembershipCard;
use App\Models\PlatformSetting;
use App\Services\MembershipService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Annual membership card: join (simulated payment), see stamps and the fee discount. */
class MembershipController extends Controller
{
    public function __construct(private MembershipService $membership)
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

    public function join(Request $request)
    {
        $this->membership->issue($request->user());

        return back()->with('success', 'تم إصدار كارت العضوية. الخصم بيتطبق على رسوم الحجز في كل رحلة.');
    }
}
