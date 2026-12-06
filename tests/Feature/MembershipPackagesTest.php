<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Packages are a small block beside the membership card: they appear only when the terms are set
 * in config, and they never touch the booking flow.
 */
class MembershipPackagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_block_stays_away_while_no_package_is_configured(): void
    {
        config(['waygo.packages' => []]);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('membership.show'))
            ->assertOk()
            ->assertDontSee('id="packagesCard"', false);
    }

    public function test_configured_packages_show_beside_the_card(): void
    {
        config(['waygo.packages' => [
            'rides5' => ['name' => 'باقة ٥ رحلات', 'hint' => 'داخل المدينة', 'price' => 180],
        ]]);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('membership.show'))
            ->assertOk()
            ->assertSee('id="packagesCard"', false)
            ->assertSee('باقة ٥ رحلات')
            ->assertSee('180');
    }
}
