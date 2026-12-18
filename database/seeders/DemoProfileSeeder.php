<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\VehiclePhoto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * The demo accounts' own pictures: a neutral avatar for each one, the four vehicle photos the
 * admin reviews, and a date of birth.
 *
 * The demo captains used to wear stock portraits of strangers, and their vehicle page showed four
 * empty slots: a walkthrough of "my vehicle" looked like a screen nobody had finished. The avatars
 * here are drawn silhouettes with no face on them, so no demo account looks like a real person,
 * and the vehicle photos are a white microbus from Wikimedia Commons (credited in
 * public/images/CREDITS.md).
 *
 * Runs on a fresh seed and again from the migration that fixes an install which was seeded before,
 * so the same pictures land either way.
 */
class DemoProfileSeeder extends Seeder
{
    /** email => avatar file under public/images/demo. */
    public const AVATARS = [
        'admin@waygo.test' => 'avatar-2.jpg',
        'rider@waygo.test' => 'avatar-1.jpg',
        'rider2@waygo.test' => 'avatar-3.jpg',
        'rider3@waygo.test' => 'avatar-5.jpg',
        'city@waygo.test' => 'avatar-4.jpg',
        'centers@waygo.test' => 'avatar-1.jpg',
        'centers-dakhla-farafra@waygo.test' => 'avatar-2.jpg',
        'centers-kharga-farafra@waygo.test' => 'avatar-3.jpg',
        'centers-kharga-paris@waygo.test' => 'avatar-4.jpg',
        'villages@waygo.test' => 'avatar-5.jpg',
        'economy@waygo.test' => 'avatar-2.jpg',
        'comfort@waygo.test' => 'avatar-3.jpg',
        'xl@waygo.test' => 'avatar-4.jpg',
        'scooter@waygo.test' => 'avatar-1.jpg',
    ];

    /** A birthday for every demo account: an empty "date of birth" is not a finished profile. */
    public const BIRTHDAYS = [
        'admin@waygo.test' => '1985-03-12',
        'rider@waygo.test' => '1999-07-21',
        'rider2@waygo.test' => '2001-01-09',
        'rider3@waygo.test' => '1997-11-30',
        'city@waygo.test' => '1990-06-18',
        'centers@waygo.test' => '1988-02-14',
        'centers-dakhla-farafra@waygo.test' => '1991-09-05',
        'centers-kharga-farafra@waygo.test' => '1986-12-02',
        'centers-kharga-paris@waygo.test' => '1993-04-27',
        'villages@waygo.test' => '1989-08-16',
        'economy@waygo.test' => '1992-10-11',
        'comfort@waygo.test' => '1994-05-23',
        'xl@waygo.test' => '1987-01-19',
        'scooter@waygo.test' => '2000-03-08',
    ];

    /** The four sides the vehicle page shows, all from one white microbus. */
    public const VEHICLE_SIDES = ['front', 'side', 'back', 'interior'];

    /** The documents the verification card asks for: a card front, a card back and a licence. */
    public const DOCUMENTS = [
        'front' => 'doc-front.jpg',
        'back' => 'doc-back.jpg',
        'license' => 'doc-licence.jpg',
    ];

    /** Gives every demo account its pictures. */
    public function run(): void
    {
        $this->avatars();
        $this->birthdays();
        $this->documents();
        $this->vehiclePhotos();
    }

    /**
     * A picture in every document slot of a demo driver.
     *
     * The profile page asks him to hand over his ID and his licence. A demo captain with three
     * empty slots showed "no file chosen" three times, which is the state the walkthrough was
     * complaining about. The pictures are drawn cards with no readable data on them: a demo, not
     * somebody's papers.
     */
    public function documents(): void
    {
        $disk = Storage::disk('local');

        $drivers = User::whereIn('email', array_keys(self::AVATARS))
            ->where('role', 'driver')
            ->get();

        $columns = ['front' => 'id_front_path', 'back' => 'id_back_path', 'license' => 'license_document_path'];

        foreach ($drivers as $driver) {
            foreach (self::DOCUMENTS as $side => $file) {
                $column = $columns[$side];
                if ($driver->{$column}) {
                    continue;
                }

                $source = public_path('images/demo/' . $file);
                if (! is_file($source)) {
                    continue;
                }

                $path = 'documents/demo-' . $driver->id . '-' . $side . '.jpg';
                $disk->put($path, file_get_contents($source));
                $driver->forceFill([$column => $path])->save();
            }
        }
    }

    /** A neutral picture on every demo account, replacing the stock portraits. */
    public function avatars(): void
    {
        $disk = Storage::disk('local');

        foreach (self::AVATARS as $email => $file) {
            $user = User::where('email', $email)->first();
            $source = public_path('images/demo/' . $file);
            if (! $user || ! is_file($source)) {
                continue;
            }

            $path = 'avatars/demo-' . preg_replace('/[^a-z0-9]+/', '-', strtolower(explode('@', $email)[0])) . '.jpg';
            $disk->put($path, file_get_contents($source));
            $user->forceFill(['avatar_path' => $path])->save();
        }
    }

    /** Sets the demo birthdays. */
    public function birthdays(): void
    {
        foreach (self::BIRTHDAYS as $email => $date) {
            User::where('email', $email)->whereNull('date_of_birth')->update(['date_of_birth' => $date]);
        }
    }

    /** The four vehicle photos, for every demo captain who works a stand. */
    public function vehiclePhotos(): void
    {
        $disk = Storage::disk('local');

        $captains = User::whereIn('email', array_keys(self::AVATARS))
            ->where('role', 'driver')
            ->where('captain_kind', 'like', '%station')
            ->get();

        foreach ($captains as $captain) {
            foreach (self::VEHICLE_SIDES as $side) {
                $source = public_path('images/vehicles/demo/' . $side . '.jpg');
                if (! is_file($source)) {
                    continue;
                }

                $path = 'vehicle-photos/' . $captain->id . '/demo-' . $side . '.jpg';
                $disk->put($path, file_get_contents($source));

                $size = @getimagesize($source);

                VehiclePhoto::updateOrCreate(
                    ['user_id' => $captain->id, 'side' => $side],
                    [
                        'path' => $path,
                        'mime_type' => 'image/jpeg',
                        'byte_size' => (int) @filesize($source),
                        'width' => $size[0] ?? null,
                        'height' => $size[1] ?? null,
                    ]
                );
            }
        }
    }
}
