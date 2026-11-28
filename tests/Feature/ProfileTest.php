<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/profile')->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create(['city' => 'El Kharga']);
        $this->actingAs($user)->put('/profile', [
            'form_type' => 'profile',
            'name' => 'Test User',
            'phone' => '01012345678',
            'city' => 'Dakhla',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Test User',
            'phone' => '01012345678',
            'city' => 'Dakhla',
        ]);
    }
}
