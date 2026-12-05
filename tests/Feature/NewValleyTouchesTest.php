<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * New Valley touches: desert-road safety notice for intercity trips, oasis-voiced empty state for
 * captains, and both of them translated for the English UI.
 */
class NewValleyTouchesTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        $user = User::factory()->create([
            'role' => $role,
            'city' => 'El Kharga',
            'phone' => '+2010000000' . random_int(10, 99),
            'phone_verified_at' => now(),
            'email_verified_at' => now(),
        ]);
        if ($role === 'driver') {
            $user->forceFill(['verification_status' => 'approved'])->save();
        }

        return $user;
    }

    public function test_passenger_sees_the_desert_road_safety_notice(): void
    {
        $this->followingRedirects()->actingAs($this->user('passenger'))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('طريق صحراوي', false)
            ->assertSee('خد معاك مياه', false);
    }

    public function test_captain_empty_state_speaks_in_the_oasis_voice(): void
    {
        $this->followingRedirects()->actingAs($this->user('driver'))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('الوادي كبير والطلبات بتيجي على موجات', false);
    }

    public function test_both_touches_have_english_translations(): void
    {
        $en = json_decode((string) file_get_contents(lang_path('en.json')), true);
        $this->assertIsArray($en);
        foreach ([
            'طريق صحراوي: خد معاك مياه، واتفق مع الكابتن على نقطة الالتقاط قبل ما يتحرك.',
            'الوادي كبير والطلبات بتيجي على موجات. خليك متصل وهتلاقيها هنا أول ما توصل.',
        ] as $key) {
            $this->assertArrayHasKey($key, $en);
            $this->assertNotSame($key, $en[$key]);
        }
    }

    public function test_safety_notice_translates_when_the_locale_is_en(): void
    {
        app()->setLocale('en');
        $this->assertStringContainsString(
            'Desert road: carry water',
            __('طريق صحراوي: خد معاك مياه، واتفق مع الكابتن على نقطة الالتقاط قبل ما يتحرك.')
        );
        $this->assertStringContainsString(
            'requests come in waves',
            __('الوادي كبير والطلبات بتيجي على موجات. خليك متصل وهتلاقيها هنا أول ما توصل.')
        );
    }

    public function test_passenger_wallet_empty_state_is_oasis_voiced(): void
    {
        $this->followingRedirects()->actingAs($this->user('passenger'))
            ->get('/wallet')
            ->assertOk()
            ->assertSee('لسه مفيش رحلات', false)
            ->assertSee('الدفع كاش متاح دايماً', false);
    }

    public function test_admin_rides_empty_state_speaks_about_the_oasis(): void
    {
        $this->followingRedirects()->actingAs($this->user('admin'))
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('الوادي هادي دلوقتي', false);
    }
}
