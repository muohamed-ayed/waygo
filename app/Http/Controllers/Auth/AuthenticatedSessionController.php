<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /** Shows the sign-in form. */
    public function create(): View
    {
        return view('auth.login');
    }

    /** Signs the user in. */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $user = Auth::user();
        if ($user->role === 'admin') {
            return redirect()->intended(route('admin.dashboard', absolute: false));
        }
        // Each captain kind lands on its own console: a city captain on the rides screen, a
        // station captain on the intercity console (see User::homeRouteName); an old captain account with no kind is a city captain.
        if ($user->role === 'driver') {
            return redirect()->intended(route($user->homeRouteName(), absolute: false));
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /** Signs the user out. */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}