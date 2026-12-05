<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_see_the_landing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('WAYGO', false)
            ->assertSee(route('register'), false);
    }

    public function test_signed_in_users_are_sent_to_their_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga', 'phone' => '01000000999']);

        $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
    }
}
