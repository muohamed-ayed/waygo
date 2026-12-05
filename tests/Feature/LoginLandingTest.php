<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Each role lands where it works, so nobody has to hunt for their screen on stage. */
class LoginLandingTest extends TestCase
{
    use RefreshDatabase;

    private function loginAs(string $role): \Illuminate\Testing\TestResponse
    {
        $user = User::factory()->create([
            'role' => $role,
            'phone' => '01000000009',
            'password' => bcrypt('secret-pass'),
        ]);
        return $this->post('/login', ['login' => $user->phone, 'password' => 'secret-pass']);
    }

    public function test_a_captain_lands_on_the_captain_console(): void
    {
        $this->loginAs('driver')->assertRedirect(route('captain.trips', absolute: false));
    }

    public function test_a_rider_still_lands_on_the_rides_screen(): void
    {
        $this->loginAs('passenger')->assertRedirect(route('dashboard', absolute: false));
    }
}
