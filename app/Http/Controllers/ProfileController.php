<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ProfileController extends Controller
{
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
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Validate form_type first
        $formType = $request->validate([
            'form_type' => ['required', 'in:profile,documents'],
        ])['form_type'];

        if ($formType === 'profile') {
            // Validate only basic profile fields
            $data = $request->validate([
                'name' => ['required', 'string', 'max:120'],
                'phone' => ['nullable', 'string', 'regex:/^01[0125][0-9]{8}$/', 'unique:users,phone,'.$user->id],
                'city' => ['required', \App\Support\Cities::rule()],
                'avatar' => ['nullable', 'file', 'max:2048'],
            ], [
                'avatar.uploaded' => 'حجم الصورة كبير. اختار صورة أقل من 2 ميجا.',
                'avatar.max' => 'حجم الصورة كبير. اختار صورة أقل من 2 ميجا.',
                'avatar.file' => 'الملف ده مش صورة صالحة.',
                'phone.regex' => 'رقم الموبايل لازم يكون 11 رقم ويبدأ بـ 010 أو 011 أو 012 أو 015.',
                'phone.unique' => 'رقم الموبايل ده مستخدم قبل كده.',
            ]);

            if ($request->hasFile('avatar')) {
                $file = $request->file('avatar');
                $info = @getimagesize($file->getRealPath());
                $mime = is_array($info) ? ($info['mime'] ?? '') : '';
                if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                    return back()->withErrors(['avatar' => 'الصورة لازم تكون JPG أو PNG أو WEBP حقيقية.'])->withInput();
                }
                if ($user->role === 'passenger' || $user->role === 'driver' || $user->role === 'admin') {
                    $old = $user->avatar_path;
                    $path = $file->store('avatars', 'local');
                    $data['avatar_path'] = $path;
                    if ($old && $old !== $path) {
                        try { \Illuminate\Support\Facades\Storage::disk('local')->delete($old); } catch (\Throwable $e) { /* keep going */ }
                    }
                }
            }
            unset($data['avatar']);

            if ($user->role === 'driver' && $request->hasFile('avatar') === false && ! $user->avatar_path) {
                // optional at save time; approval and going online still require it
            }

            $user->update($data);
            return back()->with('success', 'تم تحديث بيانات حسابك بنجاح.');
        }

        // form_type === 'documents' - only for drivers
        if ($user->role !== 'driver') {
            abort(403, 'Only drivers can update documents.');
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

        return back()->with('success', 'تم تحديث بيانات حسابك بنجاح.');
    }

    /** Serve an uploaded profile photo from the private disk to signed-in users. */
    public function avatar(\App\Models\User $user)
    {
        abort_unless($user->avatar_path, 404);
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        abort_unless($disk->exists($user->avatar_path), 404);

        return $disk->response($user->avatar_path, null, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
