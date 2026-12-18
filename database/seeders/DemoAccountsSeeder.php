<?php

namespace Database\Seeders;

use App\Models\Station;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * One ready account per role, so every screen can be demonstrated without registering.
 *
 * These are demo accounts: they are marked is_demo, pre-verified, and their password is
 * published in the handover guide. Change or delete them before a real launch.
 */
class DemoAccountsSeeder extends Seeder
{
    /* The demo password is never written here: it comes from .env through config, and a tree
       with no value gets a random one, so a published password cannot leak from the code. */
    private static ?string $password = null;

    public static function password(): string
    {
        return self::$password ??= (string) (config('waygo.demo_password') ?: \Illuminate\Support\Str::random(40));
    }

    public function run(): void
    {
        $kharga = Station::where('slug', 'kharga-regional-station')->first();
        $mut = Station::where('slug', 'mut-station')->first();
        $farafra = Station::where('slug', 'farafra-station')->first();
        $paris = Station::where('slug', 'paris-station')->first();
        $villageBoard = Station::where('slug', 'mut-villages-station')->first();

        $accounts = [
            ['email' => 'admin@waygo.test', 'name' => 'مدير WAYGO', 'role' => 'admin', 'city' => 'El Kharga', 'phone' => '01000000001', 'captain_kind' => null, 'vehicle_type' => null, 'vehicle_capacity' => 0, 'home_station_id' => null],
            ['email' => 'rider@waygo.test', 'name' => 'راكب تجريبي', 'role' => 'passenger', 'city' => 'El Kharga', 'phone' => '01000000002', 'captain_kind' => null, 'vehicle_type' => null, 'vehicle_capacity' => 0, 'home_station_id' => null],
            ['email' => 'rider2@waygo.test', 'name' => 'راكبة تجريبية', 'role' => 'passenger', 'city' => 'Dakhla', 'phone' => '01000000003', 'captain_kind' => null, 'vehicle_type' => null, 'vehicle_capacity' => 0, 'home_station_id' => null],
            ['email' => 'rider3@waygo.test', 'name' => 'راكب تجريبي 3', 'role' => 'passenger', 'city' => 'Dakhla', 'phone' => '01000000020', 'captain_kind' => null, 'vehicle_type' => null, 'vehicle_capacity' => 0, 'home_station_id' => null],
            ['email' => 'city@waygo.test', 'name' => 'كابتن المدينة', 'role' => 'driver', 'city' => 'El Kharga', 'phone' => '01000000004', 'captain_kind' => 'city', 'vehicle_type' => 'car', 'vehicle_capacity' => 4, 'home_station_id' => null],
            ['email' => 'centers@waygo.test', 'name' => 'كابتن موقف المراكز', 'role' => 'driver', 'city' => 'Dakhla', 'phone' => '01000000005', 'captain_kind' => 'centers_station', 'vehicle_type' => 'microbus', 'vehicle_class' => 'regular', 'vehicle_capacity' => 14, 'home_station_id' => $mut?->id, 'partner_station_id' => $kharga?->id],
            /* One demo captain per centre pair he named, so every direction he asked for has a
               car behind it: الداخلة ↔ الفرافرة and الخارجة ↔ الفرافرة. The second pair has no
               published fare, so its captain exists and its line stays off sale until the tariff
               prices it — nothing is invented here. */
            ['email' => 'centers-dakhla-farafra@waygo.test', 'name' => 'كابتن مراكز الداخلة والفرافرة', 'role' => 'driver', 'city' => 'Dakhla', 'phone' => '01000000011', 'captain_kind' => 'centers_station', 'vehicle_type' => 'microbus', 'vehicle_class' => 'regular', 'vehicle_capacity' => 14, 'home_station_id' => $mut?->id, 'partner_station_id' => $farafra?->id],
            ['email' => 'centers-kharga-farafra@waygo.test', 'name' => 'كابتن مراكز الخارجة والفرافرة', 'role' => 'driver', 'city' => 'El Kharga', 'phone' => '01000000012', 'captain_kind' => 'centers_station', 'vehicle_type' => 'microbus', 'vehicle_class' => 'turbo', 'vehicle_capacity' => 15, 'home_station_id' => $kharga?->id, 'partner_station_id' => $farafra?->id],
            /* الخارجة ↔ باريس: the third centre pair. Its line carries the published fare, so the
               captain opens the console with both directions live like the other two. */
            ['email' => 'centers-kharga-paris@waygo.test', 'name' => 'كابتن مراكز الخارجة وباريس', 'role' => 'driver', 'city' => 'El Kharga', 'phone' => '01000000013', 'captain_kind' => 'centers_station', 'vehicle_type' => 'microbus', 'vehicle_class' => 'turbo', 'vehicle_capacity' => 15, 'home_station_id' => $kharga?->id, 'partner_station_id' => $paris?->id],
            ['email' => 'villages@waygo.test', 'name' => 'كابتن موقف القرى', 'role' => 'driver', 'city' => 'El Kharga', 'phone' => '01000000006', 'captain_kind' => 'villages_station', 'vehicle_type' => 'microbus', 'vehicle_class' => 'turbo', 'vehicle_capacity' => 15, 'home_station_id' => $villageBoard?->id],
            /* In-city demo fleet: one online captain per ride type (economy, comfort, XL, scooter)
               so the rider map and the type picker show a real car for every choice. */
            ['email' => 'economy@waygo.test', 'name' => 'كابتن اقتصادي', 'role' => 'driver', 'city' => 'El Kharga', 'phone' => '01000000007', 'captain_kind' => 'city', 'vehicle_type' => 'car', 'vehicle_capacity' => 4, 'home_station_id' => null, 'vehicle_details' => 'اقتصادي · لادا بيضاء'],
            ['email' => 'comfort@waygo.test', 'name' => 'كابتن مريح', 'role' => 'driver', 'city' => 'El Kharga', 'phone' => '01000000008', 'captain_kind' => 'city', 'vehicle_type' => 'car', 'vehicle_capacity' => 4, 'home_station_id' => null, 'vehicle_details' => 'مريح · تويوتا كورولا'],
            ['email' => 'xl@waygo.test', 'name' => 'كابتن إكس إل', 'role' => 'driver', 'city' => 'El Kharga', 'phone' => '01000000009', 'captain_kind' => 'city', 'vehicle_type' => 'car', 'vehicle_capacity' => 6, 'home_station_id' => null, 'vehicle_details' => 'إكس إل · هيونداي H1'],
            ['email' => 'scooter@waygo.test', 'name' => 'كابتن سكوتر', 'role' => 'driver', 'city' => 'El Kharga', 'phone' => '01000000010', 'captain_kind' => 'city', 'vehicle_type' => 'motorcycle', 'vehicle_capacity' => 1, 'home_station_id' => null, 'vehicle_details' => 'سكوتر · هوندا'],
        ];

        /* Demo captains sit online around Kharga town centre so the rider map has cars to show.
           Coordinates are demo-only, near the station square, never used as real addresses. */
        $demoSpots = [
            'economy@waygo.test' => [25.4520, 30.5470],
            'comfort@waygo.test' => [25.4495, 30.5445],
            'xl@waygo.test'      => [25.4548, 30.5492],
            'scooter@waygo.test' => [25.4508, 30.5505],
            'city@waygo.test'    => [25.4514, 30.5464],
        ];

        /* A wiped database holds the admin, the riders, one captain per ride type and the
           kharga demo captain, so the map and the ride-type list never show a type with no
           car behind it. The two extra riders are the ones a walkthrough needs for a second
           seat on the same car and for the demo bookings the intercity seeder makes. */
        $keep = [
            'admin@waygo.test', 'rider@waygo.test', 'rider2@waygo.test', 'rider3@waygo.test',
            'city@waygo.test', 'centers@waygo.test', 'villages@waygo.test',
            'centers-dakhla-farafra@waygo.test', 'centers-kharga-farafra@waygo.test', 'centers-kharga-paris@waygo.test',
            'economy@waygo.test', 'comfort@waygo.test', 'xl@waygo.test', 'scooter@waygo.test',
        ];
        $accounts = array_values(array_filter($accounts, fn ($row) => in_array($row['email'], $keep, true)));

        /* A real install has its own admin from .env. A second admin with a shared password is a
           back door, not a convenience, so the demo admin is not created at all in that case. */
        if (config('waygo.admin_email')) {
            $accounts = array_values(array_filter($accounts, fn ($row) => $row['role'] !== 'admin'));
        }

        foreach ($accounts as $row) {
            User::upsertPrivileged(
                ['email' => $row['email']],
                [
                    'name' => $row['name'],
                    // The demo admin never gets the shared demo password: an admin login is the
                    // one account a demo must not hand out.
                    'password' => Hash::make($row['role'] === 'admin' ? \Illuminate\Support\Str::random(40) : self::password()),
                    'role' => $row['role'],
                    'city' => $row['city'],
                    'phone' => $row['phone'],
                    'captain_kind' => $row['captain_kind'],
                    'vehicle_type' => $row['vehicle_type'],
                    'vehicle_class' => $row['vehicle_class'] ?? null,
                    'vehicle_capacity' => $row['vehicle_capacity'],
                    'vehicle_details' => $row['vehicle_details'] ?? ($row['vehicle_type'] === 'microbus' ? 'ميكروباص تويوتا هايس' : null),
                    'is_online' => isset($demoSpots[$row['email']]),
                    'current_lat' => $demoSpots[$row['email']][0] ?? null,
                    'current_lng' => $demoSpots[$row['email']][1] ?? null,
                    'heading' => isset($demoSpots[$row['email']]) ? 90 : null,
                    'location_updated_at' => isset($demoSpots[$row['email']]) ? now() : null,
                    'home_station_id' => $row['home_station_id'],
                    /* A centres captain drives his pair, not one end of it: الداخلة ↔ الخارجة is
                       on his account, so he can load at either stand. Without the far end he
                       could only ever open cars out of الداخلة and the return trip was refused
                       as «ده مش موقفك» on a freshly seeded machine. */
                    ...(array_key_exists('partner_station_id', $row) ? ['partner_station_id' => $row['partner_station_id']] : []),
                    'verification_status' => 'approved',
                    'email_verified_at' => now(),
                    'phone_verified_at' => now(),
                    'is_demo' => $row['is_demo'] ?? true,
                ]
            );
        }

        /* The car card on the seat screen reads the plate and the photo, and a demo captain with
           neither left a dash where a plate belongs. Every demo captain gets both: the plate is
           what a rider checks before he boards, the photo is who he is looking for. */
        $cars = [
            'centers@waygo.test' => ['و د خ ٤٢٨٧', 'centers'],
            'centers-dakhla-farafra@waygo.test' => ['و د خ ٥١٣٢', 'centers-dakhla-farafra'],
            'centers-kharga-farafra@waygo.test' => ['و د ج ٩٦٤١', 'centers-kharga-farafra'],
            'villages@waygo.test' => ['و د ج ٣٧٥٨', 'villages'],
            'city@waygo.test' => ['و د ج ١٥٢٤', null],
            'economy@waygo.test' => ['و د ج ٢٧٣٩', null],
            'comfort@waygo.test' => ['و د ج ٤٨١٦', null],
            'xl@waygo.test' => ['و د ج ٦٠٣٥', null],
            'scooter@waygo.test' => ['و د ج ٧١٩٢', null],
        ];
        foreach ($cars as $email => [$plate, $photo]) {
            $captain = User::where('email', $email)->first();
            if (! $captain) {
                continue;
            }
            $update = ['vehicle_plate' => $plate];
            if ($photo) {
                $source = public_path('images/captains/' . $photo . '.jpg');
                $path = 'avatars/demo-' . $photo . '.jpg';
                if (is_file($source)) {
                    if (! \Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
                        \Illuminate\Support\Facades\Storage::disk('local')->put($path, file_get_contents($source));
                    }
                    $update['avatar_path'] = $path;
                }
            }
            $captain->forceFill($update)->save();
        }

        /* Every demo wallet starts with the same money, so a walkthrough can pay a real deposit
           from it instead of falling back to cash with nothing charged. */
        app(\App\Services\DemoWallet::class)->fill();

        /* The demo accounts exist so somebody can show the product. Demo mode is what keeps their
           captains on the map after the two-minute ping window, so seeding them turns it on. The
           admin switch can still turn it off. */
        app(\App\Services\DemoWorld::class)->set(true);
    }
}
