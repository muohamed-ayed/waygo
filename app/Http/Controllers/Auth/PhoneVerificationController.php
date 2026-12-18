<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Phone verification with a one-time code.
 *
 * DEMO MODE: there is no SMS gateway connected, so while WAYGO_DEMO_OTP=true the code is
 * shown on the screen. For production set WAYGO_DEMO_OTP=false and send the code from
 * issue() through a real SMS provider.
 */
class PhoneVerificationController extends Controller
{
    /** Creates and sends a verification code for the user's phone. */
    public static function issue(User $user): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $user->forceFill([
            'phone_otp_hash' => Hash::make($code),
            'phone_otp_expires_at' => now()->addMinutes(10),
            'phone_otp_attempts' => 0,
            'phone_verified_at' => null,
        ])->save();

        return $code;
    }

    /** Shows the phone verification page. */
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->phone_verified_at !== null || $user->phone_otp_hash === null) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        return view('auth.verify-phone', [
            'phone' => $user->phone,
            'demoCode' => $this->demoOtpVisible($request) ? $request->session()->get('demo_otp') : null,
        ]);
    }

    /** Checks the phone verification code. */
    public function verify(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate(['code' => ['required', 'digits:6']]);

        if ($user->phone_verified_at !== null || $user->phone_otp_hash === null) {
            return redirect()->intended(route('dashboard', absolute: false));
        }
        if ($user->phone_otp_attempts >= 5 || ! $user->phone_otp_expires_at || $user->phone_otp_expires_at->isPast()) {
            return back()->withErrors(['code' => __('الكود انتهت صلاحيته. اطلب كود جديد.')]);
        }
        if (! Hash::check($data['code'], $user->phone_otp_hash)) {
            $user->forceFill(['phone_otp_attempts' => $user->phone_otp_attempts + 1])->save();

            return back()->withErrors(['code' => __('الكود غلط. جرّب تاني.')]);
        }

        $user->forceFill(['phone_verified_at' => now(), 'phone_otp_hash' => null, 'phone_otp_expires_at' => null, 'phone_otp_attempts' => 0])->save();
        $request->session()->forget('demo_otp');

        return redirect()->intended(route('dashboard', absolute: false))->with('success', __('تم تأكيد رقم الهاتف.'));
    }

    /** Sends the verification code again. */
    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->phone_verified_at !== null) {
            return redirect()->intended(route('dashboard', absolute: false));
        }
        $code = self::issue($user);
        if (\App\Support\DemoMode::otpVisible($request->user())) {
            $request->session()->put('demo_otp', $code);
        }

        return back()->with('success', __('تم إرسال كود جديد.'));
    }

    /** The code is printed on screen only for a demo account outside production. */
    private function demoOtpVisible(\Illuminate\Http\Request $request): bool
    {
        return \App\Support\DemoMode::otpVisible($request->user());
    }
}
