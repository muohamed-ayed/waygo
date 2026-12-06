<?php

namespace Tests\Feature;

use App\Models\SeatBooking;
use App\Models\IntercityRoute;
use App\Models\Station;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * A page is in one language, not two.
 *
 * Mohamed caught mixed language twice on the same screen, so this is a gate rather than a sweep:
 * every page that renders in English must contain no Arabic at all, and every page that renders
 * in Arabic must not carry a run of English words. Names, plates, phone numbers and coordinates
 * are data, so they are allowed on an Arabic page; a whole English sentence is not.
 */
class LocalePurityTest extends TestCase
{
    use RefreshDatabase;

    /** Arabic block, Arabic supplement, Arabic presentation forms A and B. */
    private const ARABIC = '/[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u';

    private User $passenger;
    private User $captain;
    private User $admin;
    private Station $station;
    private IntercityRoute $route;
    private Trip $trip;
    private SeatBooking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@waygo.test', 'phone' => '01000000001', 'role' => 'admin', 'password' => bcrypt('secret'), 'is_active' => true]);
        $this->passenger = User::create(['name' => 'Rider', 'email' => 'rider@waygo.test', 'phone' => '01000000002', 'role' => 'passenger', 'password' => bcrypt('secret'), 'is_active' => true]);
        $this->captain = User::create(['name' => 'Captain', 'email' => 'captain@waygo.test', 'phone' => '01000000005', 'role' => 'driver', 'password' => bcrypt('secret'), 'is_active' => true, 'station_id' => null]);

        $this->station = Station::create(['slug' => 'mut', 'name_ar' => 'موقف موط', 'name_en' => 'Mut Station', 'city' => 'Dakhla', 'kind' => 'center', 'lat' => 25.4897, 'lng' => 28.9795, 'is_active' => true, 'sort_order' => 1]);
        $to = Station::create(['slug' => 'kharga', 'name_ar' => 'موقف الخارجة', 'name_en' => 'Kharga Station', 'city' => 'El Kharga', 'kind' => 'center', 'lat' => 25.4390, 'lng' => 30.5580, 'is_active' => true, 'sort_order' => 2]);
        $this->route = IntercityRoute::create(['from_station_id' => $this->station->id, 'to_station_id' => $to->id, 'official_fare_egp' => 55, 'seat_price_egp' => 55, 'duration_minutes' => 180, 'is_active' => true]);
        $this->trip = Trip::create([
            'route_id' => $this->route->id, 'station_id' => $this->station->id, 'captain_id' => $this->captain->id, 'vehicle_type' => 'normal',
            'status' => 'scheduled', 'departs_at' => now()->addHours(3), 'total_seats' => 14, 'seat_price_egp' => 55,
        ]);
        $this->booking = SeatBooking::create([
            'trip_id' => $this->trip->id, 'user_id' => $this->passenger->id, 'seat_no' => 1, 'status' => 'confirmed',
            'active_flag' => 1, 'boarding_code' => 'ABC123', 'seat_price_egp' => 55, 'fee_egp' => 15,
            'paid_egp' => 42.5, 'deposit_egp' => 27.5, 'pickup_kind' => 'station',
        ]);
    }

    public function test_every_english_page_is_free_of_arabic(): void
    {
        $bad = [];
        foreach ($this->pages() as $role => $uris) {
            $user = $this->{$role};
            foreach ($uris as $uri) {
                $html = $this->render($user, 'en', $uri);
                if ($html === null) {
                    continue;
                }
                if (preg_match(self::ARABIC, $html, $m)) {
                    $line = $this->context($html, $m[0]);
                    $bad[] = "{$role} {$uri} → " . $line;
                }
            }
        }

        $this->assertSame([], $bad, "These pages render Arabic on an English page:\n" . implode("\n", $bad));
    }

    public function test_no_arabic_page_carries_an_english_sentence(): void
    {
        $bad = [];
        foreach ($this->pages() as $role => $uris) {
            $user = $this->{$role};
            foreach ($uris as $uri) {
                $html = $this->render($user, 'ar', $uri);
                if ($html === null) {
                    continue;
                }
                // Three or more Latin words in a row is a sentence, not a plate, a code or a name.
                if (preg_match('/(?<![A-Za-z])(?:[A-Za-z][A-Za-z\'’-]{1,}\s+){2,}[A-Za-z][A-Za-z\'’-]{1,}(?![A-Za-z])/u', $html, $m)) {
                    $bad[] = "{$role} {$uri} → " . $this->context($html, $m[0]);
                }
            }
        }

        $this->assertSame([], $bad, "These Arabic pages carry an English sentence:\n" . implode("\n", $bad));
    }

    /**
     * Every page a person can reach, grouped by who reaches it. Parameterised pages are the ones
     * that matter most, so they are listed by hand against the fixtures above.
     */
    private function pages(): array
    {
        $static = [];
        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true)) {
                continue;
            }
            $uri = $route->uri();
            if (str_starts_with($uri, 'api/') || str_contains($uri, '{') || str_contains($uri, '_')) {
                continue;
            }
            $static[] = '/' . ltrim($uri, '/');
        }

        $shared = array_values(array_unique($static));

        return [
            'passenger' => array_merge($shared, [
                '/intercity/station/' . $this->station->slug,
                '/intercity/trip/' . $this->trip->id,
                '/intercity/pickup/' . $this->booking->id,
            ]),
            'captain' => array_merge($shared, [
                '/captain/trips',
                '/captain/trips/' . $this->trip->id,
            ]),
            'admin' => $shared,
        ];
    }

    /** The page as HTML in one language, or null when it does not render for this person. */
    private function render(User $user, string $locale, string $uri): ?string
    {
        $response = $this->actingAs($user)->withSession(['locale' => $locale])->get($uri, ['Accept' => 'text/html']);
        if ($response->getStatusCode() !== 200) {
            return null;
        }
        $html = $response->getContent();
        if (! is_string($html) || ! str_contains($html, '<html')) {
            return null;
        }

        // A language switch names the other language in its own script on purpose.
        $html = preg_replace('/<a\b[^>]*href="[^"]*\/lang\/[^"]*"[^>]*>.*?<\/a>/su', '', $html) ?? $html;
        $html = preg_replace('/hreflang="[^"]*"/u', '', $html) ?? $html;

        return $html;
    }

    private function context(string $html, string $needle): string
    {
        $at = mb_strpos($html, $needle);
        $slice = mb_substr($html, max(0, $at - 90), 200);
        $slice = trim(preg_replace('/\s+/u', ' ', strip_tags($slice)) ?? $slice);

        return '«' . $slice . '»';
    }
}
