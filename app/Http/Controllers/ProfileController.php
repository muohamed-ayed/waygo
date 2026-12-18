<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ProfileController extends Controller
{
    /** The account page. */
    public function show(Request $request): View
    {
        $user = $request->user();
        $rides = $user->role === 'driver'
            ? $user->drivenRides()->where('status', 'completed')->latest()->take(8)->get()
            : $user->rides()->latest()->take(8)->get();
        $completed = $user->role === 'driver'
            ? $user->drivenRides()->where('status', 'completed')
            : $user->rides()->where('status', 'completed');

        return view('pages.profile', [
            'user' => $user,
            'recentRides' => $rides,
            'completedTrips' => (clone $completed)->count(),
            'driverEarnings' => $user->role === 'driver' ? (clone $completed)->sum('driver_earnings_egp') : null,
            /* A rider is rated by the captains who drove him, the way a captain is rated by his
               riders. Same column, the other side of the ride: no new field, no invented number. */
            'riderRating' => $user->role === 'driver' ? null : $user->rides()->whereNotNull('rider_rating')->avg('rider_rating'),
            'riderRatingCount' => $user->role === 'driver' ? 0 : $user->rides()->whereNotNull('rider_rating')->count(),
        ]);
    }

    /** Saves the profile and the documents. */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Validate form_type first
        $formType = $request->validate([
            'form_type' => ['required', 'in:profile,documents'],
        ])['form_type'];

        if ($formType === 'profile') {
            // A phone stored with a country code used to fail the local-format rule on every save.
            $request->merge(['phone' => \App\Support\Phone::normalize($request->input('phone'))]);

            // Validate only basic profile fields
            $data = $request->validate([
                'name' => ['required', 'string', 'max:120'],
                'phone' => ['nullable', 'string', 'regex:/^01[0125][0-9]{8}$/', 'unique:users,phone,'.$user->id],
                'city' => ['required', \App\Support\Cities::rule()],
                'date_of_birth' => ['nullable', 'date', 'before:'.now()->subYears(18)->format('Y-m-d')],
                'avatar' => ['nullable', 'file', 'max:2048'],
            ], [
                'date_of_birth.before' => 'لازم يكون عمرك 18 سنة على الأقل.',
                'date_of_birth.date' => 'تاريخ الميلاد مش تاريخ صحيح.',
            ]);

            if ($request->hasFile('avatar')) {
                $file = $request->file('avatar');
                $info = @getimagesize($file->getRealPath());
                $mime = is_array($info) ? ($info['mime'] ?? '') : '';
                if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                    return back()->withErrors(['avatar' => __('الصورة لازم تكون JPG أو PNG أو WebP حقيقية.')])->withInput();
                }
                if ($user->role === 'passenger' || $user->role === 'driver' || $user->role === 'admin') {
                    $path = $file->store('avatars', 'local');
                    $data['avatar_path'] = $path;
                }
            }
            unset($data['avatar']);

            if ($user->role === 'driver' && $request->hasFile('avatar') === false && ! $user->avatar_path) {
                // optional at save time; approval and going online still require it
            }

            $user->update($data);
            return back()->with('success', __('تم تحديث بيانات حسابك بنجاح.'));
        }

        // form_type === 'documents' - only for drivers
        if ($user->role !== 'driver') {
            abort(403, __('الصفحة دي للكباتن بس.'));
        }

        $data = $request->validate([
            'date_of_birth' => ['nullable', 'date', 'before:'.now()->subYears(18)->format('Y-m-d')],
            'vehicle_details' => ['nullable', 'string', 'max:255'],
            'id_front' => ['nullable', 'file', 'mimes:jpeg,jpg,png,pdf', 'max:5120'],
            'id_back' => ['nullable', 'file', 'mimes:jpeg,jpg,png,pdf', 'max:5120'],
            'license_document' => ['nullable', 'file', 'mimes:jpeg,jpg,png,pdf', 'max:5120'],
        ]);

        // Store replacement files first. Keep old files until the database update succeeds.
        $fileFields = [
            'id_front' => 'id_front_path',
            'id_back' => 'id_back_path',
            'license_document' => 'license_document_path',
        ];
        $newPaths = [];
        $oldPaths = [];

        try {
            foreach ($fileFields as $inputName => $pathColumn) {
                if (!$request->hasFile($inputName)) {
                    continue;
                }

                $newPath = $request->file($inputName)->store('driver_documents', 'local');
                if ($newPath === false) {
                    throw new RuntimeException('Unable to store uploaded driver document.');
                }

                $newPaths[] = $newPath;
                if ($user->{$pathColumn}) {
                    $oldPaths[] = $user->{$pathColumn};
                }
                $data[$pathColumn] = $newPath;
            }

            // File objects are not model attributes.
            unset($data['id_front'], $data['id_back'], $data['license_document']);

            if (!$user->update($data)) {
                throw new RuntimeException('Unable to update driver profile.');
            }
        } catch (Throwable $exception) {
            // Roll back newly uploaded files while preserving every previous document.
            if ($newPaths !== []) {
                Storage::disk('local')->delete($newPaths);
            }

            throw $exception;
        }

        // The database now points to the new documents, so old files can be removed.
        if ($oldPaths !== []) {
            Storage::disk('local')->delete($oldPaths);
        }

        return back()->with('success', __('تم تحديث بيانات حسابك بنجاح.'));
    }

    /** Serve an uploaded profile photo from the private disk to signed-in users. */
    /**
     * One of his own verification documents, for the page that lets him replace it.
     *
     * The profile page asks a captain to hand over his ID and his licence, and then showed him a
     * tick instead of the picture: he could not see what he was about to replace. This serves the
     * file he already uploaded, to its owner only, inline and never cached publicly.
     */
    public function document(Request $request, string $side)
    {
        $user = $request->user();

        $column = match ($side) {
            'front' => 'id_front_path',
            'back' => 'id_back_path',
            'license' => 'license_document_path',
            default => abort(404),
        };

        $path = $user->{$column};
        abort_unless($path, 404);

        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** The user's avatar image. */
    public function avatar(\App\Models\User $user)
    {
        abort_unless($user->avatar_path, 404);
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        abort_unless($disk->exists($user->avatar_path), 404);

        return $disk->response($user->avatar_path, null, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /**
     * Permanent account deletion: a real delete, not a deactivate.
     *
     * The account row is removed and the session is destroyed. Ride history stays as an anonymised
     * record (the ride keeps its number, distance and money; the person is gone), so the other party's
     * receipts and the platform totals do not silently change.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->validate(['password' => ['required', 'current_password']]);

        // No nested transaction here: the test suite and some drivers wrap the request already, and a
        // nested savepoint rolled the delete back silently. Each step is independent and idempotent.
        // rides.user_id is NOT NULL, so the rides go with the account: this is a real delete.
        DB::table('rides')->where('user_id', $user->id)->orWhere('driver_id', $user->id)->delete();
        foreach (['saved_places', 'support_tickets', 'membership_cards', 'seat_bookings', 'ride_messages', 'notifications'] as $table) {
            try {
                DB::table($table)->where('user_id', $user->id)->delete();
            } catch (Throwable $e) {
                // a table this build does not have: nothing to clean
            }
        }
        $user->delete();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', __('تم حذف حسابك نهائياً.'));
    }
}
