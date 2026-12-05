<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\RideEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SharedLegalErrorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifications_follow_the_session_language(): void
    {
        $u = User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga']);
        $u->notify(new RideEvent('info', 'عنوان', 'نص', null, 'Title', 'Body'));
        $this->actingAs($u)->withSession(['locale' => 'ar'])->getJson(route('notifications.index'))
            ->assertOk()->assertJsonPath('items.0.title', 'عنوان');
        $this->actingAs($u)->withSession(['locale' => 'en'])->getJson(route('notifications.index'))
            ->assertOk()->assertJsonPath('items.0.title', 'Title')->assertJsonPath('items.0.body', 'Body');
    }

    public function test_legal_pages_exist_and_differ_by_role(): void
    {
        $this->get(route('terms'))->assertOk();
        $this->get(route('privacy'))->assertOk();
        $admin = User::factory()->create(['role' => 'admin', 'verification_status' => 'approved']);
        $pax = User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga']);
        $a = $this->actingAs($admin)->get(route('terms'))->assertOk()->getContent();
        $p = $this->actingAs($pax)->get(route('terms'))->assertOk()->getContent();
        $this->assertNotSame($a, $p);
    }

    public function test_unknown_page_returns_friendly_404_in_both_languages(): void
    {
        $this->get('/no-such-page', ['Accept-Language' => 'en'])->assertNotFound()->assertSee('Page not found', false);
        $this->get('/no-such-page', ['Accept-Language' => 'ar'])->assertNotFound()->assertDontSee('Page not found', false);
    }

    public function test_shared_page_is_role_gated_and_station_names_are_configured(): void
    {
        $this->get(route('shared.index'))->assertRedirect();
        $pax = User::factory()->create(['role' => 'passenger', 'city' => 'El Kharga']);
        $this->actingAs($pax)->get(route('shared.index'))->assertOk();
        $this->assertNotEmpty(config('oasis_guard.shared.stations'));
    }
}
