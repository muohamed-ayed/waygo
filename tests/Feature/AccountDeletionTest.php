<?php

namespace Tests\Feature;

use App\Models\Ride;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Account deletion is a real delete: the account row goes, the session ends, and the rides it took
 * part in stay as anonymised history so the other party's receipt does not change.
 */
class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;


    public function test_a_wrong_password_deletes_nothing(): void
    {
        $user = User::factory()->create(['role' => 'passenger', 'phone' => '01000000312', 'password' => Hash::make('Secret!2026'), 'phone_verified_at' => now()]);

        $this->actingAs($user)->delete('/account', ['password' => 'wrong'])->assertSessionHasErrors('password');

        $this->assertNotNull(User::find($user->id));
    }


    public function test_the_profile_page_offers_the_delete_control(): void
    {
        $user = User::factory()->create(['role' => 'passenger', 'phone' => '01000000314', 'phone_verified_at' => now()]);

        $this->actingAs($user)->get('/profile')->assertOk()
            ->assertSee('حذف الحساب نهائياً');
    }


}
