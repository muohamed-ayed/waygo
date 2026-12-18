<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Sign in with a phone number and a one-time code.
 *
 * DEMO DELIVERY: no SMS provider is connected, so while WAYGO_DEMO_OTP is true the code is
 * shown on the screen. The behaviour is real: the code is random per attempt, stored only as
 * a hash, expires after five minutes, allows five tries and is checked against what was issued.
 */
class PhoneLoginController extends Controller
{
    private const TTL_MINUTES = 5;
    private const MAX_TRIES = 5;

    /** Shows the phone sign-in form. */
    public function create(): View
    {
        return view('auth.login-phone');
    }

    /** Sends a login code to the phone. */
    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:20']]);
        $phone = $this->normalise($data['phone']);

        $user = User::where('phone', $phone)->first();
        if (! $user) {
            return back()->withInput()->withErrors(['phone' => __('مفيش حساب بالرقم ده. أنشئ حساب جديد الأول.')]);
        }

        $this->issue($request, $phone);

        return redirect()->route('login.phone.code');
    }

    /** Shows the code entry form. */
    public function showCode(Request $request): View|RedirectResponse
    {
        $phone = $request->session()->get('phone_login');
        if (! $phone || ! Cache::has($this->key($phone))) {
            return redirect()->route('login.form');
        }

        return view('auth.login-code', [
            'phone' => $phone,
            'demoCode' => $this->demoOtpVisible($request) ? $request->session()->get('phone_login_demo') : null,
            'seconds' => max(0, 30 - (now()->timestamp - Cache::get($this->key($phone))['issued_at'])),
        ]);
    }

    /** Checks the code and signs the user in. */
    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $phone = $request->session()->get('phone_login');
        $slot = $phone ? Cache::get($this->key($phone)) : null;

        if (! $slot) {
            return redirect()->route('login.form')->withErrors(['phone' => __('انتهت صلاحية الكود. اطلب كود جديد.')]);
        }
        if ($slot['tries'] >= self::MAX_TRIES) {
            return back()->withErrors(['code' => __('جربت أكتر من اللازم. اطلب كود جديد.')]);
        }
        if (! Hash::check($data['code'], $slot['hash'])) {
            $slot['tries']++;
            Cache::put($this->key($phone), $slot, now()->addMinutes(self::TTL_MINUTES));

            return back()->withErrors(['code' => __('الكود غلط. جرّب تاني.')]);
        }

        $user = User::where('phone', $phone)->first();
        Cache::forget($this->key($phone));
        $request->session()->forget(['phone_login', 'phone_login_demo']);
        if (! $user) {
            return redirect()->route('login.form');
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        if ($user->role === 'admin') {
            return redirect()->intended(route('admin.dashboard', absolute: false));
        }
        if ($user->role === 'driver') {
            return redirect()->intended(route($user->homeRouteName(), absolute: false));
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /** Sends the login code again. */
    public function resend(Request $request): RedirectResponse
    {
        $phone = $request->session()->get('phone_login');
        if (! $phone) {
            return redirect()->route('login.form');
        }
        $slot = Cache::get($this->key($phone));
        if ($slot && now()->timestamp - $slot['issued_at'] < 30) {
            return back();
        }
        $this->issue($request, $phone);

        return back();
    }

    /** Creates and sends a login code for the phone. */
    private function issue(Request $request, string $phone): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put($this->key($phone), [
            'hash' => Hash::make($code),
            'tries' => 0,
            'issued_at' => now()->timestamp,
        ], now()->addMinutes(self::TTL_MINUTES));
        $request->session()->put('phone_login', $phone);
        // Only a demo account has its code printed on the screen, and never in production.
        // issue() only receives the phone number, so the account is looked up here.
        if (\App\Support\DemoMode::otpVisible(\App\Models\User::where('phone', $phone)->first())) {
            $request->session()->put('phone_login_demo', $code);
        }
    }

    /** The cache key a phone's login code is stored under. */
    private function key(string $phone): string
    {
        return 'waygo.phone-login.' . $phone;
    }

    /** Arabic-Indic digits and spaces are accepted; the stored format is plain 01xxxxxxxxx. */
    private function normalise(string $raw): string
    {
        $map = ['0' => '0', '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6', '7' => '7', '8' => '8', '9' => '9'];

        return preg_replace('/\D+/', '', strtr($raw, $map));
    }

    /** The code is printed on screen only for a demo account outside production. */
    private function demoOtpVisible(\Illuminate\Http\Request $request): bool
    {
        return \App\Support\DemoMode::otpVisible($request->user());
    }
}
