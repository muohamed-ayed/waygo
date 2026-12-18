<?php

namespace App\Http\Controllers;

use App\Models\PromoCode;
use Illuminate\Http\Request;

/** Admin management of promo / discount codes. */
class PromoController extends Controller
{
    /** Creates a promo code. */
    public function store(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate([
            'code' => ['required', 'alpha_dash', 'max:32'],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'numeric', 'min:1', 'max:100'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);
        if ($data['type'] === 'percent' && $data['value'] > 90) {
            return back()->withErrors(['promo' => __('الخصم الأقصى 90%.')]);
        }

        PromoCode::updateOrCreate(
            ['code' => strtoupper($data['code'])],
            [
                'type' => $data['type'],
                'value' => $data['value'],
                'max_uses' => $data['max_uses'] ?? null,
                'expires_at' => $data['expires_at'] ?? null,
                'is_active' => true,
            ]
        );

        return back()->with('success', __('تم حفظ كود الخصم.'));
    }

    /** Switches a promo code on or off. */
    public function toggle(Request $request, PromoCode $promo)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $promo->update(['is_active' => ! $promo->is_active]);

        return back()->with('success', __('تم تحديث حالة الكود.'));
    }
}
