<?php

namespace Tests\Feature;

use App\Services\PlacesService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The in-city picker is local: names come from public/geo/places.json and nothing is fetched.
 * Http::preventStrayRequests() turns any accidental outbound call into a failure.
 */
class LocalPlacesTest extends TestCase
{
    public function test_search_reads_the_local_dataset_and_never_calls_out(): void
    {
        Http::preventStrayRequests();

        $out = (new PlacesService())->search('مساكن', 25.4410, 30.5480);

        $this->assertSame('local', $out['source']);
        $this->assertNotEmpty($out['results']);
        $this->assertStringContainsString('مساكن', $out['results'][0]['name']);
        $this->assertArrayHasKey('icon', $out['results'][0]);
    }

    public function test_arabic_article_and_letter_forms_still_match(): void
    {
        Http::preventStrayRequests();
        $places = new PlacesService();

        // "خارجه" finds "مدينه الخارجه": ta-marbuta, alef forms and the article are all normalised.
        $this->assertNotEmpty($places->search('خارجه', 25.4410, 30.5480)['results']);
        $this->assertNotEmpty($places->search('الخارجة', 25.4410, 30.5480)['results']);
        $this->assertNotEmpty($places->search('مستشفي', 25.4410, 30.5480)['results']);
    }

    public function test_a_tap_is_named_from_the_nearest_local_place(): void
    {
        Http::preventStrayRequests();
        $places = new PlacesService();

        // Kharga general hospital, from the same dataset.
        $hit = $places->reverse(25.44246, 30.55008);
        $this->assertSame('local', $hit['source']);
        $this->assertNotEmpty($hit['name']);

        // Far from any name: the zone label, never a coordinate pair.
        $far = $places->reverse(25.30, 30.40);
        $this->assertSame('الخارجة', $far['name']);
    }

    public function test_nearby_lists_areas_first_and_stays_inside_the_city(): void
    {
        Http::preventStrayRequests();
        $out = (new PlacesService())->nearby(25.4410, 30.5480, 10);

        $this->assertSame('local', $out['source']);
        $this->assertNotEmpty($out['results']);
        $this->assertSame('area', $out['results'][0]['group']);
        foreach ($out['results'] as $r) {
            $this->assertLessThanOrEqual(12000, $r['dist_m']);
        }
    }

    public function test_dataset_carries_its_attribution(): void
    {
        $json = json_decode((string) file_get_contents(public_path('geo/places.json')), true);

        $this->assertIsArray($json);
        $this->assertStringContainsString('OpenStreetMap', $json['attribution']);
        $this->assertGreaterThan(30, count($json['features']));
    }
}
