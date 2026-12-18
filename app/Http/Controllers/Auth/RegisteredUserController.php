<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Station;
use App\Models\User;
use App\Support\VehicleClass;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /** Captain kind => the station kind its home station must have (city captains have none). */
    private const STATION_KIND = ['centers_station' => 'center', 'villages_station' => 'village'];

    /** Shows the sign-up form. */
    public function create(): View
    {
        return view('auth.register', [
            'centerStations' => $this->stationsOfKind('center'),
            'villageStations' => $this->stationsOfKind('village'),
        ]);
    }

    /** Active stations of one kind (Balat is a village station like the others). */
    private function stationsOfKind(string $kind)
    {
        return Station::active()->where('kind', $kind)
            ->orderBy('city')->orderBy('sort_order')->orderBy('name_ar')->get();
    }

    /** Creates the account and signs the user in. */
    public function store(Request $request): RedirectResponse
    {
        $isDriver = $request->role === 'driver';

        $request->merge(['phone' => \App\Support\Phone::normalize($request->input('phone'))]);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', Rules\Password::defaults()],
            'role' => ['required', 'string', 'in:passenger,driver'],
            /* One form, one field. The account type decides whether the age is checked: a rider is
               every segment of society, families and children included, so the rider path has no
               18+ rule at all. Whoever drives has to be an adult. */
            'date_of_birth' => $isDriver
                ? ['required', 'date', 'before:18 years ago']
                : ['nullable', 'date'],
            'city' => ['required', 'string', \App\Support\Cities::rule()],
            'phone' => ['required', 'string', 'regex:/^01[0125][0-9]{8}$/', 'unique:users,phone'],
        ];

        if ($isDriver) {
            $rules['national_id'] = ['required', 'digits:14', 'unique:users,national_id'];
            $rules['driving_license'] = ['required', 'string', 'max:50'];
            $rules['vehicle_details'] = ['required', 'string', 'max:150'];
            $rules['captain_kind'] = ['required', 'in:city,centers_station,villages_station'];
            if ($request->captain_kind === 'city') {
                $rules['vehicle_type'] = ['required', 'in:car,scooter,motorcycle'];
            } elseif (isset(self::STATION_KIND[$request->captain_kind])) {
                // Server-side: the station has to exist, be active and be of the kind this captain works at.
                $rules['home_station_id'] = ['required', 'integer', Rule::exists('stations', 'id')
                    ->where('kind', self::STATION_KIND[$request->captain_kind])
                    ->where('is_active', true)];
                /* The car is part of the account: a turbo seats 15, a regular car seats 14, and the
                   seats are never a number he types. */
                $rules['vehicle_class'] = ['required', 'in:regular,turbo'];
            }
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

        $kind = $isDriver ? $request->captain_kind : null;
        $isStation = isset(self::STATION_KIND[$kind]);
        $vehicleType = ! $isDriver ? null : ($isStation ? 'microbus' : $request->vehicle_type);
        $vehicleClass = $isStation ? VehicleClass::normalize($request->vehicle_class) : null;
        // Seats follow the car: a station captain's come from his class, a city captain's from his type.
        $capacity = $isStation
            ? VehicleClass::seats($vehicleClass)
            : (['car' => 4, 'scooter' => 1, 'motorcycle' => 1, 'microbus' => 14][$vehicleType] ?? 0);

        $user = User::createPrivileged([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'city' => $request->city,
            'date_of_birth' => $request->date_of_birth ?: null,
            'phone' => $request->phone,
            'national_id' => $isDriver ? $request->national_id : null,
            'driving_license' => $isDriver ? $request->driving_license : null,
            'vehicle_details' => $isDriver ? $request->vehicle_details : null,
            'id_front_path' => $frontPath,
            'id_back_path' => $backPath,
            'license_document_path' => $licensePath,
            'captain_kind' => $kind,
            'vehicle_type' => $vehicleType,
            'vehicle_class' => $vehicleClass,
            'vehicle_capacity' => $capacity,
            'home_station_id' => $isStation ? (int) $request->home_station_id : null,
            'verification_status' => $isDriver ? 'pending' : 'approved',
        ]);

        event(new Registered($user));
        Auth::login($user);

        $code = PhoneVerificationController::issue($user);
        if (\App\Support\DemoMode::otpVisible($request->user())) {
            $request->session()->put('demo_otp', $code);
        }

        return redirect()->route('phone.verify');
    }
}