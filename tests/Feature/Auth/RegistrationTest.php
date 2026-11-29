<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'passenger',
            'city' => 'El Kharga',
            'phone' => '01012345678',
            'accepted_terms' => '1',
            'date_of_birth' => '2000-01-01',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('phone.verify'));
    }

    public function test_phone_otp_flow_gates_the_app_until_verified(): void
    {
        $this->post('/register', [
            'name' => 'Otp User', 'email' => 'otp@example.com', 'password' => 'password', 'password_confirmation' => 'password',
            'role' => 'passenger', 'city' => 'El Kharga', 'phone' => '01012345679', 'accepted_terms' => '1', 'date_of_birth' => '2000-01-01',
        ]);
        $this->get('/rides')->assertRedirect(route('phone.verify'));
        $page = $this->get(route('phone.verify'))->assertOk();
        preg_match('/dir="ltr">(\d{6})</', $page->getContent(), $m);
        $this->assertNotEmpty($m, 'demo code visible on screen');

        $wrong = $m[1] === '000000' ? '111111' : '000000';
        $this->post(route('phone.verify.submit'), ['code' => $wrong])->assertSessionHasErrors('code');
        $this->get('/rides')->assertRedirect(route('phone.verify'));
        $this->post(route('phone.verify.submit'), ['code' => $m[1]])->assertRedirect(route('dashboard'));
        $this->get('/rides')->assertOk();
    }
}
