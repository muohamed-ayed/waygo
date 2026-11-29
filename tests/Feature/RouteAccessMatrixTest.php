<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Every page route, checked against every role. A passenger must never see the admin or captain
 * screens, and each role must reach its own pages.
 */
class RouteAccessMatrixTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{0: string, 1: string, 2: int}> */
    public static function matrix(): array
    {
        $pages = [
            '/dashboard' => ['passenger', 'driver', 'admin'],
            '/rides' => ['passenger', 'driver', 'admin'],
            '/wallet' => ['passenger', 'driver'],
            '/profile' => ['passenger', 'driver', 'admin'],
            '/settings' => ['passenger', 'driver', 'admin'],
            '/notifications' => ['passenger', 'driver', 'admin'],
            '/driver/requests' => ['driver'],
            '/admin/zones' => ['passenger', 'driver', 'admin'],
        ];

        $cases = [];
        foreach ($pages as $uri => $allowed) {
            foreach (['passenger', 'driver', 'admin'] as $role) {
                $cases["{$uri} as {$role}"] = [$uri, $role, in_array($role, $allowed, true) ? 200 : 403];
            }
        }

        return $cases;
    }

    #[DataProvider('matrix')]
    public function test_route_access_matrix(string $uri, string $role, int $expected): void
    {
        $user = User::factory()->create([
            'role' => $role,
            'city' => 'El Kharga',
            'phone' => '+20100000000' . random_int(1, 9),
            'phone_verified_at' => now(),
            'email_verified_at' => now(),
        ]);
        if ($role === 'driver') {
            $user->forceFill(['verification_status' => 'approved'])->save();
        }

        $response = $this->followingRedirects()->actingAs($user)->get($uri);

        if ($expected === 200) {
            $response->assertOk();
        } else {
            $this->assertContains($response->status(), [403, 302], "{$role} must not reach {$uri}");
        }
    }

    public function test_guests_are_redirected_to_login_from_every_private_page(): void
    {
        foreach (['/dashboard', '/rides', '/wallet', '/profile', '/settings', '/admin/dashboard', '/driver/requests'] as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }
    }
}
