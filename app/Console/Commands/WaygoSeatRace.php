<?php

namespace App\Console\Commands;

use App\Exceptions\SeatBookingException;
use App\Models\IntercityRoute;
use App\Models\SeatBooking;
use App\Models\Station;
use App\Models\Trip;
use App\Models\User;
use App\Services\SeatBookingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Real concurrency check for the last-seat race.
 *
 * It forks one OS process per rider and lets them all hit SeatBookingService at the
 * same moment against the real database. The command then checks the invariants:
 * successes never exceed capacity, no seat number is held twice, and the counter
 * matches the live bookings. Run it on the database engine you deploy with.
 *
 *   php artisan waygo:seat-race --seats=3 --riders=10
 */
class WaygoSeatRace extends Command
{
    protected $signature = 'waygo:seat-race {--seats=3 : Seats in the test car} {--riders=10 : Parallel rider processes}';

    protected $description = 'Stress the atomic seat booking with parallel processes and verify the invariants';

    /** Runs the seat race test: many bookings for one seat at the same moment. */
    public function handle(): int
    {
        if (! function_exists('pcntl_fork')) {
            $this->error('pcntl is not available in this PHP build.');

            return self::FAILURE;
        }

        $seats = max(1, (int) $this->option('seats'));
        $riders = max(2, (int) $this->option('riders'));

        $from = Station::firstOrCreate(['slug' => 'race-from'], [
            'name_ar' => 'موقف اختبار', 'name_en' => 'Race From', 'city' => 'Dakhla', 'kind' => 'center',
            'lat' => 25.4897, 'lng' => 28.9795, 'is_active' => true, 'sort_order' => 90,
        ]);
        $to = Station::firstOrCreate(['slug' => 'race-to'], [
            'name_ar' => 'موقف وصول', 'name_en' => 'Race To', 'city' => 'El Kharga', 'kind' => 'center',
            'lat' => 25.4390, 'lng' => 30.5580, 'is_active' => true, 'sort_order' => 91,
        ]);

        $route = IntercityRoute::firstOrCreate(
            ['from_station_id' => $from->id, 'to_station_id' => $to->id],
            ['official_fare_egp' => 114, 'seat_price_egp' => 114, 'duration_minutes' => 180, 'is_active' => true]
        );

        $trip = Trip::create([
            'route_id' => $route->id, 'station_id' => $from->id, 'vehicle_type' => 'regular',
            'capacity' => $seats, 'seats_taken' => 0, 'seat_price_egp' => 114, 'booking_fee_egp' => \App\Support\BookingFee::forRoute($route, 15),
            'status' => 'boarding', 'departs_at' => now()->addHour(),
        ]);

        $users = [];
        for ($i = 1; $i <= $riders; $i++) {
            $users[] = User::upsertPrivileged(
                ['email' => 'race' . $i . '@waygo.test'],
                [
                    'name' => 'Race ' . $i, 'password' => Hash::make('RaceDemo!2026'),
                    'role' => 'passenger', 'city' => 'El Kharga', 'phone' => '0155000' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                    'email_verified_at' => now(), 'phone_verified_at' => now(), 'is_demo' => true,
                ]
            );
        }

        $dir = storage_path('app/race');
        @mkdir($dir, 0775, true);
        array_map('unlink', glob($dir . '/*.txt') ?: []);

        // Close the parent connection before forking: an inherited SQLite handle would
        // confuse the file locks and produce false "database is locked" errors.
        DB::disconnect();

        $pids = [];
        foreach ($users as $index => $user) {
            $pid = pcntl_fork();
            if ($pid === -1) {
                $this->error('fork failed');

                return self::FAILURE;
            }
            if ($pid === 0) {
                // Child: a fresh connection, then the same call a web request would make.
                DB::reconnect();
                $result = 'refused:unknown';
                try {
                    $booking = app(SeatBookingService::class)->book(Trip::find($trip->id), User::find($user->id));
                    $result = 'ok:' . $booking->seat_no;
                } catch (SeatBookingException $e) {
                    $result = 'refused:' . $e->reason;
                } catch (\Throwable $e) {
                    $result = 'error:' . $e->getMessage();
                }
                file_put_contents($dir . '/' . $index . '.txt', $result);
                exit(0);
            }
            $pids[] = $pid;
        }

        foreach ($pids as $pid) {
            pcntl_waitpid($pid, $status);
        }

        $results = array_map(fn ($f) => trim((string) file_get_contents($f)), glob($dir . '/*.txt') ?: []);
        $ok = array_values(array_filter($results, fn ($r) => str_starts_with($r, 'ok:')));
        $refused = array_values(array_filter($results, fn ($r) => str_starts_with($r, 'refused:')));
        $errors = array_values(array_filter($results, fn ($r) => str_starts_with($r, 'error:')));

        $fresh = $trip->fresh();
        $live = SeatBooking::where('trip_id', $trip->id)->whereIn('status', ['held', 'confirmed', 'boarded'])->get();
        $seatNumbers = $live->pluck('seat_no')->filter()->map(fn ($n) => (int) $n)->all();

        $this->table(['Measure', 'Value'], [
            ['seats in the car', $seats],
            ['parallel riders', $riders],
            ['bookings accepted', count($ok)],
            ['refused', count($refused)],
            ['errors', count($errors)],
            ['seats_taken after the race', $fresh->seats_taken],
            ['live booking rows', $live->count()],
            ['distinct seat numbers', count(array_unique($seatNumbers))],
            ['duplicate seat numbers', count($seatNumbers) - count(array_unique($seatNumbers))],
        ]);

        $passed = count($ok) <= $seats
            && $fresh->seats_taken === $live->count()
            && $fresh->seats_taken <= $seats
            && count($seatNumbers) === count(array_unique($seatNumbers))
            && $errors === [];

        if ($errors !== []) {
            $this->warn('Errors: ' . implode(' | ', array_slice($errors, 0, 5)));
        }

        $this->line($passed ? '<fg=green>PASS: no double booking, no overbooking.</>' : '<fg=red>FAIL: invariants broken.</>');

        // Leave the database as it was found: the race trip and its bookings are removed.
        SeatBooking::where('trip_id', $trip->id)->delete();
        $trip->delete();

        return $passed ? self::SUCCESS : self::FAILURE;
    }
}
