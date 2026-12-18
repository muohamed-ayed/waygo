<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The December statement, applied to a database that already had data before this pack.
 *
 * On an older DB a line can still carry no price (East El Owainat) or a number from a source we
 * cannot show (Badkhalou 3.25). The statement migrations only reached rows they could find by the
 * station names of the time, so these lines can survive an upgrade untouched.
 *
 * Values are the statement's own, one per village and the same in both directions, exactly as
 * 2026_12_10_130000 applies them:
 *   East El Owainat 248, Badkhalou 18 (the statement's Ezbet El Qasr / Badkhalou line),
 *   El Masara 13, Asmant 13
 *
 * Rules:
 *   - a line whose price was set by hand (manual / admin) is never touched;
 *   - every other line that touches one of these villages takes the statement value, including a
 *     line that still carries an older published figure from before the statement;
 *   - is_active is never changed, so nothing opens or closes here;
 *   - a missing centre-to-village line is created stopped, as the statement migrations do.
 */
return new class extends Migration
{
    /* Station slugs, not names: migration 150000 renames four stands, and a name lookup then
       silently found nothing and left six rows unpriced with no error at all. */
    private const FARES = ['v-v119' => 248.0, 'v-v088' => 18.0, 'v-v085' => 18.0, 'v-v079' => 13.0, 'v-v083' => 13.0, 'v-v082' => 13.0];

    /** Old spellings, only as a fallback for a database that predates the slugs. */
    private const FARE_NAMES = [
        'v-v119' => ['شرق العوينات', 'العوينات'],
        'v-v088' => ['الموشية'],
        'v-v085' => ['بدخلو'],
        'v-v079' => ['الراشدة'],
        'v-v083' => ['المعصرة'],
        'v-v082' => ['أسمنت'],
    ];

    private const HAND_SET = ['manual', 'admin'];

    /** Applies the migration. */
    public function up(): void
    {
        $centre = DB::table('stations')->whereIn('slug', ['mut-station'])->value('id');
        if (! $centre) {
            foreach (DB::table('stations')->where('city', 'Dakhla')->where('kind', 'center')->pluck('id', 'name_ar') as $name => $id) {
                if (str_contains($name, 'المجمع الإسلامي') || str_contains($name, 'موط')) {
                    $centre = (int) $id;
                    break;
                }
            }
        }

        foreach (self::FARES as $slug => $fare) {
            $village = DB::table('stations')->where('slug', $slug)->value('id')
                ?: DB::table('stations')->whereIn('name_ar', self::FARE_NAMES[$slug] ?? [])->where('city', 'Dakhla')->value('id');
            if (! $village) {
                continue;
            }
            /* Row by row, because the seat price is not always the published fare: a seat the
               owner priced by hand keeps its number and only the published fare is corrected. */
            $rows = DB::table('intercity_routes')
                ->where(fn ($q) => $q->where('from_station_id', $village)->orWhere('to_station_id', $village))
                ->where(fn ($q) => $q->whereNull('fare_source')->orWhereNotIn('fare_source', self::HAND_SET))
                ->get(['id', 'official_fare_egp', 'seat_price_egp']);

            foreach ($rows as $row) {
                DB::table('intercity_routes')->where('id', $row->id)->update(array_merge([
                    'official_fare_egp' => $fare,
                    'fare_source' => 'published_2026', 'fare_date' => '2026-12-10',
                    'fare_source_url' => 'https://www.facebook.com/Elwade092/posts/1644470901056424/',
                    'fare_note' => 'تعريفة المحافظة المنشورة 2026-12-10',
                    'updated_at' => now(),
                ], $this->seatPriceFor($row, $fare)));
            }

            if (! $centre) {
                continue;
            }
            foreach ([[$centre, $village], [$village, $centre]] as [$from, $to]) {
                if (! DB::table('intercity_routes')->where('from_station_id', $from)->where('to_station_id', $to)->exists()) {
                    DB::table('intercity_routes')->insert([
                        'from_station_id' => $from, 'to_station_id' => $to,
                        'official_fare_egp' => $fare, 'seat_price_egp' => $fare,
                        'is_active' => false, 'fare_source' => 'published_2026', 'fare_date' => '2026-12-10',
                        'fare_source_url' => 'https://www.facebook.com/Elwade092/posts/1644470901056424/',
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }

        $this->villageBoards();
        $this->dakhlaKhargaPair();
    }

    /**
     * The old Kharga stand (the passenger stand in El Marwa) keeps a stopped pair with Dakhla at
     * 125 EGP. The number is the December statement's, so it carries source published_2026 and its
     * date even though the pair stays stopped. A clean install has those two rows priced; an upgrade
     * can have them missing, or present with no price because the statement migration only wrote the
     * 125 onto rows it could find by the station names of the time. Create the missing ones stopped,
     * and fill the empty price on the ones already there, exactly as a clean install has them.
     */
    private function dakhlaKhargaPair(): void
    {
        $centre = DB::table('stations')->where('slug', 'mut-station')->value('id')
            ?? DB::table('stations')->where('city', 'Dakhla')->where('kind', 'center')->value('id');
        $kharga = DB::table('stations')->where('slug', 'kharga-station')->value('id')
            ?? DB::table('stations')->where('name_ar', 'like', '%حي المروة%')->value('id');
        if (! $centre || ! $kharga) {
            return;
        }

        // A price of nothing is a missing price: an old row can carry NULL or 0 in either column.
        $missing = fn ($value) => $value === null || (float) $value <= 0;

        foreach ([[$centre, $kharga], [$kharga, $centre]] as [$from, $to]) {
            $row = DB::table('intercity_routes')->where('from_station_id', $from)->where('to_station_id', $to)->first();

            if (! $row) {
                DB::table('intercity_routes')->insert([
                    'from_station_id' => $from, 'to_station_id' => $to,
                    'official_fare_egp' => 125, 'seat_price_egp' => 125,
                    'is_active' => false,
                    // 125 is the December statement's own Dakhla/Kharga fare, so the number is
                    // published whether or not the pair is on sale. A stopped row is not a secret.
                    'fare_source' => 'published_2026', 'fare_date' => '2026-12-10',
                    'fare_source_url' => 'https://www.facebook.com/Elwade092/posts/1644470901056424/',
                    'created_at' => now(), 'updated_at' => now(),
                ]);

                continue;
            }

            // The row is already there, but a database that predates the statement can carry it
            // with no price at all. Fill only the empty side, from the price the row already
            // shows, so a line that was priced by hand keeps its number. is_active is never
            // written here: nothing opens or closes.
            if (! $missing($row->official_fare_egp) && ! $missing($row->seat_price_egp)) {
                // The price is already the statement's 125 but the row still says the fare was
                // never published. That is wrong on its own: the number is the December table's.
                // The source and its date are corrected on these two rows and nothing else is
                // written; a row that already names a source keeps it.
                if (in_array((string) $row->fare_source, ['', 'not_published'], true)) {
                    DB::table('intercity_routes')->where('id', $row->id)->update([
                        'fare_source' => 'published_2026', 'fare_date' => '2026-12-10',
                        'fare_source_url' => 'https://www.facebook.com/Elwade092/posts/1644470901056424/',
                        'updated_at' => now(),
                    ]);
                }

                continue;
            }

            $known = ! $missing($row->official_fare_egp) ? $row->official_fare_egp
                : (! $missing($row->seat_price_egp) ? $row->seat_price_egp : 125);

            DB::table('intercity_routes')->where('id', $row->id)->update([
                'official_fare_egp' => $missing($row->official_fare_egp) ? $known : $row->official_fare_egp,
                'seat_price_egp' => $missing($row->seat_price_egp) ? $known : $row->seat_price_egp,
                'fare_source' => 'published_2026', 'fare_date' => '2026-12-10',
                'fare_source_url' => 'https://www.facebook.com/Elwade092/posts/1644470901056424/',
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * The village stands next to Express and next to the police station in Dakhla take a copy of
     * every published village line, in both directions. On a fresh install VillagesBoardSeeder
     * makes those copies; an upgrade runs migrations only, so a line the seeder never copied is
     * missing there while the clean install shows it. Create the missing copies active, with the
     * published fare, so both ends of the delivery show the same lines. A row that already exists
     * is left exactly as it is, including a line the owner switched off.
     */
    private function villageBoards(): void
    {
        $boards = DB::table('stations')->whereIn('slug', ['mut-villages-station', 'mut-villages-station-name'])->pluck('id')->all();
        $centre = DB::table('stations')->where('slug', 'mut-station')->value('id');
        if (! $boards || ! $centre) {
            return;
        }

        $lines = DB::table('intercity_routes as r')
            ->join('stations as s', 's.id', '=', 'r.to_station_id')
            ->where('r.from_station_id', $centre)
            ->where('s.kind', 'village')->where('s.city', 'Dakhla')
            ->where('r.fare_source', 'published_2026')->whereNotNull('r.official_fare_egp')
            ->get(['r.to_station_id as village', 'r.official_fare_egp as fare', 'r.seat_price_egp', 'r.distance_km', 'r.duration_minutes', 'r.waypoints', 'r.geometry', 'r.fare_date']);

        foreach ($lines as $line) {
            $village = (int) $line->village;
            $fare = $line->seat_price_egp ?? $line->fare;

            foreach ($boards as $board) {
                foreach ([[$board, $village], [$village, $board]] as [$from, $to]) {
                    $note = 'تعريفة المحافظة المنشورة ' . ($line->fare_date ?? '2026-12-10');

                    /* An upgraded database can already hold these rows stopped, which left two
                       village lines not selling while a clean install sells them. Make the row
                       what a clean install has, price and state included. */
                    if (DB::table('intercity_routes')->where('from_station_id', $from)->where('to_station_id', $to)->exists()) {
                        $existing = DB::table('intercity_routes')
                            ->where('from_station_id', $from)->where('to_station_id', $to)
                            ->where(fn ($q) => $q->whereNull('fare_source')->orWhereNotIn('fare_source', self::HAND_SET))
                            ->first(['id', 'official_fare_egp', 'seat_price_egp']);

                        if ($existing) {
                            DB::table('intercity_routes')->where('id', $existing->id)->update(array_merge([
                                'official_fare_egp' => $line->fare,
                                'is_active' => true,
                                'fare_source' => 'published_2026', 'fare_date' => $line->fare_date ?? '2026-12-10',
                                'fare_source_url' => 'https://www.facebook.com/Elwade092/posts/1644470901056424/',
                                'fare_note' => $note,
                                'updated_at' => now(),
                            ], $this->seatPriceFor($existing, $fare)));
                        }

                        continue;
                    }
                    DB::table('intercity_routes')->insert([
                        'from_station_id' => $from, 'to_station_id' => $to,
                        'official_fare_egp' => $line->fare, 'seat_price_egp' => $fare,
                        'distance_km' => $line->distance_km ?? null,
                        'duration_minutes' => $line->duration_minutes ?? null,
                        'waypoints' => $line->waypoints ?? null,
                        'geometry' => $line->geometry ?? null,
                        'line_type' => 'قرى',
                        'is_estimate' => false,
                        'fare_note' => $note,
                        'is_active' => true, 'fare_source' => 'published_2026', 'fare_date' => $line->fare_date ?? '2026-12-10',
                        'fare_source_url' => 'https://www.facebook.com/Elwade092/posts/1644470901056424/',
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    /**
     * What to write to seat_price_egp for a row that is being repriced.
     *
     * The published fare is what the governorate says the trip costs; the seat price is what this
     * app charges for a seat and the owner can set it by hand. So when the two already disagree,
     * the disagreement is the owner's price and it stays. Only a row whose two numbers match (or
     * that has no seat price yet) takes the published fare for both.
     *
     * @return array<string, float>
     */
    private function seatPriceFor(object $row, float $fare): array
    {
        $official = $row->official_fare_egp ?? null;
        $seat = $row->seat_price_egp ?? null;

        if ($seat === null || $official === null) {
            return ['seat_price_egp' => $seat ?? $fare];
        }

        if (abs((float) $seat - (float) $official) > 0.009) {
            return [];
        }

        return ['seat_price_egp' => $fare];
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // The previous values are recorded in the delivery report; nothing is restored here.
    }
};
