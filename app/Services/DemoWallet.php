<?php

namespace App\Services;

use App\Models\User;

/**
 * The starting money in a demo wallet.
 *
 * The money part of a walkthrough is a real charge: an intercity deposit comes out of the
 * rider's Way Go wallet, and a city ride paid by wallet is taken when the captain closes it.
 * A demo account that starts at zero never shows that: the deposit screen offers no pay button
 * at all, and the ride falls back to cash. Every demo account therefore starts at the same
 * balance, and a reset puts it back, so a walkthrough can be run again without topping up.
 *
 * The amount is one number in config so the seeders, the reset command and the guide agree.
 */
class DemoWallet
{
    /** Every demo account carries this domain, whether or not its row is flagged is_demo. */
    public const DEMO_DOMAIN = '@waygo.test';

    /** The demo wallet balance. */
    public static function balance(): float
    {
        return round((float) config('waygo.demo_wallet_egp', 500), 2);
    }

    /**
     * Put every demo account back at the starting balance.
     *
     * The balance is not mass-assignable on User, so it is written through the query builder
     * like the other places that move money. Returns how many accounts were set.
     */
    public function fill(): int
    {
        return User::query()
            ->where(function ($q) {
                $q->where('is_demo', true)
                    ->orWhere('email', 'like', '%' . self::DEMO_DOMAIN);
            })
            ->update(['wallet_balance_egp' => self::balance()]);
    }
}
