<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Re-key every account that still carries the published demo password.
 *
 * The password was printed in the README and the LAN run sheet, so any database seeded before
 * this migration holds working logins that anyone who read the repo knows. Fixing the source
 * does not fix the row: this migration changes the row itself, on every account, with no
 * exception — an admin or a captain whose password is public is the most dangerous one, not
 * the least.
 *
 * New password, in order:
 *   - an admin, or any account that called itself real (is_demo = false):
 *         WAYGO_ADMIN_PASSWORD, else WAYGO_DEMO_PASSWORD, else a random one;
 *   - any other account: WAYGO_DEMO_PASSWORD, else a random one.
 * An account that carried the published password and claimed to be real is also marked is_demo,
 * so it stops presenting itself as a real login.
 *
 * Nothing is printed: a password in a console log is the same leak in a different place.
 */
return new class extends Migration
{
    private const PUBLISHED = 'WaygoDemo!2026';

    /** Applies the migration. */
    public function up(): void
    {
        $demo = config('waygo.demo_password') ?: null;
        $admin = config('waygo.admin_password') ?: $demo;

        $rekeyed = 0;
        $admins = 0;

        DB::table('users')->select('id', 'email', 'password', 'is_demo', 'role')->orderBy('id')
            ->each(function ($user) use ($demo, $admin, &$rekeyed, &$admins) {
                if (! Hash::check(self::PUBLISHED, (string) $user->password)) {
                    return;
                }

                $isAdmin = $user->role === 'admin' || ! $user->is_demo;
                $fresh = $isAdmin ? ($admin ?: Str::random(40)) : ($demo ?: Str::random(40));

                DB::table('users')->where('id', $user->id)->update([
                    'password' => Hash::make($fresh),
                    'is_demo' => $isAdmin && $user->role !== 'admin' ? true : $user->is_demo,
                    'remember_token' => null,
                    'updated_at' => now(),
                ]);

                $rekeyed++;
                if ($isAdmin) {
                    $admins++;
                }
            });

        if ($rekeyed > 0) {
            Log::warning(sprintf(
                'waygo: %d account(s) still had the published demo password; %d of them were admin or real. '
                .'They were re-keyed from WAYGO_ADMIN_PASSWORD / WAYGO_DEMO_PASSWORD (random where neither was set).',
                $rekeyed,
                $admins
            ));
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // There is nothing to restore: putting a published password back is the bug.
    }
};
