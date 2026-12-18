<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The demo rows carried the generator's own labels into the interface: "point 15 - test data"
 * as a pickup point, "demo rider" as a rider's name, "- Demo 1" in the vehicle line. A rider
 * who opens one of those rides sees the scaffolding.
 *
 * Nothing is deleted: the labels are cleaned, the numbered placeholder points become real
 * station and village names, and the rows that carry those labels are marked is_demo = 1 so the
 * app treats them as demo data (the admin reports already leave demo rows out).
 */
return new class extends Migration
{
    /** Text the generators appended to make their rows recognisable. */
    private const NOISE = [' · داتا اختبار', ' · تجريبي', ' · Demo ', 'داتا اختبار'];

    /** Applies the migration. */
    public function up(): void
    {
        $this->markDemoUsers();

        $names = DB::table('stations')->where('is_active', true)->orderBy('id')->pluck('name_ar')->filter()->values();
        $this->cleanRides('pickup_point', $names, 'نقطة');
        $this->cleanRides('dropoff_point', $names, 'وجهة');

        $this->cleanUsers('name');
        $this->cleanVehicleDetails();
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // The original placeholder text is not worth restoring: this only removed scaffolding.
    }

    /** Marks the demo accounts as demo. */
    private function markDemoUsers(): void
    {
        DB::table('users')
            ->where(function ($q) {
                $q->where('name', 'like', '%تجريبي%')
                    ->orWhere('vehicle_details', 'like', '%· Demo%')
                    ->orWhere('email', 'like', '%@waygo.test')
                    ->orWhere('email', 'like', 'demo.scale.%@waygo.local');
            })
            ->update(['is_demo' => 1]);
    }

    /** Strip the generator's suffix and give a numbered placeholder a real place name. */
    private function cleanRides(string $column, $names, string $placeholder): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasColumn('rides', $column)) {
            return;
        }

        $values = DB::table('rides')->select($column)->distinct()->pluck($column);

        foreach ($values as $value) {
            $value = (string) $value;
            if ($value === '') {
                continue;
            }

            $clean = str_replace(self::NOISE, '', $value);
            $clean = trim(str_replace('طلب تجريبي ·', '', $clean));

            // "point 15" / "destination 12" -> a real station or village on the same lines.
            if (preg_match('/^'.$placeholder.'\s*(\d+)$/u', $clean, $m) && $names->isNotEmpty()) {
                $clean = $names[((int) $m[1]) % $names->count()];
            }

            if ($clean !== '' && $clean !== $value) {
                DB::table('rides')->where($column, $value)->update([$column => $clean]);
            }
        }
    }

    /** Cleans the demo labels in one column of the user rows. */
    private function cleanUsers(string $column): void
    {
        $values = DB::table('users')->select($column)->distinct()->pluck($column);

        foreach ($values as $value) {
            $value = (string) $value;
            $clean = trim(str_replace([' · راكب تجريبي', ' · تجريبي', ' تجريبي', 'تجريبي '], '', $value));

            if ($clean !== '' && $clean !== $value) {
                DB::table('users')->where($column, $value)->update([$column => $clean]);
            }
        }
    }

    /** Rewrites the demo vehicle details into real ones. */
    private function cleanVehicleDetails(): void
    {
        $values = DB::table('users')->select('vehicle_details')->distinct()->pluck('vehicle_details');

        foreach ($values as $value) {
            $value = (string) $value;
            if ($value === '') {
                continue;
            }

            $clean = trim(preg_replace('/\s*·\s*Demo\s*\d+/u', '', $value));

            if ($clean !== '' && $clean !== $value) {
                DB::table('users')->where('vehicle_details', $value)->update(['vehicle_details' => $clean]);
            }
        }
    }
};
