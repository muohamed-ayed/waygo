<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $isDriver = $request->role === 'driver';

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => ['required', 'string', 'in:passenger,driver'],
            'accepted_terms' => ['accepted'],
            'date_of_birth' => ['required', 'date', 'before:18 years ago'],
            'city' => ['required', 'string', \App\Support\Cities::rule()],
            'phone' => ['required', 'string', 'regex:/^01[0125][0-9]{8}$/', 'unique:users,phone'],
        ];

        if ($isDriver) {
            $rules['national_id'] = ['required', 'digits:14', 'unique:users,national_id'];
            $rules['driving_license'] = ['required', 'string', 'max:50'];
            $rules['vehicle_details'] = ['required', 'string', 'max:150'];
            $rules['id_front'] = ['required', 'image', 'mimes:jpeg,png,jpg', 'max:5120'];
            $rules['id_back'] = ['required', 'image', 'mimes:jpeg,png,jpg', 'max:5120'];
            $rules['license_document'] = ['required', 'image', 'mimes:jpeg,png,jpg', 'max:5120'];
        }

        $request->validate($rules);

        $frontPath = $isDriver && $request->hasFile('id_front')
            ? $request->file('id_front')->store('verifications', 'local')
            : null;

        $backPath = $isDriver && $request->hasFile('id_back')
            ? $request->file('id_back')->store('verifications', 'local')
            : null;
        $licensePath = $isDriver && $request->hasFile('license_document')
            ? $request->file('license_document')->store('verifications', 'local')
            : null;

        $user = User::createPrivileged([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'city' => $request->city,
            'date_of_birth' => $request->date_of_birth,
            'phone' => $request->phone,
            'national_id' => $isDriver ? $request->national_id : null,
            'driving_license' => $isDriver ? $request->driving_license : null,
            'vehicle_details' => $isDriver ? $request->vehicle_details : null,
            'id_front_path' => $frontPath,
            'id_back_path' => $backPath,
            'license_document_path' => $licensePath,
            'verification_status' => $isDriver ? 'pending' : 'approved',
        ]);

        event(new Registered($user));
        Auth::login($user);

        $code = PhoneVerificationController::issue($user);
        $request->session()->put('demo_otp', $code);

        return redirect()->route('phone.verify');
    }
}