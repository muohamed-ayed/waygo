<?php

namespace App\Console\Commands;

use App\Services\SeatBookingService;
use Illuminate\Console\Command;

/** Put back every seat whose payment window closed without a payment. */
class WaygoExpireHolds extends Command
{
    protected $signature = 'waygo:expire-holds';

    protected $description = 'Release seat holds whose payment window expired';

    /** Releases the seat holds that have expired. */
    public function handle(SeatBookingService $bookings): int
    {
        $released = $bookings->expireHolds();
        $this->info($released . ' seat hold(s) released.');

        return self::SUCCESS;
    }
}
