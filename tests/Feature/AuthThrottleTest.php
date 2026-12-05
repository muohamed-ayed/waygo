<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A judge or a curious student will try wrong passwords in front of the room. The block has to
 * be real, and it has to speak Arabic like the rest of the screen.
 */
class AuthThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_five_wrong_passwords_lock_the_account_for_a_minute(): void
    {
        $user = User::factory()->create(['phone' => '01000000002', 'password' => bcrypt('right-pass')]);

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', ['login' => '01000000002', 'password' => 'wrong-pass'])
                ->assertSessionHasErrors('login');
        }

        $this->post('/login', ['login' => '01000000002', 'password' => 'right-pass'])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
        $this->assertStringContainsString('محاولات دخول', session('errors')->first('login'));
    }
}
